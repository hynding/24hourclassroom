<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;

/** The old API emptied every blank string (see LegacyTrimStrings). */
final class LegacyConvertEmptyStringsToNull extends ConvertEmptyStringsToNull
{
    /** @var array<int, \Closure> */
    protected static $skipCallbacks = [];
}
