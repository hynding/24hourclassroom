<?php

declare(strict_types=1);

namespace App\Filament\Resources\Comments\Schemas;

use App\Enums\CommentStatus;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CommentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')->required(),
            Select::make('status')->options(fn (): array => PanelEnum::options(CommentStatus::class)),
            TextInput::make('course_id')->numeric(),
            TextInput::make('parent_id')->numeric(),
            DateTimePicker::make('edited_at'),
        ]);
    }
}
