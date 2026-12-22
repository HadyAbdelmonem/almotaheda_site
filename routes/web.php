<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderSuccessController;
use App\Http\Controllers\PageController;
use App\Livewire\Account\AccountAddresses;
use App\Livewire\Account\AccountOrders;
use App\Livewire\Account\AccountProfile;
use App\Livewire\Account\AccountWishlist;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\ResetPasswordPage;
use App\Livewire\Auth\RegisterPage;
use App\Livewire\CartPage;
use App\Livewire\CheckoutPage;
use App\Livewire\ListingPage;
use App\Livewire\ProductPage;
use App\Livewire\TrackOrderPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// SEO endpoints (spec §9): dynamic sitemap + robots.
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SitemapController::class, 'robots'])->name('robots');

// UI kit (spec §11.11): local environment only, 404 everywhere else.
Route::get('/_ui', function () {
    abort_unless(app()->environment('local'), 404);

    return view('ui.index');
});

Route::get('/products', ListingPage::class)->defaults('mode', 'all')->name('products.index');
Route::get('/compare', [\App\Http\Controllers\CompareController::class, 'index'])->name('compare');

// Saved items for a visitor who has not signed in yet: the wishlist lives in
// a 30-day cookie until they do (it merges into the account at sign-in).
Route::get('/wishlist', [\App\Http\Controllers\WishlistPageController::class, 'index'])->name('wishlist');
// Old links and bookmarks pointed at the account-scoped path while the
// compare page did not exist. It lands on the real page now, for guests and
// signed-in customers alike (the list is a cookie, not an account record).
Route::redirect('/account/compare', '/compare', 301);

// Dead ends people reach from bookmarks, old emails and the account menu:
// there is no separate password page and no account landing page, so send
// them to the one account screen that exists instead of a 404.
Route::redirect('/account', '/account/profile', 302);
Route::redirect('/account/password', '/account/profile', 302);

// The two policy pages also live under /pages/{slug}. A bare /about or
// /privacy is an old bookmark, so it is a permanent redirect to the real
// page instead of the 404 it used to be.
Route::redirect('/about', '/pages/about', 301);
Route::redirect('/privacy', '/pages/privacy', 301);
Route::redirect('/faq', '/pages/faq', 301);
Route::redirect('/terms', '/pages/terms', 301);
Route::redirect('/shipping-policy', '/pages/shipping-policy', 301);
Route::redirect('/return-policy', '/pages/return-policy', 301);
// The product URL carries the id as well as the slug ("/products/led-9w-1573"):
// a renamed slug never breaks an old link. CanonicalProductUrl answers 301 for
// the old "/products/{slug}" form and for a slug that no longer matches.
Route::get('/products/{productKey}', ProductPage::class)
    ->middleware(\App\Http\Middleware\CanonicalProductUrl::class)
    ->name('products.show');

Route::get('/categories/{slug}', ListingPage::class)->defaults('mode', 'category')->name('categories.show');
Route::get('/brands', [\App\Http\Controllers\BrandIndexController::class, 'index'])->name('brands.index');
Route::get('/brands/{slug}', ListingPage::class)->defaults('mode', 'brand')->name('brands.show');

Route::get('/cart', CartPage::class)->name('cart');

Route::get('/checkout', CheckoutPage::class)->name('checkout');
Route::get('/order/success/{orderNumber}', [OrderSuccessController::class, 'show'])->name('order.success');

// Printable invoice/receipt (spec §7.2): the admin, the customer who owns the
// order, or the guest session that placed it (all checked in the controller).
Route::get('/orders/{order}/invoice', [InvoiceController::class, 'show'])->name('orders.invoice');
Route::get('/orders/{order}/receipt', [InvoiceController::class, 'shared'])->middleware('signed')->name('orders.invoice.shared');

// An empty /search serves the whole catalogue (see ListingPage::mount);
// it used to redirect home, which dead-ended the hero CTA.
Route::get('/search', ListingPage::class)->defaults('mode', 'search')->name('search');

Route::get('/pages/{slug}', [PageController::class, 'show'])->name('pages.show');

Route::get('/info', fn () => view('info', [
    'title' => 'الطلبات والدفع — '.setting('store_short_name', 'الصفا'),
]))->name('info');

