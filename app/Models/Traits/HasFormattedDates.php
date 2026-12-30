<?php

namespace App\Models\Traits;

trait HasFormattedDates
{
    protected function getFormattedDate(string $attribute): ?string
    {
        $config = $this->formattedDates[$attribute] ?? [];
        $format = $config['format'] ?? 'LLLL';
        $locale = $config['locale'] ?? app()->getLocale();

        // Stored in UTC, shown in Dutch time. A date without a time is midnight UTC, which is the same day there.
        return $this->{$attribute}
            ? ucfirst($this->{$attribute}->setTimezone('Europe/Amsterdam')->locale($locale)->isoFormat($format))
            : null;
    }
}
