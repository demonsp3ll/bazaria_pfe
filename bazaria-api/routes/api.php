<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;


use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategorySpecificationTemplateController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\NotificationController;


use App\Http\Controllers\Vendor\ProductController as VendorProductController;
use App\Http\Controllers\Vendor\ProductImageController as VendorProductImageController;
use App\Http\Controllers\Vendor\ProductVariantController as VendorProductVariantController;
use App\Http\Controllers\Vendor\ProductViewController as VendorProductViewController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\Vendor\ActivityController as VendorActivityController;
use App\Http\Controllers\Vendor\ReviewController as VendorReviewController;
use App\Http\Controllers\Vendor\StockMovementController;
use App\Http\Controllers\Vendor\InventoryController;
use App\Http\Controllers\Vendor\ReturnController as VendorReturnController;
use App\Http\Controllers\Vendor\PayoutController as VendorPayoutController;
use App\Http\Controllers\Vendor\StatementController as VendorStatementController;


use App\Http\Controllers\Buyer\OrderController as BuyerOrderController;
use App\Http\Controllers\Buyer\VendorApplicationController;
use App\Http\Controllers\Buyer\VendorPayoutAccountController;
use App\Http\Controllers\Buyer\ReviewController as BuyerReviewController;
use App\Http\Controllers\Buyer\PaymentController as BuyerPaymentController;
use App\Http\Controllers\Buyer\WishlistController;
use App\Http\Controllers\Buyer\CartController;
use App\Http\Controllers\Buyer\DisputeController;
use App\Http\Controllers\Buyer\ReturnController;
use App\Http\Controllers\Buyer\RefundRequestController as BuyerRefundRequestController;


use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ThreadController as AdminThreadController;
use App\Http\Controllers\Admin\MetricsController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\Admin\RefundRequestController as AdminRefundRequestController;
use App\Http\Controllers\Admin\VendorStatementController as AdminVendorStatementController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\CategoryTemplateController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\TagController as AdminTagController;

use App\Http\Controllers\Visitor\ProductViewController as VisitorProductViewController;
use App\Http\Controllers\Visitor\ProductController as VisitorProductController;
use App\Http\Controllers\Visitor\ProductImageController as VisitorProductImageController;
use App\Http\Controllers\Visitor\ProductVariantController as VisitorProductVariantController;
use App\Http\Controllers\Visitor\ShopController as PublicShopController;
use App\Http\Controllers\Visitor\ReviewController as VisitorReviewController;

