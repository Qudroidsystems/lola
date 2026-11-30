<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\BillingAddressController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ShopCustomerController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VariantController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WishlistController;

/*
|--------------------------------------------------------------------------
| Storefront (public)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/shop/show/{id}', [ShopController::class, 'show'])->name('shop.show');
Route::get('/products/search', [ProductController::class, 'search'])->name('products.search');

// Cart — works for guests (session) and signed-in customers (database).
Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::get('/summary', [CartController::class, 'summary'])->name('summary');
    Route::post('/', [CartController::class, 'store'])->name('store');
    Route::post('/clear', [CartController::class, 'clear'])->name('clear');
    Route::match(['put', 'patch'], '/{product}', [CartController::class, 'update'])->name('update')->whereNumber('product');
    Route::delete('/{product}', [CartController::class, 'destroy'])->name('destroy')->whereNumber('product');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
| /login, /register        → customers (shop)
| /admin/login             → staff (admin area)
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

    Route::get('/admin/login', [AdminLoginController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.submit');
    Route::get('/admin/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('admin.password.request');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Old URLs kept so existing bookmarks/links still work.
Route::redirect('/userlogin', '/login')->name('userlogin');
Route::redirect('/adminlogin', '/admin/login')->name('adminlogin');
Route::redirect('/admin', '/dashboard');

/*
|--------------------------------------------------------------------------
| Payment gateway callbacks & webhooks (webhooks skip CSRF — see VerifyCsrfToken)
|--------------------------------------------------------------------------
*/
Route::get('/payment/paystack/callback', [CheckoutController::class, 'paystackCallback'])->name('payment.paystack.callback');
Route::get('/payment/stripe/success', [CheckoutController::class, 'stripeSuccess'])->name('payment.stripe.success');
Route::get('/payment/stripe/cancel', [CheckoutController::class, 'stripeCancel'])->name('payment.stripe.cancel');
Route::post('/webhooks/paystack', [PaymentWebhookController::class, 'paystack'])->name('webhooks.paystack');
Route::post('/webhooks/stripe', [PaymentWebhookController::class, 'stripe'])->name('webhooks.stripe');

