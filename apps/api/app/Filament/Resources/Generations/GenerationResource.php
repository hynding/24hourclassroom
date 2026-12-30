<?php

declare(strict_types=1);

namespace App\Filament\Resources\Generations;

use BackedEnum;
use App\Filament\Resources\Generations\Pages\ListGenerations;
use App\Filament\Resources\Generations\Pages\ViewGeneration;
use Filament\Infolists\Components\TextEntry;
use App\Filament\Resources\Generations\Schemas\GenerationForm;
use App\Filament\Resources\Generations\Schemas\GenerationsTable;
use App\Models\Generation;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class GenerationResource extends Resource
{
    protected static ?string $model = Generation::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return GenerationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GenerationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGenerations::route('/'),
            'view' => ViewGeneration::route('/{record}'),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('title'),
            TextEntry::make('user.name')->label('Teacher'),
            TextEntry::make('user.email')->label('Teacher\'s email'),
            TextEntry::make('status')->badge(),
            TextEntry::make('subject')->badge(),
            TextEntry::make('instructions'),
            TextEntry::make('test.title')->label('Draft test'),
            TextEntry::make('list_cost_cents')->label('List cost (cents)'),
            TextEntry::make('session_id')->label('Session'),
            TextEntry::make('error'),
            TextEntry::make('agent_note')->label('Agent note'),
            TextEntry::make('tool_failures')->label('Tool failures'),
            TextEntry::make('teardown_attempts')->label('Cleanup attempts'),
            TextEntry::make('started_at')->label('Started')->dateTime(),
            TextEntry::make('finished_at')->label('Finished')->dateTime(),
            TextEntry::make('archived_at')->label('Archived')->dateTime(),
            TextEntry::make('created_at')->label('Created')->dateTime(),
        ]);
    }
}
