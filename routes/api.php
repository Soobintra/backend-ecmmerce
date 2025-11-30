<?php

use App\Http\Controllers\Admin\ProductExpiryController;
use App\Http\Controllers\Client\KhqrController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Sales\CheckoutController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\BatchController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\SupplyController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\SupplyItemController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Auth\AccountSecurityController;


Route::post('register', [AuthController::class, 'register']);
Route::post('login',    [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
     Route::prefix('profile')->group(function () {
        Route::put('/email', [AccountSecurityController::class, 'updateEmail']);
        Route::put('/password', [AccountSecurityController::class, 'updatePassword']);
        Route::post('/twofa/toggle', [AccountSecurityController::class, 'toggleTwoFA']);
    });
    Route::get('profile', [AuthController::class, 'profile']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::middleware('auth:api')->post('/verify-2fa', [AccountSecurityController::class, 'verify']);
});
 Route::middleware(['auth:api','role:admin'])->group(function () {
        Route::get('admin/dashboard', [DashboardController::class, 'show'])
            ->middleware('role:admin');
        Route::post('sales/checkout', [CheckoutController::class, 'store'])
            ->middleware('role:cashier,admin');
});
Route::prefix('admin')->group(function () {
    // Brands
    Route::get('brands', [BrandController::class, 'index']);
    Route::post('brands', [BrandController::class, 'store']);
    Route::get('brands/{brand}', [BrandController::class, 'show']);
    Route::put('brands/{brand}', [BrandController::class, 'update']);
    Route::delete('brands/{brand}', [BrandController::class, 'destroy']);

    // Categories
    Route::get('categories', [CategoryController::class, 'index']);
    Route::post('categories', [CategoryController::class, 'store']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);
    Route::put('categories/{category}', [CategoryController::class, 'update']);
    Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

    Route::get('products', [ProductController::class, 'index']);
    Route::post('products', [ProductController::class, 'store']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::put('products/{product}', [ProductController::class, 'update']);
    Route::delete('products/{product}', [ProductController::class, 'destroy']);

     Route::get('/expiring-products', [ProductExpiryController::class, 'index']);
});

Route::middleware(['auth:api'])->group(function () { 
    Route::get('cart', [ProductController::class, 'cart']); 
});
Route::middleware(['auth:api'])->group(function () {
    Route::get('batches', [BatchController::class, 'index']);
    Route::get('batches/{batch}', [BatchController::class, 'show']);
});
Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::post('batches', [BatchController::class, 'store']);
    Route::put('batches/{batch}', [BatchController::class, 'update']);

    Route::put('batches/{batch}/expiry',  [BatchController::class, 'updateExpiry']);
    Route::post('batches/{batch}/discard',[BatchController::class, 'discard']);
    Route::put('batches/{batch}/status',  [BatchController::class, 'setStatus']);
});
Route::middleware(['auth:api'])->group(function () {
    Route::get('customers', [CustomerController::class, 'index']);
    Route::get('customers/{customer}', [CustomerController::class, 'show']);
});

// admin-only writes
Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::post('customers', [CustomerController::class, 'store']);
    Route::put('customers/{customer}', [CustomerController::class, 'update']);
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy']);
});


Route::middleware(['auth:api'])->group(function () {
    Route::get('promotions', [PromotionController::class, 'index']);
    Route::get('promotions/{promotion}', [PromotionController::class, 'show']);
});

Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::post('promotions', [PromotionController::class, 'store']);
    Route::put('promotions/{promotion}', [PromotionController::class, 'update']);
    Route::delete('promotions/{promotion}', [PromotionController::class, 'destroy']);
});

Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::get('suppliers', [SupplierController::class, 'index']);
    Route::get('suppliers/{supplier}', [SupplierController::class, 'show']);
});

Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::post('suppliers', [SupplierController::class, 'store']);
    Route::put('suppliers/{supplier}', [SupplierController::class, 'update']);
    Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy']);
});

Route::middleware(['auth:api'])->group(function () {
    Route::get('supplies', [SupplyController::class, 'index']);
    Route::get('supplies/{supply}', [SupplyController::class, 'show']);
});
Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::post('supplies', [SupplyController::class, 'store']);
    Route::put('supplies/{supply}', [SupplyController::class, 'update']);
    Route::delete('supplies/{supply}', [SupplyController::class, 'destroy']);
});
Route::prefix('stocks')->group(function () {
    Route::get('/', [StockController::class, 'index']);
    Route::get('/{stock}', [StockController::class, 'show']);
    Route::post('/', [StockController::class, 'store']);
    Route::put('/{stock}', [StockController::class, 'update']);
    Route::delete('/{stock}', [StockController::class, 'destroy']);
});

