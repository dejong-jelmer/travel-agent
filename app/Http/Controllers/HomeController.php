<?php

namespace App\Http\Controllers;

use App\DTO\ContactFormData;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Http\Requests\SubmitContactRequest;
use App\Mail\AdminContactFormNotificationMail;
use App\Models\Testimonial;
use App\Models\Trip;
use App\Services\TermsPdfService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Vite;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class HomeController extends Controller
{
    use HasPageMetadata;

    public function home(): Response
    {
        $seo = $this->shareSeo('seo.home', [
            // The brand leads on the home page, unlike the other pages
            'title' => config('app.name').' | '.__('seo.home.title'),
            'og_title' => __('seo.home.og_title'),
            // The poster of the hero video, which HomeHero shows as a picture: a center crop of the frame on portrait
            // screens, the whole frame elsewhere. The media queries match the picture's, so the browser only preloads
            // the image it is going to show.
            'preload_images' => [
                [
                    'href' => Vite::asset('resources/images/hero-poster-portrait.webp'),
                    'srcset' => null,
                    'sizes' => null,
                    'media' => '(max-aspect-ratio: 3/5)',
                ],
                [
                    'href' => Vite::asset('resources/images/hero-poster.webp'),
                    'srcset' => null,
                    'sizes' => null,
                    'media' => 'not all and (max-aspect-ratio: 3/5)',
                ],
            ],
        ]);

        return Inertia::render('Home', [
            'title' => $seo['title'],
            // The trip cards have no use for the gallery paths, which would fetch every trip's gallery
            'trips' => Trip::with(['destinations', 'heroImage'])->withStartingPrice()->withTravelMode()->published()->featured()
                ->orderBy('published_at', 'desc')->get()->append(['travel_mode', 'type_display', 'format_display'])->makeHidden(['image_paths', 'visibleDepartures']),
            // The published testimonials not tied to a trip, ready for display; they take the place of the quote
            'testimonials' => Testimonial::general()->forDisplay()->get()
                ->map(fn (Testimonial $testimonial) => $testimonial->toDisplay())
                ->all(),
            'seo' => $seo,
        ]);
    }

    public function about(): Response
    {
        $seo = $this->shareSeo('seo.about');

        return Inertia::render('About', [
            'title' => $seo['title'],
            'seo' => $seo,
        ]);
    }

    public function submitContact(SubmitContactRequest $request): HttpResponse
    {
        $validated = $request->validated();
        $address = config('contact.mail');

        $contact = new ContactFormData(
            name: $validated['name'],
            email: $validated['email'],
            text: $validated['text'],
            phone: $validated['phone'] ?? null,
        );

        try {
            Mail::to($address)->queue(
                new AdminContactFormNotificationMail($contact)
            );
        } catch (\Throwable $e) {
            Log::error('Contact form notification mail failed: '.$e->getMessage(), [
                'contact_name' => $contact->name,
                'contact_email' => $contact->email,
                'admin_email' => $address,
            ]);
            Log::error('Stack trace: '.$e->getTraceAsString());
        }

        return response()->json([
            'success' => true,
        ], 200);
    }

    public function privacy(): Response
    {
        $seo = $this->shareSeo('seo.privacy', ['robots' => 'noindex, follow']);

        return Inertia::render('Privacy', [
            'title' => $seo['title'],
            'seo' => $seo,
            'newsletterRetentionMonths' => (int) config('privacy.newsletter.subscription.retention_months', 3),
            'bookingRetentionYears' => (int) config('privacy.booking.retention_years', 7),
            'specialRequestsRetentionDays' => (int) config('privacy.booking.special_requests_retention_days', 7),
            'tripRequestsRetentionYears' => (int) config('privacy.trip_request.retention_years ', 1),
            'privacy' => [
                'version' => config('privacy.version'),
                'updated' => config('privacy.updated'),
            ],
        ]);
    }

    public function terms(): Response
    {
        $seo = $this->shareSeo('seo.terms', ['robots' => 'noindex, follow']);

        return Inertia::render('Terms', [
            'title' => $seo['title'],
            'seo' => $seo,
            'terms' => [
                'version' => config('terms.version'),
                'updated' => config('terms.updated'),
            ],
        ]);
    }

    public function guarantee(): Response
    {
        $seo = $this->shareSeo('seo.guarantee');

        return Inertia::render('Guarantee', [
            'title' => $seo['title'],
            'seo' => $seo,
        ]);
    }

    public function vvkr(): Response
    {
        $seo = $this->shareSeo('seo.vvkr');

        return Inertia::render('VvKR', [
            'title' => $seo['title'],
            'seo' => $seo,
        ]);
    }

    public function sustainability(): Response
    {
        $seo = $this->shareSeo('seo.sustainability');

        return Inertia::render('Sustainability', [
            'title' => $seo['title'],
            'seo' => $seo,
        ]);
    }

    public function downloadTerms(TermsPdfService $termsPdf): BinaryFileResponse
    {
        return response()->download($termsPdf->path(), TermsPdfService::FILENAME);
    }
}
