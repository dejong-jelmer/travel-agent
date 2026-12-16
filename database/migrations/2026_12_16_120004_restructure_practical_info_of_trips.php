<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Give practical_info the texts of the "over deze reis" section: the outward journey takes the text of the outbound and
 * return journey, to be split by hand, the local transport that of the transport, and the travel period and the
 * departure dates become a line of plain text. A trip with any of these texts starts with the default heading.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->eachTrip(function (array $info) {
            $info['outward_journey'] = $info['outbound_return'] ?? null;
            $info['return_journey'] = null;
            $info['local_transport'] = $info['transport'] ?? null;
            unset($info['outbound_return'], $info['transport']);

            foreach (['travel_period', 'departure_dates'] as $key) {
                $info[$key] = $this->plainText($info[$key] ?? null);
            }

            return $info;
        }, fillTitle: true);
    }

    public function down(): void
    {
        $this->eachTrip(function (array $info) {
            $journeys = array_filter([$info['outward_journey'] ?? null, $info['return_journey'] ?? null], 'filled');
            $info['outbound_return'] = $journeys ? implode('', $journeys) : null;
            $info['transport'] = $info['local_transport'] ?? null;
            unset($info['outward_journey'], $info['return_journey'], $info['local_transport']);

            foreach (['travel_period', 'departure_dates'] as $key) {
                $info[$key] = filled($info[$key] ?? null) ? '<p>'.e($info[$key]).'</p>' : null;
            }

            return $info;
        }, fillTitle: false);
    }

    /**
     * Rewrite the practical info of every trip, soft deleted ones included.
     *
     * @param  \Closure(array<string, mixed>): array<string, mixed>  $rewrite
     */
    private function eachTrip(\Closure $rewrite, bool $fillTitle): void
    {
        DB::table('trips')->orderBy('id')->select(['id', 'practical_info'])->each(function (object $trip) use ($rewrite, $fillTitle) {
            $info = $rewrite(json_decode($trip->practical_info ?? '[]', true) ?: []);

            $update = ['practical_info' => json_encode($info)];
            if ($fillTitle && array_filter($info, 'filled')) {
                $update['about_title'] = config('trip-about.title');
            }

            DB::table('trips')->where('id', $trip->id)->update($update);
        });
    }

    /**
     * The text of a piece of HTML on one line: blocks and line breaks become spaces.
     */
    private function plainText(?string $html): ?string
    {
        $text = preg_replace('~<br\s*/?>|</(p|li|h[1-6]|div)>~i', ' ', (string) $html);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)));

        return $text === '' ? null : $text;
    }
};
