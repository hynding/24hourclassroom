<?php

declare(strict_types=1);

namespace App\Filament\Resources\UrlSlugs\Schemas;

use App\Enums\SlugKind;
use App\Enums\SlugStatus;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UrlSlugForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('slug')->required(),
            Select::make('kind')->options(fn (): array => PanelEnum::options(SlugKind::class)),
            Select::make('status')->options(fn (): array => PanelEnum::options(SlugStatus::class)),
            DateTimePicker::make('reviewed_at'),
        ]);
    }
}
