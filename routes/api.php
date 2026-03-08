<?php

/**
 * routes/api.php — Production Grade Routes
 *
 * All new/changed lines are marked with // ← NEW or // ← CHANGED
 */

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\Auth\AuthController;
use App\Http\Controllers\API\V1\ProfileController;
use App\Http\Controllers\API\V1\ProductController;
use App\Http\Controllers\API\V1\CategoryController;
use App\Http\Controllers\API\V1\OrderController;
use App\Http\Controllers\API\V1\ProductReviewController;
use App\Http\Controllers\API\V1\SellerReviewController;
use App\Http\Controllers\API\V1\FavoriteController;
use App\Http\Controllers\API\V1\ConversationController;
use App\Http\Controllers\API\V1\MessageController;
use App\Http\Controllers\API\V1\WalletController;
use App\Http\Controllers\API\V1\SellerPlanController;
use App\Http\Controllers\API\V1\SellerVerificationController;
use App\Http\Controllers\API\V1\KycController;
use App\Http\Controllers\API\V1\ImageHashController;
use App\Http\Controllers\API\V1\ImageMetadataController;
use App\Http\Controllers\API\V1\ProductDocumentController;
use App\Http\Controllers\API\V1\ProductQnaController;
use App\Http\Controllers\API\V1\SearchHistoryController;
use App\Http\Controllers\API\V1\UploadController;
use App\Http\Controllers\API\V1\PaystackWebhookController;
use App\Http\Controllers\API\V1\Admin\AdminProfileController;
use App\Http\Controllers\API\V1\Admin\AdminProductController;
use App\Http\Controllers\API\V1\Admin\AdminOrderController;
use App\Http\Controllers\API\V1\Admin\AdminWalletController;
use App\Http\Controllers\API\V1\Admin\AdminSellerPlanController;
use App\Http\Controllers\API\V1\Admin\AdminKycController;
use App\Http\Controllers\API\V1\Admin\AdminUserRoleController;
use App\Http\Controllers\API\V1\Admin\AdminSettingController;
use App\Http\Controllers\API\V1\Admin\AdminImageMetadataController;
use App\Http\Controllers\API\V1\Admin\AdminProductQnaController;
use App\Http\Controllers\API\V1\Admin\AdminUserController;      // ← NEW

Route::post('v1/webhooks/paystack', [PaystackWebhookController::class, 'handle']);

