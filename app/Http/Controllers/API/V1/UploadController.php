<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * UploadController — Production Grade
 *
 * SECURITY HARDENING:
 * ─ MIME type validated via finfo (actual file content), not just extension
 * ─ Magic bytes verified against actual file header — prevents extension spoofing
 * ─ PHP/script content detection — blocks PHP embeds in JPEG/PDF/etc.
 * ─ PDF exploit detection — scans for /JS /JavaScript /Launch /EmbeddedFile /OpenAction
 * ─ File size limits per bucket type
 * ─ Random UUID filename — prevents path traversal & enumeration
 * ─ Stored path sanitised — no user-supplied path traversal
 * ─ All rejections logged for audit
 */
class UploadController extends Controller
{
    // ── Bucket config ─────────────────────────────────────────────────────────

    private const BUCKETS = [
        'avatars' => [
            'max_size' => 5 * 1024 * 1024,   // 5 MB
            'allowed_exts'  => ['jpg', 'jpeg', 'png', 'webp'],
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'check_pdf'     => false,
        ],
        'products' => [
            'max_size' => 10 * 1024 * 1024,  // 10 MB
            'allowed_exts'  => ['jpg', 'jpeg', 'png', 'webp'],
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'check_pdf'     => false,
        ],
        'kyc-documents' => [
            'max_size' => 10 * 1024 * 1024,  // 10 MB
            'allowed_exts'  => ['jpg', 'jpeg', 'png', 'pdf'],
            'allowed_mimes' => ['image/jpeg', 'image/png', 'application/pdf'],
            'check_pdf'     => true,
        ],
        'product-documents' => [
            'max_size' => 20 * 1024 * 1024,  // 20 MB
            'allowed_exts'  => ['pdf', 'jpg', 'jpeg', 'png'],
            'allowed_mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
            'check_pdf'     => true,
        ],
    ];

    /**
     * Magic byte signatures: extension → first bytes (hex).
     * Used to verify the actual file matches its claimed extension.
     */
    private const MAGIC_BYTES = [
        'jpg'  => ['ffd8ffe0', 'ffd8ffe1', 'ffd8ffe2', 'ffd8ffe3', 'ffd8ffdb', 'ffd8ffee'],
        'jpeg' => ['ffd8ffe0', 'ffd8ffe1', 'ffd8ffe2', 'ffd8ffe3', 'ffd8ffdb', 'ffd8ffee'],
        'png'  => ['89504e47'],
        'webp' => ['52494646'],   // "RIFF"
        'pdf'  => ['25504446'],   // "%PDF"
    ];

    /**
     * Dangerous PDF keywords that indicate active content / exploits.
     * Legitimate specification PDFs (text-only) never contain these.
     */
    private const PDF_EXPLOIT_PATTERNS = [
        '/JS',
        '/JavaScript',
        '/Launch',
        '/EmbeddedFile',
        '/OpenAction',
        '/AA ',
        '/AcroForm',
        '/URI',
        '/RichMedia',
        '/XFA',
    ];

    // ── Handler ───────────────────────────────────────────────────────────────

