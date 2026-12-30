<?php

declare(strict_types=1);

namespace App\Filament\Resources\SiteSettings\Schemas;

use App\Casts\TrimmedText;
use App\Enums\Layout;
use App\Enums\Palette;
use App\Enums\Typeset;
use App\Filament\CamisPanel\Hints\MaterialsCapHint;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SiteSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->trim()->required()->rule('max:60')->dehydrateStateUsing(fn (mixed $state): mixed => TrimmedText::of($state))->label('Site name'),
            TextInput::make('tagline')->trim()->rule('max:160')->dehydrateStateUsing(fn (mixed $state): mixed => TrimmedText::of($state)),
            TextInput::make('contact_email')->email()->rule('max:191')->label('Contact email')->helperText('Public: shown on the About, Privacy and Terms pages. Blank shows none.'),
            Toggle::make('registration_open')->required()->label('Registration open'),
            Textarea::make('registration_message')->trim()->rule('max:300')->dehydrateStateUsing(fn (mixed $state): mixed => TrimmedText::of($state))->label('Closed message')->helperText('Shown on the sign-up page while registration is closed.'),
            Toggle::make('banner_enabled')->required()->label('Show banner'),
            Textarea::make('banner_text')->trim()->rule('max:300')->dehydrateStateUsing(fn (mixed $state): mixed => TrimmedText::of($state))->requiredIfAccepted('banner_enabled')->label('Banner text')->helperText('Shown across the top of every page while the banner is on.'),
            TextInput::make('max_materials_per_teacher')->numeric()->integer()->minValue(1)->maxValue(10000)->label('Files per teacher')->helperText(fn (): ?string => app(MaterialsCapHint::class)->text()),
            Select::make('layout')->options(fn (): array => PanelEnum::options(Layout::class))->required(),
            Select::make('palette')->options(fn (): array => PanelEnum::options(Palette::class))->required(),
            Select::make('typeset')->options(fn (): array => PanelEnum::options(Typeset::class))->required(),
        ]);
    }
}
