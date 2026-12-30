<?php

namespace App\Services;

use App\Enums\SettingKey;
use App\Models\PriceCalculation;
use App\Support\MoneyHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The quote of a saved calculation as a PDF for the customer, in Dutch like the mails.
 */
class QuotePdfService
{
    /**
     * dompdf makes a line its line-height times the height of the font, which for Poppins is 1.4 em, times this ratio.
     * At the inverse a line is as high as in a browser.
     */
    private const FONT_HEIGHT_RATIO = 1 / 1.4;

    /**
     * With font subsetting, which laravel-dompdf leaves off, the PDF holds only the glyphs it uses. dompdf keeps what it
     * learns of the fonts in the same folder as for the travel documents.
     */
    public function make(PriceCalculation $calculation): DomPdf
    {
        $fontCache = storage_path('framework/cache/dompdf-fonts');
        File::ensureDirectoryExists($fontCache);

        return Pdf::setOption([
            'fontDir' => $fontCache,
            'fontCache' => $fontCache,
            'isFontSubsettingEnabled' => true,
            'fontHeightRatio' => self::FONT_HEIGHT_RATIO,
        ])
            ->loadView('pdf.quote', $this->viewData($calculation))
            ->setPaper('a4');
    }

    public function filename(PriceCalculation $calculation): string
    {
        return 'offerte-'.Str::slug($calculation->trip_name).'.pdf';
    }

    /**
     * Only what the customer may see: the costs and margins of the calculation never reach the view.
     *
     * @return array<string, mixed>
     */
    public function viewData(PriceCalculation $calculation): array
    {
        $guaranteeFund = $calculation->fees_and_funds[SettingKey::GuaranteeFund->value];

        return [
            'date' => now('Europe/Amsterdam')->locale('nl')->isoFormat('D MMMM YYYY'),
            'customerName' => $calculation->tripRequest->name ?? $calculation->customer_name,
            'tripName' => $calculation->trip_name,
            'departureDate' => $this->date($calculation->departure_date),
            'returnDate' => $this->date($calculation->return_date),
            // The day of departure and the day of return both count, as in the terms
            'days' => (int) $calculation->departure_date->diffInDays($calculation->return_date) + 1,
            'adults' => $calculation->adults,
            'children' => $calculation->children,
            'inclusions' => array_filter(array_map(trim(...), explode("\n", $calculation->inclusions))),
            // The contribution to the guarantee fund is in the price, also in one the admin set; the quote names it apart
            'tripPrice' => $this->euros($calculation->display_price - $guaranteeFund),
            'guaranteeFund' => $guaranteeFund ? $this->euros($guaranteeFund) : null,
            'price' => $this->euros($calculation->display_price),
            'pricePerPerson' => $this->euros($calculation->price_per_person),
            'validUntil' => $this->date($calculation->valid_until),
        ];
    }

    private function date(CarbonInterface $date): string
    {
        return $date->locale('nl')->isoFormat('dddd D MMMM YYYY');
    }

    private function euros(int $cents): string
    {
        return '€ '.number_format($cents / MoneyHelper::CENTS_PER_UNIT, 2, ',', '.');
    }
}
