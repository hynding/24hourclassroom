<?php

declare(strict_types=1);

namespace App\Filament\Resources\Generations\Schemas;

use App\Enums\GenerationStatus;
use App\Enums\Subject;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class GenerationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title'),
            Select::make('status')->options(fn (): array => PanelEnum::options(GenerationStatus::class)),
            Select::make('subject')->options(fn (): array => PanelEnum::options(Subject::class)),
            TextInput::make('list_cost_cents')->numeric()->label('List cost (cents)'),
            Textarea::make('instructions'),
            TextInput::make('session_id'),
            Textarea::make('error'),
            Textarea::make('agent_note'),
            TextInput::make('tool_failures')->numeric(),
            TextInput::make('teardown_attempts')->numeric(),
            DateTimePicker::make('started_at'),
            DateTimePicker::make('finished_at'),
            DateTimePicker::make('archived_at'),
        ]);
    }
}
