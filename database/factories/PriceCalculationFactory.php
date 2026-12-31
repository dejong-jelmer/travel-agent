<?php

namespace Database\Factories;

use App\Enums\Booking\CostCategory;
use App\Enums\SettingKey;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PriceCalculation>
 */
class PriceCalculationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'adults' => 2,
            'children' => 0,
            'cost_items' => [[
                'category' => CostCategory::Train->value,
                'label' => 'Treintickets',
                'amount_per_person' => 40000,
                'quantity' => 2,
                'outside_margin' => false,
                'has_own_quantity' => false,
            ]],
            'margin_basis_points' => Booking::DEFAULT_MARGIN_BASIS_POINTS,
            'margin_amount' => null,
            'fee_per_person' => null,
            'fees_and_funds' => [
                SettingKey::BookingFee->value => 2500,
                SettingKey::GuaranteeFund->value => 1000,
                SettingKey::EmergencyFund->value => 250,
            ],
            'final_price' => null,
            'eu_percentage' => 100,
        ];
    }
}
