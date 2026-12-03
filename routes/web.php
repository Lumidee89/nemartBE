<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Storefront;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront (public)
|--------------------------------------------------------------------------
*/
Route::get('/', Storefront\HomeController::class)->name('home');
Route::get('shop', [Storefront\CatalogController::class, 'index'])->name('shop');
Route::get('categories/{category:slug}', [Storefront\CatalogController::class, 'index'])->name('categories.show');
Route::get('products/{slug}', [Storefront\CatalogController::class, 'show'])->name('products.show');
Route::get('compare', [Storefront\CatalogController::class, 'compare'])->name('compare');

Route::get('cart', [Storefront\CartController::class, 'show'])->name('cart.show');
Route::post('cart/items', [Storefront\CartController::class, 'store'])->name('cart.items.store');
Route::patch('cart/items/{item}', [Storefront\CartController::class, 'update'])->name('cart.items.update');
Route::delete('cart/items/{item}', [Storefront\CartController::class, 'destroy'])->name('cart.items.destroy');

// Payment gateway return URL — public (the app may open the gateway in a signed-out browser).
Route::get('checkout/callback', Storefront\PaymentCallbackController::class)->name('checkout.callback');
// Mobile app return URL — verifies, then redirects to the app's URL scheme.
Route::get('checkout/app-callback', [Storefront\PaymentCallbackController::class, 'app'])->name('checkout.app-callback');

// Local "fake" gateway hosted page (404 in production; signed URLs only).
Route::middleware('signed')->group(function () {
    Route::get('payments/fake/{payment}', [Storefront\FakePaymentController::class, 'show'])->name('payments.fake.show');
    Route::post('payments/fake/{payment}', [Storefront\FakePaymentController::class, 'complete'])->name('payments.fake.complete');
});

// Legal pages (linked from the Play Store listing and the app).
Route::inertia('privacy', 'storefront/legal/privacy')->name('privacy');
Route::inertia('account-deletion', 'storefront/legal/account-deletion')->name('account-deletion');

Route::get('rfq', [Storefront\RfqController::class, 'create'])->name('rfq.create');
Route::post('rfq', [Storefront\RfqController::class, 'store'])->middleware('throttle:10,1')->name('rfq.store');

