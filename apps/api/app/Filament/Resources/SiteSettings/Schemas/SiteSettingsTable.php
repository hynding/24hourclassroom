<?php

declare(strict_types=1);

namespace App\Filament\Resources\SiteSettings\Schemas;

use App\Enums\Layout;
use App\Enums\Palette;
use App\Enums\Typeset;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteSettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
            TextColumn::make('tagline'),
            TextColumn::make('contact_email'),
            IconColumn::make('registration_open')->boolean(),
            TextColumn::make('registration_message'),
            IconColumn::make('banner_enabled')->boolean(),
            TextColumn::make('banner_text'),
            TextColumn::make('max_materials_per_teacher'),
            TextColumn::make('layout')->formatStateUsing(fn ($state): string => PanelEnum::label(Layout::class, $state)),
            TextColumn::make('palette')->formatStateUsing(fn ($state): string => PanelEnum::label(Palette::class, $state)),
            TextColumn::make('typeset')->formatStateUsing(fn ($state): string => PanelEnum::label(Typeset::class, $state)),
        ]);
    }
}
