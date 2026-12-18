<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Services\CountryService;
use Illuminate\Database\Seeder;

class DestinationSeeder extends Seeder
{
    /**
     * The practical facts of Italy, as on the page of the Verona trip
     *
     * @var list<array{label: string, value: string}>
     */
    public const ITALY_PRACTICAL_FACTS = [
        [
            'label' => 'Taal en tijd',
            'value' => 'Italiaans; in Verona red je je goed met Engels, al wordt een buongiorno gewaardeerd. Het is er even laat als in Nederland.',
        ],
        [
            'label' => 'Betalen',
            'value' => 'Met de euro, en pinnen of contactloos betalen kan bijna overal. In restaurants staat vaak coperto op de rekening: brood en couvert.',
        ],
        [
            'label' => 'Stopcontact',
            'value' => '230 volt, type C, F en L. Platte stekkers van laders passen overal; voor een dikke randaardestekker heb je soms een verloopstekker nodig.',
        ],
    ];

    /**
     * Seed European destinations for sustainable train travel
     */
    public function run(): void
    {
        foreach (CountryService::europeanCountries() as $destination) {
            Destination::factory()->withTravelInfo()->create([
                'country_code' => $destination['code'],
                'region' => in_array($destination['name'], ['Engeland, Schotland, Wales']) ? $destination['name'] : null,
                'name' => $destination['name'],
                'practical_facts' => $destination['code'] === 'IT' ? self::ITALY_PRACTICAL_FACTS : null,
            ]);
        }
    }
}
