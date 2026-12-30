<?php

namespace Tests\Feature;

use App\Enums\SettingKey;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PriceCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_calculator_starts_with_the_margins_and_funds_from_the_settings(): void
    {
        Setting::set(SettingKey::DefaultBookingMarginBasisPoints, '1250');
        Setting::set(SettingKey::DefaultBookingMarginAmount, '250');
        Setting::set(SettingKey::DefaultBookingFeePerPerson, '75.50');
        Setting::set(SettingKey::BookingFee, '25.00');
        Setting::set(SettingKey::EmergencyFund, '2.50');

        $this->get(route('admin.price-calculator'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/PriceCalculator')
            ->has('cost_categories.0.id')
            ->where('default_margin_basis_points', 1250)
            ->where('default_margin_amount', 25000)
            ->where('default_fee_per_person', 7550)
            ->where('fees_and_funds.booking_fee', 2500)
            ->where('fees_and_funds.guarantee_fund', 0)
            ->where('fees_and_funds.emergency_fund', 250)
        );
    }

    public function test_the_calculator_opens_without_settings(): void
    {
        $this->get(route('admin.price-calculator'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('default_margin_basis_points', Booking::DEFAULT_MARGIN_BASIS_POINTS)
            ->where('default_margin_amount', null)
            ->where('default_fee_per_person', null)
        );
    }
}