/*
|--------------------------------------------------------------------------
| Customer area (signed-in shoppers)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::get('/account/orders/{order}', [AccountController::class, 'showOrder'])->name('account.orders.show');
    Route::post('/account/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->name('account.orders.cancel');

    // Legacy names used by older templates.
    Route::get('/userdashboard', fn () => redirect()->route('account'))->name('user.dashboard');
    Route::post('/userdashboard/update', [AccountController::class, 'updateProfile'])->name('user.update');

    // Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process')->middleware('throttle:20,1');
    Route::get('/checkout/pay/{order}', [CheckoutController::class, 'pay'])->name('checkout.pay');
    Route::get('/order/{order}/success', [CheckoutController::class, 'success'])->name('order.success');

    // Wishlist
    Route::prefix('wishlist')->name('wishlist.')->group(function () {
        Route::get('/', [WishlistController::class, 'index'])->name('index');
        Route::post('/', [WishlistController::class, 'store'])->name('store');
        Route::delete('/{wishlistItem}', [WishlistController::class, 'destroy'])->name('destroy');
        Route::post('/clear-all', [WishlistController::class, 'clearAll'])->name('destroy.all');
    });

    // Compare
    Route::post('/compare/{product}', [CompareController::class, 'add'])->name('compare.add');
    Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
    Route::delete('/compare/{product}', [CompareController::class, 'remove'])->name('compare.remove');

    // Reviews
    Route::prefix('reviews')->name('reviews.')->group(function () {
        Route::post('/{productId}', [ReviewController::class, 'store'])->name('store');
        Route::put('/{review}', [ReviewController::class, 'update'])->name('update');
        Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('destroy');
    });

    // Billing address
    Route::get('/billingaddress/edit', [BillingAddressController::class, 'edit'])->name('user.address.edit');
    Route::post('/billingaddress/update', [BillingAddressController::class, 'update'])->name('user.address.update');
    Route::post('/billing/update', [BillingAddressController::class, 'update'])->name('billing.update');
});

/*
|--------------------------------------------------------------------------
| Admin area (staff only — guests are sent to /admin/login)
|--------------------------------------------------------------------------
*/
Route::middleware('staff')->group(function () {
    // Every staff member: dashboard + own profile
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart', [DashboardController::class, 'chart'])->name('dashboard.chart');
    Route::get('/overview/{id}', [OverviewController::class, 'show'])->name('user.overview');
    Route::get('/settings/{id}', [OverviewController::class, 'show'])->name('user.settings')->whereNumber('id');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update');

    // Orders (export must be declared before {order})
    Route::middleware('permission:order-list|order-edit')->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export')->middleware('permission:order-export');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    });
    Route::middleware('permission:order-edit')->group(function () {
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('orders/{order}/payment', [OrderController::class, 'updatePayment'])->name('orders.payment');
        Route::post('orders/{order}/verify-payment', [OrderController::class, 'verifyPayment'])->name('orders.verify-payment');
    });

    // Transactions & sales reporting
    Route::middleware('permission:transaction-list')->group(function () {
        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    });
    Route::middleware('permission:sales-report')->group(function () {
        Route::get('sales', [SalesReportController::class, 'index'])->name('sales.index');
        Route::get('sales/export', [SalesReportController::class, 'export'])->name('sales.export');
    });

    // Point of sale
    Route::middleware('permission:pos-use')->group(function () {
        Route::get('pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('pos', [PosController::class, 'store'])->name('pos.store');
    });

    // Shop customers (registered shoppers)
    Route::middleware('permission:customer-list|customer-edit')->group(function () {
        Route::get('shop-customers', [ShopCustomerController::class, 'index'])->name('shop-customers.index');
        Route::get('shop-customers/{user}', [ShopCustomerController::class, 'show'])->name('shop-customers.show');
    });
    Route::patch('shop-customers/{user}/toggle', [ShopCustomerController::class, 'toggle'])->name('shop-customers.toggle')->middleware('permission:customer-edit');

    // Store settings & payment keys
    Route::middleware('permission:settings-manage')->group(function () {
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });

    // Staff users, roles & permissions (controllers check user-* / role-* / permission-*)
    Route::resource('roles', RoleController::class);
    Route::resource('users', UserController::class);
    Route::resource('permissions', PermissionController::class);
    Route::get('/adduser/{id}', [RoleController::class, 'adduser'])->name('roles.adduser');
    Route::post('/updateuserrole', [RoleController::class, 'updateuserrole'])->name('roles.updateuserrole');
    Route::delete('/userid/{userid}/roleid/{roleid}', [RoleController::class, 'removeuserrole'])->name('roles.removeuserrole');

    // Products
    Route::get('product', [ProductController::class, 'index'])->name('product.index')->middleware('permission:product-list|product-create|product-edit|product-delete');
    Route::get('product/create', [ProductController::class, 'create'])->name('product.create')->middleware('permission:product-create');
    Route::post('product', [ProductController::class, 'store'])->name('product.store')->middleware('permission:product-create');
    Route::get('product/{product}', [ProductController::class, 'show'])->name('product.show')->middleware('permission:product-list|product-edit');
    Route::get('product/{product}/edit', [ProductController::class, 'edit'])->name('product.edit')->middleware('permission:product-list|product-edit');
    Route::match(['put', 'patch'], 'product/{product}', [ProductController::class, 'update'])->name('product.update')->middleware('permission:product-edit');
    Route::delete('product/{product}', [ProductController::class, 'destroy'])->name('product.destroy')->middleware('permission:product-delete');
    Route::patch('product/{id}/restore', [ProductController::class, 'restore'])->name('product.restore')->middleware('permission:product-delete');
    Route::middleware('permission:product-list|stock-adjust')->get('stocks', [StockController::class, 'index'])->name('stocks.index');
    Route::middleware('permission:stock-adjust')->post('stocks', [StockController::class, 'store'])->name('stocks.store');

    // Catalogue set-up
    Route::middleware('permission:catalogue-manage')->group(function () {
        Route::resource('category', CategoryController::class);
        Route::resource('brand', BrandController::class);
        Route::resource('tag', TagController::class);
        Route::resource('unit', UnitController::class);
        Route::resource('variant', VariantController::class);
        Route::resource('store', WarehouseController::class);
        Route::delete('/deletecategory/{id}', [CategoryController::class, 'destroy']);
        Route::delete('/deletebrand/{id}', [BrandController::class, 'destroy']);
        Route::delete('/deletetag/{id}', [TagController::class, 'destroy']);
        Route::delete('/deleteunit/{id}', [UnitController::class, 'destroy']);
        Route::delete('/deletevariant/{id}', [VariantController::class, 'destroy']);
        Route::delete('/deletestore/{id}', [WarehouseController::class, 'destroy']);
    });

    // Older module URLs now point at the modules that replaced them.
    Route::redirect('customer', '/shop-customers')->name('customer.index');
    Route::redirect('customers', '/shop-customers')->name('customers.index');
    Route::redirect('invoice', '/orders')->name('invoice.index');
    Route::redirect('report', '/sales')->name('report.index');
    Route::redirect('return', '/orders?status=refunded')->name('return.index');
    Route::redirect('payments', '/transactions')->name('payments.index');
});
