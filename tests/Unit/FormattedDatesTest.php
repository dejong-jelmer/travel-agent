<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\NewsletterCampaign;
use App\Models\Trip;
use App\Models\TripRequest;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FormattedDatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('nl');
    }

    /**
     * Half past two in the Netherlands, as it is stored in UTC: two hours earlier in summer, one in winter.
     *
     * @return array<string, array{class-string<Model>, string, string, string}>
     */
    public static function moments(): array
    {
        return [
            'booking in summer' => [Booking::class, 'created_at', '2026-07-10 12:30:00', 'Vrijdag 10 juli 2026 - 14:30'],
            'booking in winter' => [Booking::class, 'created_at', '2026-01-10 13:30:00', 'Zaterdag 10 januari 2026 - 14:30'],
            'trip request in summer' => [TripRequest::class, 'created_at', '2026-07-10 12:30:00', '10-07-2026 14:30'],
            'trip request in winter' => [TripRequest::class, 'created_at', '2026-01-10 13:30:00', '10-01-2026 14:30'],
            'scheduled campaign in summer' => [NewsletterCampaign::class, 'scheduled_at', '2026-07-10 12:30:00', '10-07-2026 14:30'],
            'scheduled campaign in winter' => [NewsletterCampaign::class, 'scheduled_at', '2026-01-10 13:30:00', '10-01-2026 14:30'],
            'sent campaign in summer' => [NewsletterCampaign::class, 'sent_at', '2026-07-10 12:30:00', '10-07-2026 14:30'],
            'sent campaign in winter' => [NewsletterCampaign::class, 'sent_at', '2026-01-10 13:30:00', '10-01-2026 14:30'],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('moments')]
    public function test_a_moment_shows_in_dutch_time(string $model, string $attribute, string $stored, string $expected): void
    {
        $record = (new $model)->forceFill([$attribute => $stored]);

        $this->assertSame($expected, $record->getAttribute("{$attribute}_formatted"));
    }

    public function test_a_date_without_a_time_stays_on_the_same_day(): void
    {
        $booking = new Booking(['departure_date' => '2026-07-10', 'return_date' => '2026-01-10']);
        $trip = new Trip(['published_at' => '2026-07-10']);

        $this->assertSame('Vrijdag 10 juli 2026', $booking->departure_date_formatted);
        $this->assertSame('Zaterdag 10 januari 2026', $booking->return_date_formatted);
        $this->assertSame('Vrijdag 10 juli 2026', $trip->published_at_formatted);
    }
}
