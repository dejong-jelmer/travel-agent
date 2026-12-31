<?php

use App\Http\Controllers\Admin\BlogPostController as AdminBlogPostController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartureController;
use App\Http\Controllers\Admin\DestinationController;
use App\Http\Controllers\Admin\ItineraryController;
use App\Http\Controllers\Admin\Newsletter\CampaignController;
use App\Http\Controllers\Admin\Newsletter\SubscriberController;
use App\Http\Controllers\Admin\PriceCalculationController;
use App\Http\Controllers\Admin\QuoteController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SleepingOptionController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TripController as AdminTripController;
use App\Http\Controllers\Admin\TripRequestController as AdminTripRequestController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BlogPostController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Newsletter\SubscriptionController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TripPriceController;
use App\Http\Controllers\TripRequestController;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Homepage routes
Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/over-mij', [HomeController::class, 'about'])->name('about');
Route::get('/privacy', [HomeController::class, 'privacy'])->name('privacy');
Route::get('/algemene-voorwaarden', [HomeController::class, 'terms'])->name('terms');
Route::get('/garantie', [HomeController::class, 'guarantee'])->name('guarantee');
Route::get('/over-vvkr', [HomeController::class, 'vvkr'])->name('vvkr');
Route::get('/reizen-met-aandacht', [HomeController::class, 'sustainability'])->name('sustainability');
// The page's former URL, which links and search results may still point to
Route::permanentRedirect('/duurzaamheid', '/reizen-met-aandacht');
Route::get('/algemene-voorwaarden/download', [HomeController::class, 'downloadTerms'])
    ->middleware('throttle:10,1')
    ->name('terms.download');

// Sitemap, served from a route so it can never go stale on disk or be lost on deploy
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Trips
Route::get('/reizen', [TripController::class, 'index'])->name('trips.index');
Route::get('reizen/{trip:slug}', [TripController::class, 'show'])
    ->name('trips.show')
    // The URL of a renamed trip, which links and search results may still point to
    ->missing(fn (Request $request) => to_route('trips.show', Trip::formerlyKnownAs($request->route('trip'))->firstOrFail(), 301));

// Trip request
Route::post('/reis/{trip:slug}/aanvraag', [TripRequestController::class, 'store'])
    ->middleware('throttle:frontend-form-actions')
    ->name('trip-requests.store');

// Blog
Route::get('/mijn-verhalen', [BlogPostController::class, 'index'])->name('blog.index');
Route::get('/mijn-verhalen/{post:slug}', [BlogPostController::class, 'show'])->name('blog.show');

// Switch locale
Route::post('/locale/switch', [LocaleController::class, 'switch'])
    ->middleware('throttle:10,1')
    ->name('locale.switch');

// contact form
Route::post('/contact', [HomeController::class, 'submitContact'])
    ->middleware('throttle:frontend-form-actions')
    ->name('submit.contact');

// Newsletter subscription routes
Route::post('/nieuwsbrief/aanmelden', [SubscriptionController::class, 'subscribe'])
    ->middleware('throttle:frontend-form-actions')
    ->name('newsletter.subscription.subscribe');
Route::get('/nieuwsbrief/bevestigen/{token}', [SubscriptionController::class, 'confirm'])->name('newsletter.subscription.confirm');
Route::get('/nieuwsbrief/afmelden/{token}', [SubscriptionController::class, 'unsubscribe'])->name('newsletter.subscription.unsubscribe');

// Admin routes
Route::get('admin/login', [AuthController::class, 'showLogin'])->middleware('guest');