/*
|--------------------------------------------------------------------------
| Customer account
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', Storefront\AccountController::class)->name('dashboard');

    Route::get('checkout', [Storefront\CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('checkout', [Storefront\CheckoutController::class, 'store'])->middleware(['throttle:10,1', 'idempotent'])->name('checkout.store');

    Route::get('orders', [Storefront\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Storefront\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/pay', [Storefront\OrderController::class, 'pay'])->middleware(['throttle:10,1', 'idempotent'])->name('orders.pay');
    Route::post('orders/{order}/cancel', [Storefront\OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('quotations', [Storefront\QuotationController::class, 'index'])->name('quotations.index');
    Route::get('quotations/{quotation}', [Storefront\QuotationController::class, 'show'])->name('quotations.show');
    Route::post('quotations/{quotation}/accept', [Storefront\QuotationController::class, 'accept'])->middleware('idempotent')->name('quotations.accept');
    Route::post('quotations/{quotation}/decline', [Storefront\QuotationController::class, 'decline'])->name('quotations.decline');

    Route::get('support', [Storefront\SupportController::class, 'index'])->name('support.index');
    Route::post('support', [Storefront\SupportController::class, 'store'])->middleware('throttle:10,1')->name('support.store');
    Route::get('support/{case}', [Storefront\SupportController::class, 'show'])->name('support.show');
    Route::post('support/{case}/reply', [Storefront\SupportController::class, 'reply'])->middleware('throttle:30,1')->name('support.reply');

    Route::post('products/{product}/reviews', [Storefront\ReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

/*
|--------------------------------------------------------------------------
| Admin dashboard — staff only; each action is permission-checked.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('products', [Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('products/create', [Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('products', [Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('products/{product}/edit', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::put('products/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::post('products/{product}/publish', [Admin\ProductController::class, 'publish'])->name('products.publish');
    Route::post('products/{product}/unpublish', [Admin\ProductController::class, 'unpublish'])->name('products.unpublish');
    Route::post('products/{product}/submit-review', [Admin\ProductController::class, 'submitForReview'])->name('products.submit-review');
    Route::post('products/{product}/stock', [Admin\ProductController::class, 'adjustStock'])->name('products.stock');

    Route::post('products/{product}/images', [Admin\ProductMediaController::class, 'store'])->name('products.images.store');
    Route::post('products/{product}/images/reorder', [Admin\ProductMediaController::class, 'reorder'])->name('products.images.reorder');
    Route::post('products/{product}/images/{image}/primary', [Admin\ProductMediaController::class, 'makePrimary'])->name('products.images.primary');
    Route::delete('products/{product}/images/{image}', [Admin\ProductMediaController::class, 'destroy'])->name('products.images.destroy');

    Route::post('products/{product}/documents', [Admin\RegulatoryDocumentController::class, 'store'])->name('products.documents.store');
    Route::get('documents/{document}', [Admin\RegulatoryDocumentController::class, 'show'])->name('documents.show');
    Route::delete('documents/{document}', [Admin\RegulatoryDocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->middleware('idempotent')->name('orders.refund');
    Route::patch('fulfillments/{fulfillment}', [Admin\OrderController::class, 'updateFulfillment'])->name('fulfillments.update');
    Route::post('payments/{payment}/verify', [Admin\OrderController::class, 'reverify'])->name('payments.verify');
    Route::get('payments', Admin\PaymentController::class)->name('payments.index');

    Route::get('compliance', [Admin\ComplianceController::class, 'index'])->name('compliance.index');
    Route::post('compliance/{product}/decision', [Admin\ComplianceController::class, 'decide'])->name('compliance.decide');

    Route::get('categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('banners', [Admin\BannerController::class, 'index'])->name('banners.index');
    Route::post('banners', [Admin\BannerController::class, 'store'])->name('banners.store');
    Route::put('banners/{banner}', [Admin\BannerController::class, 'update'])->name('banners.update');
    Route::delete('banners/{banner}', [Admin\BannerController::class, 'destroy'])->name('banners.destroy');
    Route::get('brands', [Admin\BrandController::class, 'index'])->name('brands.index');
    Route::post('brands', [Admin\BrandController::class, 'store'])->name('brands.store');
    Route::put('brands/{brand}', [Admin\BrandController::class, 'update'])->name('brands.update');
    Route::delete('brands/{brand}', [Admin\BrandController::class, 'destroy'])->name('brands.destroy');

    Route::get('suppliers', [Admin\SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('suppliers', [Admin\SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('suppliers/{supplier}', [Admin\SupplierController::class, 'show'])->name('suppliers.show');
    Route::put('suppliers/{supplier}', [Admin\SupplierController::class, 'update'])->name('suppliers.update');
    Route::post('suppliers/{supplier}/products', [Admin\SupplierController::class, 'upsertProduct'])->name('suppliers.products.upsert');
    Route::delete('suppliers/{supplier}/products/{supplierProduct}', [Admin\SupplierController::class, 'destroyProduct'])->name('suppliers.products.destroy');

    Route::get('procurement', [Admin\ProcurementController::class, 'index'])->name('procurement.index');
    Route::post('procurement', [Admin\ProcurementController::class, 'store'])->name('procurement.store');
    Route::post('procurement/{record}/transition', [Admin\ProcurementController::class, 'transition'])->name('procurement.transition');

    Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
    Route::post('customers/{customer}/toggle', [Admin\CustomerController::class, 'toggle'])->name('customers.toggle');

    Route::get('staff', [Admin\StaffController::class, 'index'])->name('staff.index');
    Route::post('staff', [Admin\StaffController::class, 'store'])->name('staff.store');
    Route::put('staff/{staff}', [Admin\StaffController::class, 'update'])->name('staff.update');

    Route::post('rfqs/{rfq}/quotations', [Admin\QuotationController::class, 'create'])->name('quotations.create');
    Route::get('quotations/{quotation}', [Admin\QuotationController::class, 'edit'])->name('quotations.edit');
    Route::put('quotations/{quotation}', [Admin\QuotationController::class, 'update'])->name('quotations.update');
    Route::post('quotations/{quotation}/send', [Admin\QuotationController::class, 'send'])->name('quotations.send');

    Route::get('promotions', [Admin\PromotionController::class, 'index'])->name('promotions.index');
    Route::post('promotions', [Admin\PromotionController::class, 'store'])->name('promotions.store');
    Route::put('promotions/{promotion}', [Admin\PromotionController::class, 'update'])->name('promotions.update');

    Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::post('reviews/{review}/moderate', [Admin\ReviewController::class, 'moderate'])->name('reviews.moderate');

    Route::get('support', [Admin\SupportController::class, 'index'])->name('support.index');
    Route::get('support/{case}', [Admin\SupportController::class, 'show'])->name('support.show');
    Route::post('support/{case}/reply', [Admin\SupportController::class, 'reply'])->name('support.reply');
    Route::patch('support/{case}', [Admin\SupportController::class, 'update'])->name('support.update');

    Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export/{report}', [Admin\ReportController::class, 'export'])->name('reports.export');

    Route::get('rfqs', [Admin\RfqController::class, 'index'])->name('rfqs.index');
    Route::patch('rfqs/{rfq}', [Admin\RfqController::class, 'update'])->name('rfqs.update');

    Route::get('audit-logs', Admin\AuditLogController::class)->name('audit-logs');
});

/*
| API documentation (OpenAPI 3 / Swagger UI). Public outside production;
| staff-only in production unless NEMART_PUBLIC_API_DOCS=true.
*/
Route::middleware(config('nemart.public_api_docs') ? [] : ['auth', 'staff'])->group(function () {
    Route::get('api/docs', fn () => view('api-docs'))->name('api.docs');
    Route::get('api/docs/openapi.yaml', fn () => response()->file(base_path('docs/openapi.yaml'), ['Content-Type' => 'application/yaml']))->name('api.docs.spec');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