Route::prefix('v1')->middleware('check.app.key')->group(function () {

    // ── Auth ──────────────────────────────────────────────────────────
    Route::prefix('auth')->middleware('throttle:10,1')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login',    [AuthController::class, 'login']);

        Route::middleware('auth:api')->group(function () {
            Route::post('logout',  [AuthController::class, 'logout']);
            Route::post('refresh', [AuthController::class, 'refresh']);
            Route::get('user',     [AuthController::class, 'user']);
        });
    });

    // ── Public ────────────────────────────────────────────────────────
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('profiles',           [ProfileController::class, 'index']);
        Route::get('profiles/{user_id}', [ProfileController::class, 'show']);
        Route::get('products',           [ProductController::class, 'index']);
        Route::get('products/{id}',      [ProductController::class, 'show']);
        Route::get('categories',         [CategoryController::class, 'index']);
        Route::get('products/{product_id}/reviews', [ProductReviewController::class, 'index']);
        Route::get('sellers/{seller_id}/reviews',   [SellerReviewController::class, 'index']);
        Route::get('seller-verifications/{user_id}', [SellerVerificationController::class, 'show']);
        Route::get('products/{product_id}/qna',      [ProductQnaController::class, 'index']);
        Route::get('products/{product_id}/documents',[ProductDocumentController::class, 'index']);

        // Paystack public key — safe to expose, needed for Paystack.js          ← NEW
        Route::get('wallet/paystack-key', [WalletController::class, 'paystackPublicKey']);
    });

    // ── Authenticated ──────────────────────────────────────────────────
    Route::middleware(['auth:api', 'check.suspended', 'throttle:60,1'])->group(function () {

        // Profile
        Route::put('profiles/{user_id}', [ProfileController::class, 'update']);

        // Products
        Route::post('products',        [ProductController::class, 'store']);
        Route::put('products/{id}',    [ProductController::class, 'update']);
        Route::delete('products/{id}', [ProductController::class, 'destroy']);

        // Orders
        Route::get('orders',       [OrderController::class, 'index']);
        Route::get('orders/{id}',  [OrderController::class, 'show']);
        Route::post('orders',      [OrderController::class, 'store']);

        // Reviews
        Route::post('products/{product_id}/reviews', [ProductReviewController::class, 'store']);
        Route::put('product-reviews/{id}',           [ProductReviewController::class, 'update']);
        Route::delete('product-reviews/{id}',        [ProductReviewController::class, 'destroy']);
        Route::post('sellers/{seller_id}/reviews',   [SellerReviewController::class, 'store']);
        Route::put('seller-reviews/{id}',            [SellerReviewController::class, 'update']);
        Route::delete('seller-reviews/{id}',         [SellerReviewController::class, 'destroy']);

        // Q&A
        Route::put('products/{product_id}/qna/{qna_id}',     [ProductQnaController::class, 'update']);
        Route::post('products/{product_id}/qna',             [ProductQnaController::class, 'store']);
        Route::delete('products/{product_id}/qna/{qna_id}',  [ProductQnaController::class, 'destroy']);
        Route::post('products/{product_id}/generate-qna',    [ProductQnaController::class, 'generate'])
            ->middleware('throttle:5,1');

        // Favorites
        Route::get('favorites',          [FavoriteController::class, 'index']);
        Route::post('favorites',         [FavoriteController::class, 'store']);
        Route::delete('favorites/{id}',  [FavoriteController::class, 'destroy']);

        // Conversations
        Route::get('conversations',                 [ConversationController::class, 'index']);
        Route::post('conversations',                [ConversationController::class, 'store']);
        Route::get('conversations/{id}/messages',   [MessageController::class, 'index']);
        Route::post('conversations/{id}/messages',  [MessageController::class, 'store']);

        // Wallet
        Route::get('wallets/me',                [WalletController::class, 'show']);
        Route::post('wallets/charges-preview',  [WalletController::class, 'chargesPreview']);  // ← NEW
        Route::post('wallets/fund',             [WalletController::class, 'fund']);
        Route::post('wallets/verify',           [WalletController::class, 'verify']);
        Route::get('wallets/transactions',      [WalletController::class, 'transactions']);

        // Seller Plan
        Route::get('seller-plans/me', [SellerPlanController::class, 'show']);

        // Seller Verification
        Route::put('seller-verifications/{user_id}', [SellerVerificationController::class, 'update']);

        // KYC
        Route::get('kyc/me', [KycController::class, 'show']);
        Route::put('kyc/me', [KycController::class, 'update']);

        // Image utilities
        Route::post('image-hashes/check', [ImageHashController::class, 'check']);
        Route::post('image-hashes',       [ImageHashController::class, 'store']);
        Route::post('image-metadata',     [ImageMetadataController::class, 'store']);

        // Product documents
        Route::post('product-documents',        [ProductDocumentController::class, 'store']);
        Route::delete('product-documents/{id}', [ProductDocumentController::class, 'destroy']);

        // Search history
        Route::get('search-history',          [SearchHistoryController::class, 'index']);
        Route::post('search-history',         [SearchHistoryController::class, 'store']);
        Route::delete('search-history/{id}',  [SearchHistoryController::class, 'destroy']);
        Route::delete('search-history',       [SearchHistoryController::class, 'clear']);

        // Upload
        Route::post('upload', [UploadController::class, 'store'])->middleware('throttle:20,1');
    });

    // ── Admin ──────────────────────────────────────────────────────────
    Route::prefix('admin')->middleware(['auth:api', 'is.admin', 'throttle:60,1'])->group(function () {

        // Product management
        Route::get('products',              [AdminProductController::class, 'index']);
        Route::put('products/{id}/approve', [AdminProductController::class, 'approve']);

        // Profile management
        Route::put('profiles/{user_id}/suspend', [AdminProfileController::class, 'suspend']);
        Route::put('profiles/{user_id}/block',   [AdminProfileController::class, 'block']);

        // ── Full User Management ─────────────────────────────────── ← NEW BLOCK
        Route::get('users',                      [AdminUserController::class, 'index']);
        Route::get('users/{id}',                 [AdminUserController::class, 'show']);
        Route::put('users/{id}/suspend',         [AdminUserController::class, 'suspend']);
        Route::put('users/{id}/unsuspend',       [AdminUserController::class, 'unsuspend']);
        Route::put('users/{id}/block',           [AdminUserController::class, 'block']);
        Route::put('users/{id}/unblock',         [AdminUserController::class, 'unblock']);
        Route::put('users/{id}/role',            [AdminUserController::class, 'updateRole']);
        Route::put('users/{id}/plan',            [AdminUserController::class, 'updatePlan']);
        Route::delete('users/{id}',              [AdminUserController::class, 'destroy']);
        // ────────────────────────────────────────────────────────────

        // Orders
        Route::put('orders/{id}', [AdminOrderController::class, 'update']);

        // Categories
        Route::post('categories',        [CategoryController::class, 'store']);
        Route::put('categories/{id}',    [CategoryController::class, 'update']);
        Route::delete('categories/{id}', [CategoryController::class, 'destroy']);

        // Wallets
        Route::put('wallets/{user_id}/freeze', [AdminWalletController::class, 'freeze']);

        // Seller plans (legacy — kept for backward compat)
        Route::put('seller-plans/{user_id}', [AdminSellerPlanController::class, 'update']);

        // KYC
        Route::get('kyc',           [AdminKycController::class, 'index']);
        Route::put('kyc/{user_id}', [AdminKycController::class, 'update']);

        // Legacy role endpoints (kept for backward compat)
        Route::get('user-roles',          [AdminUserRoleController::class, 'index']);
        Route::post('user-roles',         [AdminUserRoleController::class, 'store']);
        Route::delete('user-roles/{id}',  [AdminUserRoleController::class, 'destroy']);

        // Settings
        Route::get('settings',  [AdminSettingController::class, 'index']);
        Route::post('settings', [AdminSettingController::class, 'upsert']);

        // Image metadata
        Route::get('image-metadata',       [AdminImageMetadataController::class, 'index']);
        Route::put('image-metadata/{id}',  [AdminImageMetadataController::class, 'update']);

        // Q&A
        Route::put('product-qna/{id}',         [AdminProductQnaController::class, 'update']);
        Route::put('product-qna/{id}/approve', [AdminProductQnaController::class, 'approve']); // ← NEW
    });
});