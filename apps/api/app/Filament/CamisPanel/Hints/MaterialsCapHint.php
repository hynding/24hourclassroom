<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Hints;

use App\Filament\CamisPanel\Contracts\Hint;

// Ring 2 hint — hand-written. camis seeds this once and never overwrites it.
/** The server default a blank file cap falls back to, as the old settings form said. */
final class MaterialsCapHint implements Hint
{
    public function text(): ?string
    {
        $default = (int) config('materials.max_files_per_teacher');

        return "Files each teacher may upload. Blank uses the server default ({$default}). Lowering it keeps files a teacher already has; it only stops new ones.";
    }
}