Route::get('admin/', fn () => Auth::check() ? to_route('admin.dashboard') : to_route('admin.login'));
Route::post('admin/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1'])->name('admin.login');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        // Any signed-in user must be able to sign out, admin or not
        Route::get('/logout', [AuthController::class, 'logout'])->withoutMiddleware('admin')->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'showDashboard'])->name('dashboard');

        // Trip resource routes
        Route::resource('/trips', AdminTripController::class)->except(['update']);
        Route::post('/trips/update/{trip}', [AdminTripController::class, 'update'])->name('trips.update');
        Route::post('/trips/description-sections', [AdminTripController::class, 'descriptionSections'])->name('trips.description-sections');

        // Trip prices
        Route::get('trips/{trip}/prices', TripPriceController::class)->name('trips.prices');

        // Departures of a group trip
        Route::get('/trips/{trip}/departures', [DepartureController::class, 'index'])->name('trips.departures.index');
        Route::post('/trips/{trip}/departures', [DepartureController::class, 'store'])->name('trips.departures.store');
        Route::get('/departures', [DepartureController::class, 'overview'])->name('departures.index');
        Route::get('/departures/{departure}', [DepartureController::class, 'show'])->name('departures.show');
        Route::put('/departures/{departure}', [DepartureController::class, 'update'])->name('departures.update');
        Route::delete('/departures/{departure}', [DepartureController::class, 'destroy'])->name('departures.destroy');
        Route::post('/departures/{departure}/guarantee', [DepartureController::class, 'guarantee'])->name('departures.guarantee');
        Route::post('/departures/{departure}/cancel', [DepartureController::class, 'cancel'])->name('departures.cancel');

        // Trip resource Itinerary routes
        Route::resource('trips.itineraries', ItineraryController::class)->except(['show', 'edit', 'update', 'destroy']);
        Route::patch('/trips/{trip}/itineraries/order', [ItineraryController::class, 'updateOrder'])->name('trips.itineraries.order');

        // Itinerary resource routes
        Route::resource('itineraries', ItineraryController::class)->only(['edit', 'destroy']);
        Route::post('/itineraries/{itinerary}', [ItineraryController::class, 'update'])->name('itineraries.update');

        // Destination resource routes
        Route::resource('destinations', DestinationController::class)->except(['show']);

        // The ways to sleep in a night train, shared by the trips
        Route::resource('sleeping-options', SleepingOptionController::class)->except(['show']);

        // Settings routes (singleton resource)
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

        // Booking resource routes
        Route::resource('bookings', AdminBookingController::class);

        // The price step of the booking wizard as a tool of its own, and the calculations saved from it
        Route::get('price-calculator', [PriceCalculationController::class, 'create'])->name('price-calculator');
        Route::resource('price-calculations', PriceCalculationController::class)->except(['create', 'show']);

        // The quote of a saved calculation
        Route::get('price-calculations/{price_calculation}/quote', [QuoteController::class, 'edit'])->name('price-calculations.quote.edit');
        Route::put('price-calculations/{price_calculation}/quote', [QuoteController::class, 'update'])->name('price-calculations.quote.update');
        Route::get('price-calculations/{price_calculation}/quote/pdf', [QuoteController::class, 'pdf'])->name('price-calculations.quote.pdf');

        // Trip request routes
        Route::resource('trip-requests', AdminTripRequestController::class)->only(['index', 'edit', 'update', 'destroy']);

        // Newsletter routes
        Route::prefix('newsletter')
            ->name('newsletter.')
            ->group(function () {
                // Newsletter subscriber resource routes
                Route::resource('subscribers', SubscriberController::class)->only(['index', 'destroy']);
                Route::get('/subscribers/{subscriber}/resend-confirmation/', [SubscriberController::class, 'resendConfirmation'])->name('subscribers.resend');

                // Newsletter campaign resource routes
                Route::resource('campaigns', CampaignController::class)->except(['update', 'show']);
                Route::post('/campaigns/update/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');

                // Send campaign routes
                Route::post('campaigns/{campaign}/send-test', [CampaignController::class, 'sendTest'])
                    ->name('campaigns.send-test');
                Route::post('campaigns/{campaign}/send', [CampaignController::class, 'send'])
                    ->name('campaigns.send');
            });

        // Blog posts
        Route::resource('posts', AdminBlogPostController::class);

        // Testimonials; the order route goes before the resource, whose update route would catch it
        Route::patch('/testimonials/order', [TestimonialController::class, 'updateOrder'])->name('testimonials.order');
        Route::patch('/testimonials/{testimonial}/publish', [TestimonialController::class, 'togglePublished'])->name('testimonials.publish');
        Route::resource('testimonials', TestimonialController::class)->except(['show']);
    });
