<?php

namespace App\Services;

use App\Enums\Booking\CostCategory;
use App\Enums\SettingKey;
use App\Models\Booking;
use App\Models\Setting;
use App\Support\MoneyHelper;

/**
 * What a new price starts with, for the booking wizard and the price calculator: the cost categories, the default
 * margins and the current fees and funds.
 */
class BookingPriceDefaults
{
    public function __construct(private FeesAndFundsService $feesAndFunds) {}

    /**
     * As page props, with the amounts in cents. A margin amount or fee that is not set is null.
     *
     * @return array<string, mixed>
     */
    public function asProps(): array
    {
        return [
            'cost_categories' => CostCategory::options(),
            'default_margin_basis_points' => (int) Setting::get(SettingKey::DefaultBookingMarginBasisPoints, Booking::DEFAULT_MARGIN_BASIS_POINTS),
            'default_margin_amount' => $this->settingInCents(SettingKey::DefaultBookingMarginAmount),
            'default_fee_per_person' => $this->settingInCents(SettingKey::DefaultBookingFeePerPerson),
            'fees_and_funds' => $this->feesAndFunds->asCents(),
        ];
    }

    /**
     * A euro amount from the settings in cents, or null when it is not set.
     */
    private function settingInCents(SettingKey $key): ?int
    {
        $euros = Setting::get($key);

        return $euros === null ? null : MoneyHelper::toCents($euros);
    }
}
