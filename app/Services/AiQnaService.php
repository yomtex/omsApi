<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiQnaService
{
    /**
     * Generate Q&A pairs from raw text content using Groq API.
     * Free tier: 14,400 requests/day, very fast inference.
     */
    public function generate(string $content, int $count = 50): array
    {
        $apiKey = config('services.groq.key');

        if (empty($apiKey)) {
            throw new \Exception('Groq API key not configured. Add GROQ_API_KEY to .env');
        }

        Log::info("[QnA] Calling Groq API for {$count} pairs...");

        $response = Http::timeout(60)->withHeaders([
            'Content-Type'  => 'application/json',
            'Authorization' => "Bearer {$apiKey}",
        ])->post('https://api.groq.com/openai/v1/chat/completions', [
            // 'model'       => 'llama-3.1-8b-instant',
            'model'       => 'llama-3.3-70b-versatile',
            'temperature' => 0.5,
            'max_tokens'  => 8192,
            'messages'    => [
                [
                    'role'    => 'system',
                    'content' => 'You are a product Q&A assistant. You ONLY respond with a valid JSON array. No explanation, no markdown, no code blocks, no extra text. Start your response with [ and end with ].',
                ],
                [
                    'role'    => 'user',
                    'content' => "Generate exactly {$count} unique question and answer pairs based on the product info below. Cover: features, specifications, usage, warranty, compatibility, maintenance, pricing, availability, and common FAQs. All questions must be distinct.\n\nYour entire response must be ONLY a JSON array starting with [ and ending with ]. No other text.\nFormat: [{\"question\":\"...\",\"answer\":\"...\"}]\n\nProduct Info:\n{$content}",
                ],
            ],
        ]);

        if (! $response->successful()) {
            throw new \Exception('Groq API error: ' . $response->body());
        }

        $text = $response->json('choices.0.message.content', '');

        Log::info("[QnA] Raw Groq response length: " . strlen($text) . " | Preview: " . substr($text, 0, 150));

        $pairs = $this->parseJsonResponse($text);

        if ($pairs === null) {
            Log::error("[QnA] Failed to parse Groq response: " . substr($text, 0, 300));
            throw new \Exception('Failed to parse AI response. Please try again.');
        }

        $filtered = array_values(array_filter($pairs, fn($pair) =>
            ! empty($pair['question']) && ! empty($pair['answer'])
        ));

        Log::info("[QnA] Groq returned " . count($filtered) . " valid pairs");

        return $filtered;
    }

    /**
     * Robustly extract a JSON array from the AI response.
     * Handles: extra text before/after, markdown fences, truncated arrays.
     */
    private function parseJsonResponse(string $text): ?array
    {
        // 1. Strip markdown code fences
        $text = preg_replace('/```json\s*/i', '', $text);
        $text = preg_replace('/```\s*/i', '', $text);
        $text = trim($text);

        // 2. Try direct parse first
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // 3. Extract the JSON array between first [ and last ]
        $start = strpos($text, '[');
        $end   = strrpos($text, ']');

        if ($start !== false && $end !== false && $end > $start) {
            $jsonString = substr($text, $start, $end - $start + 1);
            $decoded    = json_decode($jsonString, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        // 4. Response might be truncated — try to recover partial valid pairs
        // Find all complete {"question":...,"answer":...} objects
        if ($start !== false) {
            $partial = substr($text, $start);
            // Close any incomplete array
            $partial = rtrim($partial, ", \n\r\t");
            if (! str_ends_with($partial, ']')) {
                // Remove last incomplete object if any
                $lastComplete = strrpos($partial, '},');
                if ($lastComplete !== false) {
                    $partial = substr($partial, 0, $lastComplete + 1) . ']';
                } else {
                    $lastComplete = strrpos($partial, '}');
                    if ($lastComplete !== false) {
                        $partial = substr($partial, 0, $lastComplete + 1) . ']';
                    }
                }
            }
            $decoded = json_decode($partial, true);
            if (is_array($decoded) && count($decoded) > 0) {
                Log::warning("[QnA] Recovered " . count($decoded) . " pairs from truncated response");
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Extract text from a document URL.
     * Supports: .pdf (via poppler or regex fallback), .docx, .doc, .txt
     */
    public function extractTextFromUrl(string $url, ?string $bytes = null): string
    {
        try {
            if ($bytes === null) {
                $response = Http::timeout(30)->get($url);
                if (! $response->successful()) {
                    Log::warning("[QnA] Failed to download document: {$url} — HTTP {$response->status()}");
                    return '';
                }
                $bytes    = $response->body();
                $mimeType = $response->header('Content-Type') ?? '';
            } else {
                $mimeType = '';
            }

            $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            $ext = strtok($ext, '?&');

            return match (true) {
                $ext === 'pdf' || Str::contains($mimeType, 'pdf')               => $this->extractPdf($bytes),
                $ext === 'docx' || Str::contains($mimeType, 'wordprocessingml') => $this->extractDocx($bytes),
                $ext === 'doc'  || Str::contains($mimeType, 'msword')           => $this->extractDoc($bytes),
                in_array($ext, ['txt', 'md', 'csv'])                            => $bytes,
                default => $this->tryGuessParsing($bytes, $mimeType),
            };

        } catch (\Exception $e) {
            Log::warning("[QnA] extractTextFromUrl failed for {$url}: " . $e->getMessage());
            return '';
        }
    }

    private function extractPdf(string $bytes): string
    {
        $tmp = $this->writeTmp($bytes, 'pdf');

        if ($this->commandExists('pdftotext')) {
            $out = shell_exec("pdftotext -enc UTF-8 " . escapeshellarg($tmp) . " - 2>/dev/null");
            @unlink($tmp);
            return $this->clean($out ?? '');
        }

        @unlink($tmp);
        preg_match_all('/BT\s*(.*?)\s*ET/s', $bytes, $matches);
        $lines = [];
        foreach ($matches[1] as $block) {
            preg_match_all('/\(([^)]*)\)\s*Tj/', $block, $tj);
            foreach ($tj[1] as $t) $lines[] = $t;
        }
        return $this->clean(implode(' ', $lines));
    }

    private function extractDocx(string $bytes): string
    {
        $tmp = $this->writeTmp($bytes, 'docx');
        try {
            $zip = new \ZipArchive();
            if ($zip->open($tmp) !== true) return '';
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($xml === false) return '';
            $text = strip_tags(str_replace(['</w:p>', '</w:tr>'], ["\n", "\n"], $xml));
            return $this->clean(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        } finally {
            @unlink($tmp);
        }
    }

    private function extractDoc(string $bytes): string
    {
        if ($this->commandExists('antiword')) {
            $tmp = $this->writeTmp($bytes, 'doc');
            $out = shell_exec("antiword " . escapeshellarg($tmp) . " 2>/dev/null");
            @unlink($tmp);
            return $this->clean($out ?? '');
        }
        preg_match_all('/[\x20-\x7E]{5,}/', $bytes, $m);
        return $this->clean(implode(' ', $m[0]));
    }

    private function tryGuessParsing(string $bytes, string $mimeType): string
    {
        $candidates = [
            $this->extractPdf($bytes),
            $this->extractDocx($bytes),
            $this->extractDoc($bytes),
            $bytes,
        ];
        usort($candidates, fn($a, $b) => strlen($b) - strlen($a));
        $best      = $candidates[0];
        $printable = preg_replace('/[^\x20-\x7E]/', '', $best);
        if (strlen($best) > 0 && (strlen($printable) / strlen($best)) > 0.5) {
            return $this->clean($best);
        }
        return '';
    }

    private function writeTmp(string $bytes, string $ext): string
    {
        $path = sys_get_temp_dir() . '/qna_' . Str::random(10) . '.' . $ext;
        file_put_contents($path, $bytes);
        return $path;
    }

    private function clean(string $text): string
    {
        $text = str_replace("\x00", '', $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        return trim($text);
    }

    private function commandExists(string $cmd): bool
    {
        return ! empty(shell_exec("command -v " . escapeshellarg($cmd) . " 2>/dev/null"));
    }
}