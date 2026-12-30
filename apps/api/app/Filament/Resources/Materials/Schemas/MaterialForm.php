<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials\Schemas;

use App\Enums\GradeLevel;
use App\Enums\Subject;
use App\Enums\Visibility;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required(),
            Select::make('subject')->options(fn (): array => PanelEnum::options(Subject::class)),
            Select::make('grade_level')->options(fn (): array => PanelEnum::options(GradeLevel::class)),
            Select::make('visibility')->options(fn (): array => PanelEnum::options(Visibility::class)),
            DateTimePicker::make('published_at'),
            TextInput::make('size_bytes')->numeric(),
        ]);
    }
}
