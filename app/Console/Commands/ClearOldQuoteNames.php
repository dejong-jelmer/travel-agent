<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearOldQuoteNames extends Command
{
    protected $signature = 'quotes:clear-names';

    protected $description = 'Clear the customer names of quotes that have exceeded the retention period';

    /**
     * The retention period is that of a trip request, which holds the name of the customer for the other quotes.
     */
    public function handle(): int
    {
        // Not through the model: this is no change of the calculation, which would move to the top of the list
        $cleared = DB::table('price_calculations')
            ->whereNotNull('customer_name')
            ->where('updated_at', '<', now()->subYears(config('privacy.trip_request.retention_years')))
            ->update(['customer_name' => null]);

        $this->info("Cleared {$cleared} customer name(s) of old quotes.");

        return self::SUCCESS;
    }
}