Route::get('/stock-report', [StockController::class, 'report']);
Route::get('/reports/stock-diff', [StockController::class, 'difference']);

Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::post('stocks', [StockController::class, 'store']);
    Route::put('stocks/{stock}', [StockController::class, 'update']);
    Route::delete('stocks/{stock}', [StockController::class, 'destroy']);
});
Route::middleware(['auth:api'])->group(function () {
    Route::get('stock-report', [StockController::class, 'index']);
    Route::get('stocks', [StockController::class, 'index']);   // list
    Route::get('reports/stock-diff', [StockController::class, 'difference']);
    Route::get('stocks/{stock}', [StockController::class, 'show']); // optional
});
Route::middleware(['auth:api'])->group(function () {
    Route::get('supply-items', [SupplyItemController::class, 'index']);
    Route::get('supply-items/{supplyItem}', [SupplyItemController::class, 'show']);
});
Route::middleware(['auth:api','role:admin'])->group(function () {
    Route::post('supply-items', [SupplyItemController::class, 'store']);
    Route::put('supply-items/{supplyItem}', [SupplyItemController::class, 'update']);
    Route::delete('supply-items/{supplyItem}', [SupplyItemController::class, 'destroy']);
});


Route::middleware(['auth:api'])->group(function () {
    Route::get('sales', [SaleController::class, 'index']);
    Route::get('sales/{sale}', [SaleController::class, 'show']);
    Route::post('sales', [SaleController::class, 'store']); // cashier/admin
});
Route::prefix('supplies')->group(function () {
    Route::get('/', [SupplyController::class, 'index']);
    Route::get('/{supply}', [SupplyController::class, 'show']);
    Route::post('/', [SupplyController::class, 'store']);
    Route::put('/{supply}', [SupplyController::class, 'update']);
    Route::delete('/{supply}', [SupplyController::class, 'destroy']);
});


use App\Http\Controllers\Client\ClientProductController;
use App\Http\Controllers\Client\ClientCartController;
use App\Http\Controllers\Client\ClientWishlistController;
use App\Http\Controllers\Client\ClientProfileController;
    use App\Http\Controllers\Client\OtpController;
Route::prefix('client')->group(function () {
    Route::get('products', [ClientProductController::class, 'index']);
    Route::get('products/{id}', [ClientProductController::class, 'show']);
});

Route::prefix('client')->group(function () {
    Route::middleware('auth:api')->group(function () {
        Route::get('/cart', [ClientCartController::class, 'index']);
        Route::post('/cart', [ClientCartController::class, 'store']);
        Route::put('/cart/{id}', [ClientCartController::class, 'update']);
        Route::delete('/cart/{id}', [ClientCartController::class, 'destroy']);
        Route::get('/cart/count', [ClientCartController::class, 'count']);
        Route::put('/cart/update-by-product/{productId}', [ClientCartController::class, 'updateQuantity']);
        Route::get('/wishlist', [ClientWishlistController::class, 'index']);
        Route::post('/wishlist', [ClientWishlistController::class, 'store']);
        Route::delete('/wishlist/{id}', [ClientWishlistController::class, 'destroy']);
        Route::get('/wishlist/count', [ClientWishlistController::class, 'count']);
        Route::get('/profile', [ClientProfileController::class, 'show']);
        Route::put('/profile/update', [ClientProfileController::class, 'update']);

    });



});
use App\Http\Controllers\Client\ClientCategoryController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\PasswordResetController;

Route::prefix('client')->group(function () {
    Route::get('/categories', [ClientCategoryController::class, 'index']);
    Route::get('/categories/{id}', [ClientCategoryController::class, 'show']);
});
Route::middleware('auth:api')->prefix('client')->group(function () {
    Route::post('/profile/two-fa-toggle', [ClientProfileController::class, 'toggleTwoFA']);
    Route::post('/profile/regenerate-backup-codes', [ClientProfileController::class, 'regenerateBackupCodes']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders', [OrderController::class, 'index']); 
    Route::get('/orders/{orderCode}', [OrderController::class, 'show']); 
    Route::get('/orders/{id}/receipt', [OrderController::class, 'downloadReceipt']);
});
use App\Http\Controllers\Client\TwoFactorController;
Route::prefix('auth')->group(function () {
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetCode']);
    Route::post('/verify-reset-code', [PasswordResetController::class, 'verifyCode']);
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);
    
});
Route::post('/verify-2fa', [TwoFactorController::class, 'verifyTwoFactor']);
Route::post('/request-otp', [OtpController::class, 'requestOtp']);
Route::post('/verify-otp', [OtpController::class, 'verifyOtp']);

use App\Http\Controllers\Client\ClientBrandController;

use App\Http\Controllers\Client\TelegramChartBotController;

Route::prefix('client')->group(function () {
    Route::post('/send-telegram', [TelegramChartBotController::class, 'sendMessage']);
    Route::get('/brands', [ClientBrandController::class, 'index']);
    Route::get('/brands/{id}', [ClientBrandController::class, 'show']);
});    

Route::prefix('client')->group(function () {
    Route::post('/bakong/create', [KhqrController::class, 'create']);
    Route::get('/bakong/status/{md5}', [KhqrController::class, 'status']);
    Route::get('/bakong/get/{md5}', [KhqrController::class, 'getPayment']);
});
