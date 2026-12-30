<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings;

/**
 * The old API trimmed every string it was sent. camis's app skips its Strapi routes (they keep what
 * Strapi keeps), which the old routes now sit among, so this copy keeps no skip list of its own.
 */
final class LegacyTrimStrings extends TrimStrings
{
    /** @var array<int, \Closure> */
    protected static $skipCallbacks = [];
}