use App\Http\Controllers\StripeWebhookController;








Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('throttle:api')->group(function () {








    Route::get('/shops', [PublicShopController::class, 'index']);
    Route::get('/shop/{slug}', [PublicShopController::class, 'show']);
    Route::get('/shop/{slug}/products', [PublicShopController::class, 'products']);


    Route::get('/products', [VisitorProductController::class, 'index']);


    Route::get('/products/{product}/images',   [VisitorProductImageController::class, 'index']);
    Route::get('/products/{product}/variants', [VisitorProductVariantController::class, 'index']);


    Route::get('/products/{product}/reviews',         [VisitorReviewController::class, 'index']);
    Route::get('/products/{product}/reviews/summary', [VisitorReviewController::class, 'summary']);


    Route::get('/products/views/top',   [VisitorProductViewController::class, 'topViewed']);
    Route::get('/products/views/chart', [VisitorProductViewController::class, 'viewsChart']);


    Route::get('/products/sales/top', [VisitorProductController::class, 'topSellers']);


    Route::get('/products/{idOrSlug}', [VisitorProductController::class, 'show'])
        ->where('idOrSlug', '[A-Za-z0-9\-_]+');


    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('/login',    [AuthController::class, 'login'])->middleware('throttle:auth');


    Route::get('/categories',                                [CategoryController::class, 'index']);
    Route::get('/categories/{category}',                     [CategoryController::class, 'show']);
    Route::get('/categories/{category}/specification-template', [CategorySpecificationTemplateController::class, 'show']);
    Route::get('/tags',                                      [TagController::class, 'index']);


    Route::middleware('throttle:60,1')->post('/products/views', [VisitorProductViewController::class, 'store']);






    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', fn (Request $request) => $request->user());
        Route::post('/logout', [AuthController::class, 'logout']);


        Route::middleware('throttle:5,1')->post('/vendor', [VendorApplicationController::class, 'store']);
        Route::patch('/vendor', [VendorApplicationController::class, 'update']);


        Route::get('/notifications',                [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count',   [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/mark-read',     [NotificationController::class, 'markRead']);
        Route::post('/notifications/{id}/mark-read',[NotificationController::class, 'markRead'])->whereUuid('id');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);






        Route::middleware('role:vendor')
            ->prefix('vendor')
            ->name('vendor.')
            ->group(function () {


                Route::get('/shop',            [\App\Http\Controllers\Vendor\ShopController::class, 'show']);
                Route::patch('/shop',          [\App\Http\Controllers\Vendor\ShopController::class, 'update']);
                Route::post('/shop/logo',      [\App\Http\Controllers\Vendor\ShopController::class, 'uploadLogo']);
                Route::post('/shop/banner',    [\App\Http\Controllers\Vendor\ShopController::class, 'uploadBanner']);
                Route::patch('/shop/policies', [\App\Http\Controllers\Vendor\ShopController::class, 'policies']);
                Route::patch('/shop/seo',      [\App\Http\Controllers\Vendor\ShopController::class, 'seo']);
                Route::get('/activity',        [VendorActivityController::class, 'index']);
                Route::get('/stock-movements', [StockMovementController::class, 'index']);


                Route::get('/reviews',                 [VendorReviewController::class, 'index']);
                Route::patch('/reviews/{id}/status',   [VendorReviewController::class, 'updateStatus']);
                Route::delete('/reviews/{id}',         [VendorReviewController::class, 'destroy']);


                Route::apiResource('products', VendorProductController::class)->except('index', 'show');
                Route::get('/products',                    [VendorProductController::class, 'index']);
                Route::get('/products/{product}',          [VendorProductController::class, 'show']);
                Route::patch('/products/{product}/status', [VendorProductController::class, 'updateStatus']);
                Route::patch('/products/{id}/restore',     [VendorProductController::class, 'restore']);
                Route::post('/products/{product}/publish', [VendorProductController::class, 'publish']);


                Route::apiResource('products.variants',  VendorProductVariantController::class);
                Route::middleware('throttle:20,1')->apiResource('products.images', VendorProductImageController::class);
                Route::post('products/{product}/variants/bulk', [VendorProductVariantController::class, 'bulk']);
                Route::post('/variants/{variant}/restock', [InventoryController::class, 'restock']);


                Route::get('/dashboard/referrers',            [VendorDashboardController::class, 'referrerStats']);
                Route::get('/dashboard/views-vs-purchases',   [VendorDashboardController::class, 'viewsVsPurchases']);
                Route::get('/dashboard/low-views',            [VendorDashboardController::class, 'lowViewedProducts']);
                Route::get('/dashboard/views-by-day',         [VendorDashboardController::class, 'viewsByDay']);
                                Route::get('/dashboard/orders-by-day',         [VendorDashboardController::class, 'ordersByDay']);

                Route::get('/dashboard/most-viewed',          [VendorDashboardController::class, 'mostViewedProducts']);
                Route::get('/dashboard/order-stats',          [VendorDashboardController::class, 'orderStats']);
                Route::get('/dashboard/sales-by-day',         [VendorDashboardController::class, 'salesByDay']);
                Route::get('/dashboard/top-selling-products', [VendorDashboardController::class, 'topSellingProducts']);



                Route::get('/products/{product}/views', [VendorProductViewController::class, 'index']);
                Route::get('/products/views/top',       [VendorProductViewController::class, 'topViewed']);
                Route::get('/products/views/chart',     [VendorProductViewController::class, 'viewsChart']);

                Route::get('/products/{product}/insights', [VendorProductViewController::class, 'insights']);



                Route::get('/orders',                     [VendorOrderController::class, 'index']);
                Route::get('/orders/{id}',                [VendorOrderController::class, 'show']);
                Route::patch('/order-items/{id}/status',  [VendorOrderController::class, 'updateItemStatus']);
                Route::patch('/order-items/bulk-status',  [VendorOrderController::class, 'bulkUpdateItemStatus']);


                Route::get('/payout-account',  [VendorPayoutAccountController::class, 'show'])->middleware('throttle:15,1');
                Route::post('/payout-account', [VendorPayoutAccountController::class, 'store'])->middleware('throttle:5,1');
                Route::patch('/payout-account',[VendorPayoutAccountController::class, 'update'])->middleware('throttle:5,1');


                Route::get('/payouts', [VendorPayoutController::class, 'index']);
                Route::get('/payouts/{id}', [VendorPayoutController::class, 'show']);
                Route::get('/statements', [VendorStatementController::class, 'index']);
                Route::get('/statements/{id}', [VendorStatementController::class, 'show']);


                Route::get('/threads',                            [\App\Http\Controllers\Vendor\ThreadController::class, 'index']);
                Route::get('/threads/{conversation}',             [\App\Http\Controllers\Vendor\ThreadController::class, 'show'])->whereNumber('conversation');
                Route::get('/threads/{conversation}/messages',    [\App\Http\Controllers\Vendor\ThreadController::class, 'messages'])->whereNumber('conversation');
                Route::post('/threads/{conversation}/messages',   [\App\Http\Controllers\Vendor\ThreadController::class, 'message'])->whereNumber('conversation');
                Route::post('/threads/{conversation}/propose',    [\App\Http\Controllers\Vendor\ThreadController::class, 'propose'])->whereNumber('conversation');
                Route::post('/threads/{conversation}/close',      [\App\Http\Controllers\Vendor\ThreadController::class, 'close'])->whereNumber('conversation');

                Route::post('/order-items/{id}/refund', [\App\Http\Controllers\Vendor\RefundController::class, 'refundItem'])->whereNumber('id');
                Route::post('/orders/{order}/refund',   [\App\Http\Controllers\Vendor\RefundController::class, 'refundOrder']);

                Route::patch('/returns/{orderItemId}', [VendorReturnController::class, 'update'])->whereNumber('orderItemId');
            });






        Route::prefix('buyer')->group(function () {
            Route::post('/payments/intent', [BuyerPaymentController::class, 'createIntent'])->middleware('throttle:20,1');

            Route::post('/refund-requests', [BuyerRefundRequestController::class, 'store']);
            Route::get('/refund-requests',  [BuyerRefundRequestController::class, 'index']);


            Route::get('/wishlist',               [WishlistController::class, 'index']);
            Route::post('/wishlist/{product}',    [WishlistController::class, 'store']);
            Route::delete('/wishlist/{product}',  [WishlistController::class, 'destroy']);


            Route::get('/cart',                [CartController::class, 'index']);
            Route::post('/cart/items',         [CartController::class, 'store']);
            Route::patch('/cart/items/{id}',   [CartController::class, 'updateItem']);
            Route::delete('/cart/items/{id}',  [CartController::class, 'destroyItem']);
            Route::delete('/cart/clear',       [CartController::class, 'clear']);


            Route::get('/orders',              [BuyerOrderController::class, 'index']);
            Route::get('/orders/{order}',         [BuyerOrderController::class, 'show']);
            Route::post('/orders',             [BuyerOrderController::class, 'store']);
            Route::post('/orders/{order}/cancel', [BuyerOrderController::class, 'cancel']);
            Route::post('/orders/{order}/items/{item}/cancel', [BuyerOrderController::class, 'cancelItem']);



            Route::get('/disputes', [DisputeController::class, 'index']);
            Route::post('/orders/{order}/disputes',        [DisputeController::class, 'store']);
            Route::get('/disputes/{orderItemId}',          [DisputeController::class, 'show']);
            Route::post('/disputes/{orderItemId}/close',   [DisputeController::class, 'close']);
            Route::post('/disputes/{orderItemId}/messages',[DisputeController::class, 'message']);
            Route::get('/disputes/{orderItemId}/messages', [DisputeController::class, 'messages']);
            Route::post('/disputes/{orderItemId}/escalate',[DisputeController::class, 'escalate']);


Route::get('/reviews',                 [BuyerReviewController::class, 'index']);
Route::get('/reviews/eligible',       [BuyerReviewController::class, 'eligible']);
Route::post('/reviews',               [BuyerReviewController::class, 'store']);

Route::patch('/reviews/{review}',     [BuyerReviewController::class, 'update'])->whereNumber('review');
Route::delete('/reviews/{review}',    [BuyerReviewController::class, 'destroy'])->whereNumber('review');

Route::post('/reviews/{id}/helpful',  [BuyerReviewController::class, 'markHelpful'])->whereNumber('id');



            Route::post('/coupons/preview', [\App\Http\Controllers\Buyer\CouponController::class, 'preview'])->middleware('throttle:20,1');
        });






        Route::middleware('role:admin')
            ->prefix('admin')
            ->name('admin.')
            ->group(function () {

                      Route::get('products/search', [AdminProductController::class, 'search']);


        Route::apiResource('products', AdminProductController::class)
            ->only(['index','show']);

        Route::get('products/{id}', [AdminProductController::class, 'show'])
            ->whereNumber('id');
                Route::apiResource('products', AdminProductController::class)->only(['index','show']);
                Route::patch('products/{id}/moderate', [AdminProductController::class, 'moderate'])->whereNumber('id');


                Route::apiResource('categories',     CategoryController::class)->except(['index', 'show']);
                Route::apiResource('tags',           TagController::class)->except(['index', 'show']);
                Route::apiResource('specifications', CategorySpecificationTemplateController::class)->except('show');


                Route::apiResource('orders', AdminOrderController::class);

    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/export', [AdminOrderController::class, 'export']);
    Route::get('/orders/{id}', [AdminOrderController::class, 'show']);


                Route::get('/threads',                         [AdminThreadController::class, 'index']);
                Route::get('/threads/{conversation}',          [AdminThreadController::class, 'show']);
                Route::get('/threads/{conversation}/messages', [AdminThreadController::class, 'messages']);
                Route::post('/threads/{conversation}/messages',[AdminThreadController::class, 'message']);
                Route::post('/threads/{conversation}/resolve', [AdminThreadController::class, 'resolve']);
                Route::post('/threads/{conversation}/close',   [AdminThreadController::class, 'close']);


                Route::get('/vendors',               [AdminVendorController::class, 'index']);
                Route::get('/vendors/{id}',          [AdminVendorController::class, 'show'])->whereNumber('id');
                Route::patch('/vendors/{id}/status', [AdminVendorController::class, 'updateStatus'])->whereNumber('id');


                Route::get('/refund-requests',           [AdminRefundRequestController::class, 'index']);
                Route::get('/refund-requests/{id}',      [AdminRefundRequestController::class, 'show'])->whereNumber('id');
                Route::patch('/refund-requests/{id}',    [AdminRefundRequestController::class, 'update'])->whereNumber('id');


                Route::get('/vendor-statements',                                   [AdminVendorStatementController::class, 'index']);
                Route::get('/vendor-statements/{id}',                              [AdminVendorStatementController::class, 'show']);
                Route::post('/vendor-statements/{id}/recompute',                   [AdminVendorStatementController::class, 'recompute']);
                Route::post('/vendor-statements/{id}/payouts',                     [AdminVendorStatementController::class, 'createPayout']);
                Route::post('/vendor-statements/{id}/close',                       [AdminVendorStatementController::class, 'close']);
                Route::post('/vendor-statements/{id}/payouts/{payoutId}/mark-paid',[AdminVendorStatementController::class, 'payPayout']);


                Route::apiResource('coupons', \App\Http\Controllers\Admin\CouponController::class);


                Route::get('metrics/overview', [MetricsController::class, 'overview']);


Route::get('/users',            [AdminUserController::class, 'index']);
Route::get('/users/search',     [AdminUserController::class, 'index']);
Route::get('/users/export',     [AdminUserController::class, 'export']);
Route::get('/users/{id}',       [AdminUserController::class, 'show'])->whereNumber('id');
Route::patch('/users/{id}/status', [AdminUserController::class, 'updateStatus'])->whereNumber('id');
Route::post('/users/{id}/notify',  [AdminUserController::class, 'notifyUser'])->whereNumber('id');





        Route::get('tags', [AdminTagController::class, 'index'])->name('tags.index');
        Route::post('tags', [AdminTagController::class, 'store'])->name('tags.store');
        Route::get('tags/{tag}', [AdminTagController::class, 'show'])->name('tags.show');
        Route::put('tags/{tag}', [AdminTagController::class, 'update'])->name('tags.update');
        Route::delete('tags/{tag}', [AdminTagController::class, 'destroy'])->name('tags.destroy');


        Route::get('categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{category}', [AdminCategoryController::class, 'show'])->name('categories.show');
        Route::put('categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');


        Route::get('category-templates', [CategoryTemplateController::class, 'index'])->name('templates.index');
        Route::post('category-templates', [CategoryTemplateController::class, 'store'])->name('templates.store');
        Route::get('category-templates/{template}', [CategoryTemplateController::class, 'show'])->name('templates.show');
        Route::put('category-templates/{template}', [CategoryTemplateController::class, 'update'])->name('templates.update');
        Route::delete('category-templates/{template}', [CategoryTemplateController::class, 'destroy'])->name('templates.destroy');
            });






        Route::prefix('buyer')->group(function () {

            Route::get('/profile',            [\App\Http\Controllers\Buyer\ProfileController::class, 'show']);
            Route::patch('/profile',          [\App\Http\Controllers\Buyer\ProfileController::class, 'update']);
            Route::post('/profile/avatar',    [\App\Http\Controllers\Buyer\ProfileController::class, 'avatar']);


            Route::get('/addresses',                [\App\Http\Controllers\Buyer\AddressController::class, 'index']);
            Route::post('/addresses',               [\App\Http\Controllers\Buyer\AddressController::class, 'store']);
            Route::patch('/addresses/{id}',         [\App\Http\Controllers\Buyer\AddressController::class, 'update']);
            Route::delete('/addresses/{id}',        [\App\Http\Controllers\Buyer\AddressController::class, 'destroy']);
            Route::patch('/addresses/{id}/default', [\App\Http\Controllers\Buyer\AddressController::class, 'makeDefault']);


            Route::get('/follows', [\App\Http\Controllers\Buyer\FollowController::class, 'index']);
            Route::post('/follows/{vendorId}',  [\App\Http\Controllers\Buyer\FollowController::class, 'store'])->whereNumber('vendorId')->middleware('throttle:30,1');
            Route::delete('/follows/{vendorId}',[\App\Http\Controllers\Buyer\FollowController::class, 'destroy'])->whereNumber('vendorId')->middleware('throttle:30,1');
        });

    });
});