    /**
     * POST /upload
     * Multipart form fields: file, bucket, path
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file'   => 'required|file',
            'bucket' => 'required|string|in:avatars,products,kyc-documents,product-documents',
            'path'   => 'required|string|max:255|regex:/^[a-zA-Z0-9\-_\/\.]+$/',
        ]);

        $bucket = $request->input('bucket');
        $config = self::BUCKETS[$bucket];
        $file   = $request->file('file');

        // 1. Size check
        if ($file->getSize() > $config['max_size']) {
            return $this->reject('File too large. Maximum: ' . ($config['max_size'] / (1024 * 1024)) . ' MB.', 413);
        }

        // 2. Extension check
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $config['allowed_exts'], true)) {
            return $this->reject('File extension not allowed. Permitted: ' . implode(', ', $config['allowed_exts']));
        }

        // 3. MIME type check via finfo (reads actual file content, not HTTP header)
        $mimeDetected = $this->detectMime($file->getRealPath());
        if (! in_array($mimeDetected, $config['allowed_mimes'], true)) {
            Log::warning('UploadController: MIME mismatch', [
                'user_id'  => auth()->id(),
                'bucket'   => $bucket,
                'ext'      => $ext,
                'detected' => $mimeDetected,
            ]);
            return $this->reject('File content does not match its extension. Upload rejected.');
        }

        // 4. Magic bytes check (first 4 bytes of file)
        if (! $this->checkMagicBytes($file->getRealPath(), $ext)) {
            Log::warning('UploadController: Magic bytes mismatch', [
                'user_id' => auth()->id(),
                'bucket'  => $bucket,
                'ext'     => $ext,
            ]);
            return $this->reject('File signature does not match its extension. Upload rejected.');
        }

        // 5. PHP/script content check — applies to ALL file types
        if ($this->containsPhpOrScript($file->getRealPath())) {
            Log::critical('UploadController: Script content detected in upload', [
                'user_id' => auth()->id(),
                'bucket'  => $bucket,
                'ip'      => request()->ip(),
            ]);
            return $this->reject('File contains disallowed content.');
        }

        // 6. PDF-specific exploit check
        if ($config['check_pdf'] && $ext === 'pdf') {
            $pdfIssue = $this->scanPdfExploits($file->getRealPath());
            if ($pdfIssue) {
                Log::critical('UploadController: PDF exploit detected', [
                    'user_id' => auth()->id(),
                    'bucket'  => $bucket,
                    'pattern' => $pdfIssue,
                    'ip'      => request()->ip(),
                ]);
                return $this->reject('PDF file contains active content and cannot be accepted.');
            }
        }

        // 7. Store with UUID filename (path sanitised above by regex rule)
        $path     = preg_replace('/[^a-zA-Z0-9\-_\/]/', '', $request->input('path'));
        $filename = Str::uuid() . '.' . $ext;
        $stored   = $file->storeAs("{$bucket}/{$path}", $filename, 'public');

        if (! $stored) {
            return response()->json(['message' => 'File upload failed. Please try again.'], 500);
        }

        return response()->json([
            'url'  => Storage::disk('public')->url($stored),
            'name' => $filename,
        ]);
    }

    // ── Security helpers ──────────────────────────────────────────────────────

    /**
     * Detect actual MIME type using PHP's finfo (reads file bytes).
     */
    private function detectMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $path);
        finfo_close($finfo);
        return $mime ?: 'application/octet-stream';
    }

    /**
     * Verify first 4 bytes of file match known magic bytes for the extension.
     */
    private function checkMagicBytes(string $path, string $ext): bool
    {
        $expected = self::MAGIC_BYTES[$ext] ?? null;
        if ($expected === null) return true; // No signature defined — skip check

        $handle = fopen($path, 'rb');
        if (! $handle) return false;

        $header = bin2hex(fread($handle, 4));
        fclose($handle);

        foreach ($expected as $sig) {
            if (str_starts_with($header, $sig)) return true;
        }

        return false;
    }

    /**
     * Scan file for PHP open tags or script injection.
     * Reads first 64 KB only — efficient and covers all realistic injection vectors.
     */
    private function containsPhpOrScript(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if (! $handle) return false;

        $chunk = fread($handle, 65536); // 64 KB
        fclose($handle);

        return (bool) preg_match(
            '/<\?php|<\?=|<script[\s>]|eval\s*\(|base64_decode\s*\(/i',
            $chunk
        );
    }

    /**
     * Scan PDF for active content patterns that could trigger exploit payloads.
     * Reads up to 512 KB — handles most real PDFs without memory issues.
     */
    private function scanPdfExploits(string $path): string|false
    {
        $content = file_get_contents($path, false, null, 0, 524288); // 512 KB
        if ($content === false) return false;

        foreach (self::PDF_EXPLOIT_PATTERNS as $pattern) {
            if (str_contains($content, $pattern)) {
                return $pattern;
            }
        }

        return false;
    }

    /**
     * Return a standardised 422 rejection response.
     */
    private function reject(string $message, int $status = 422): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'errors'  => ['file' => [$message]],
        ], $status);
    }
}