Route::get('/branch', fn () => view('branch', [
    'title' => 'الفرع — '.setting('store_short_name', 'الصفا'),
]))->name('branch');

Route::get('/contact', fn () => view('contact', [
    'title' => __('store.contact_us').' — '.setting('store_short_name', 'الصفا'),
]))->name('contact');
Route::get('/photo-credits', fn () => view('pages.photo-credits', [
    'title' => 'مصادر الصور — '.setting('store_short_name', 'الصفا'),
]))->name('photo-credits');
Route::get('/wholesale', fn () => view('wholesale', [
    'title' => __('store.wholesale_title').' — '.setting('store_short_name', 'الصفا'),
]))->name('wholesale');

// Customer auth (Phase 7): one identifier (phone or email). Password reset
// uses Laravel's password broker with the shop's own Arabic email.
Route::middleware('guest')->group(function () {
    Route::get('/login', LoginPage::class)->name('login');
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/forgot-password', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPasswordPage::class)->name('password.reset');
});
// "Sign in with Google" (owner request, 22 Dec 2026). The two routes exist
// only when both credentials are in the environment, so an install without
// them has no such surface at all; the button on the login and register pages
// asks GoogleOAuth::enabled() for the same reason.
if (\App\Support\GoogleOAuth::enabled()) {
    Route::get('/auth/google', [\App\Http\Controllers\GoogleAuthController::class, 'redirect'])
        ->middleware('guest')->name('auth.google');
    Route::get('/auth/google/callback', [\App\Http\Controllers\GoogleAuthController::class, 'callback'])
        ->middleware(['guest', 'throttle:12,1'])->name('auth.google.callback');
}

// Email confirmation for a customer account: the link mailed at registration
// and the resend button on the account page. Signed, so it cannot be forged.
Route::get('/account/verify/{id}/{hash}', [\App\Http\Controllers\EmailVerificationController::class, 'verify'])
    ->middleware('signed')->name('account.verify');
Route::post('/account/verify/resend', [\App\Http\Controllers\EmailVerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:3,10'])->name('account.verify.resend');

Route::post('/logout', function () {
    Auth::logout();
    session()->invalidate();
    session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Guest order tracking: order number + phone, generic mismatch (§4.9).
Route::get('/track-order', TrackOrderPage::class)->name('track-order');

// Payments (Phase 10, spec §4.8). The callback is the only route that
// can change online payment state; it is CSRF-exempt (exact route,
// bootstrap/app.php) and authenticated by HMAC verification. The
// return page is display-only. Card payment stays disabled until a
// merchant account + credentials + verified test callback exist.
Route::post('/payments/paymob/callback', [\App\Http\Controllers\PaymobController::class, 'callback'])->name('payments.paymob.callback');
Route::get('/payments/paymob/pay/{orderNumber}', [\App\Http\Controllers\PaymobController::class, 'pay'])->name('payments.paymob.pay');
Route::get('/payments/paymob/return/{orderNumber}', [\App\Http\Controllers\PaymobController::class, 'returnPage'])->name('payments.paymob.return');

// Bank-transfer receipts: private upload (owner / tracked guest) and
// admin-only viewing through an authorized route (Phase 10). The upload is
// throttled per IP: the order number plus a phone number is the only proof a
// guest has, so unlimited attempts would turn the form into a lookup oracle
// (audit, 21 Dec 2026).
Route::post('/orders/{orderNumber}/receipt', [\App\Http\Controllers\ReceiptController::class, 'upload'])->middleware('throttle:5,1')->name('orders.receipt.upload');
Route::get('/admin/orders/{order}/receipt', [\App\Http\Controllers\ReceiptController::class, 'show'])->middleware('auth')->name('orders.receipt.show');

// Customer account (auth + ownership enforced inside components).
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/orders', AccountOrders::class)->name('orders');
    Route::get('/orders/{orderNumber}', AccountOrders::class)->name('orders.show');
    Route::get('/addresses', AccountAddresses::class)->name('addresses');
    Route::get('/wishlist', AccountWishlist::class)->name('wishlist');
    Route::get('/profile', AccountProfile::class)->name('profile');
});
