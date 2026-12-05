<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\GuideApplicationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\Guide\GuideDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TravelerController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Public browsing.
Route::get('search', [BrowseController::class, 'search'])->name('search');
Route::get('guide/{guide}', [BrowseController::class, 'guide'])->whereNumber('guide')->name('guides.show');
Route::get('match', MatchController::class)->name('match');
Route::get('cities', [BrowseController::class, 'cities'])->name('cities.index');
Route::get('city/{slug}', [BrowseController::class, 'city'])->name('cities.show');
Route::get('event/{venue}', [BrowseController::class, 'event'])->whereNumber('venue')->name('events.show');

// About, Safety, Help, Contact, Terms, Privacy (text lives in content_blocks).
Route::get('{page}', [PageController::class, 'show'])
    ->whereIn('page', ['about', 'safety', 'help', 'contact', 'terms', 'privacy'])
    ->name('pages.show');

// PayPal server-to-server notifications (signature-verified, no session or CSRF).
Route::post('paypal/webhook', [BookingController::class, 'paypalWebhook'])->name('paypal.webhook');

// Guide sign-up: open to visitors (creates the account too) and to logged-in travelers.
Route::get('become-a-guide', [GuideApplicationController::class, 'show'])->name('guide.apply');
Route::post('become-a-guide', [GuideApplicationController::class, 'store'])->middleware('throttle:5,1');

Route::middleware('guest')->group(function () {
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1');

    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::get('auth/google/redirect', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('auth/google/callback', [GoogleController::class, 'callback'])
        ->middleware('throttle:10,1')
        ->name('google.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('email/verify', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // Booking a tour and paying with PayPal.
    Route::get('tours/{tour}/book', [BookingController::class, 'create'])->whereNumber('tour')->name('bookings.create');
    Route::post('tours/{tour}/book', [BookingController::class, 'checkout'])->whereNumber('tour')->middleware('throttle:10,1')->name('bookings.checkout');
    Route::get('bookings/paypal/return', [BookingController::class, 'paypalReturn'])->name('bookings.paypal.return');
    Route::get('bookings/paypal/cancel/{tour}', [BookingController::class, 'paypalCancel'])->whereNumber('tour')->name('bookings.paypal.cancel');

    // A traveler's own bookings.
    Route::controller(TravelerController::class)->name('traveler.bookings.')->group(function () {
        Route::post('bookings/{booking}/cancel', 'cancel')->whereNumber('booking')->name('cancel');
        Route::post('bookings/{booking}/dispute', 'dispute')->whereNumber('booking')->name('dispute');
        Route::post('bookings/{booking}/review', 'review')->whereNumber('booking')->name('review');
    });

    // Guide workspace actions (each one checks the row belongs to the logged-in guide).
    Route::prefix('guide')->name('guide.')->controller(GuideDashboardController::class)->middleware('throttle:60,1,guide-workspace')->group(function () {
        Route::post('bookings/{booking}/accept', 'acceptBooking')->whereNumber('booking')->name('bookings.accept');
        Route::post('bookings/{booking}/decline', 'declineBooking')->whereNumber('booking')->name('bookings.decline');
        Route::post('availability', 'saveAvailability')->name('availability.save');
        Route::post('tours', 'storeTour')->middleware('throttle:20,1,guide-tours')->name('tours.store');
        Route::put('tours/{tour}', 'updateTour')->whereNumber('tour')->middleware('throttle:20,1,guide-tours')->name('tours.update');
        Route::post('tours/{tour}/status', 'setTourStatus')->whereNumber('tour')->name('tours.status');
        Route::post('verify-location', 'verifyLocation')->middleware('throttle:6,1')->name('verify-location');
        Route::post('withdraw', 'withdraw')->middleware('throttle:10,1')->name('withdraw');
        Route::post('reviews/{review}/reply', 'replyToReview')->whereNumber('review')->name('reviews.reply');
        Route::post('profile', 'saveProfile')->name('profile.save');
        Route::post('settings', 'saveSettings')->middleware('throttle:10,1,guide-settings')->name('settings.save'); // password check inside
    });

    // Admin workspace actions (the controller checks the admin role on every call).
    Route::redirect('admin', '/dashboard');
    Route::prefix('admin')->name('admin.')->controller(AdminDashboardController::class)->group(function () {
        Route::post('applications/{application}/decision', 'decideApplication')->whereNumber('application')->name('applications.decide');
        Route::post('travelers/{traveler}/status', 'setTravelerStatus')->whereNumber('traveler')->name('travelers.status');
        Route::post('bookings/{booking}/refund', 'refundBooking')->whereNumber('booking')->name('bookings.refund');
        Route::post('bookings/{booking}/resolve', 'resolveDispute')->whereNumber('booking')->name('bookings.resolve');
        Route::post('cities', 'storeCity')->name('cities.store');
        Route::post('cities/{city}/featured', 'setCityFeatured')->whereNumber('city')->name('cities.featured');
        Route::post('venues', 'storeVenue')->name('venues.store');
        Route::post('venues/{venue}/featured', 'setVenueFeatured')->whereNumber('venue')->name('venues.featured');
        Route::post('commission', 'updateCommission')->name('commission.update');
        Route::post('payouts/{payout}/status', 'setPayoutStatus')->whereNumber('payout')->name('payouts.status');
        Route::post('payouts/release', 'releasePayouts')->name('payouts.release');
        Route::post('reviews/{review}/moderate', 'moderateReview')->whereNumber('review')->name('reviews.moderate');
        Route::post('reports/{report}/status', 'setReportStatus')->whereNumber('report')->name('reports.status');
        Route::post('tickets/{ticket}/reply', 'replyToTicket')->whereNumber('ticket')->name('tickets.reply');
        Route::post('tickets/{ticket}/status', 'setTicketStatus')->whereNumber('ticket')->name('tickets.status');
        Route::post('content', 'saveContent')->name('content.save');
        Route::post('roles/{member}', 'updateRole')->whereNumber('member')->name('roles.update');
        Route::post('settings', 'saveSettings')->name('settings.save');

        Route::post('cities/{city}', [CatalogController::class, 'updateCity'])->whereNumber('city')->name('cities.update');
        Route::post('cities/{city}/delete', [CatalogController::class, 'destroyCity'])->whereNumber('city')->name('cities.destroy');
        Route::post('venues/{venue}', [CatalogController::class, 'updateVenue'])->whereNumber('venue')->name('venues.update');
        Route::post('venues/{venue}/delete', [CatalogController::class, 'destroyVenue'])->whereNumber('venue')->name('venues.destroy');
    });
});