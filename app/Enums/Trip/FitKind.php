<?php

namespace App\Enums\Trip;

/**
 * Whether a point of the "past deze reis bij je" block is one that fits the traveller or one that fits less well.
 */
enum FitKind: string
{
    case Fits = 'fits';
    case DoesNotFit = 'does_not_fit';
}
