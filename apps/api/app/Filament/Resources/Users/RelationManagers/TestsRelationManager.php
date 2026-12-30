<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\Visibility;
use App\Filament\CamisPanel\Actions\DeleteTest;
use App\Filament\CamisPanel\Actions\UnpublishTest;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\Test;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class TestsRelationManager extends RelationManager
{
    protected static string $relationship = 'tests';

    protected static ?string $title = 'Tests';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title'),
            TextColumn::make('visibility')->formatStateUsing(fn ($state): string => PanelEnum::label(Visibility::class, $state)),
        ])
            ->recordActions([
                Action::make('unpublish')
                    ->label('Unpublish')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('It goes back to private, and its author is told.')
                    ->authorize(fn (Test $record): bool => Gate::allows('unpublishAction', $record))
                    ->action(fn (Test $record, array $data) => PanelActions::run(UnpublishTest::class, $record, $data, 'unpublishAction')),
                Action::make('remove')
                    ->label('Delete')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The test, its questions and every attempt at it are deleted for good.')
                    ->authorize(fn (Test $record): bool => Gate::allows('removeAction', $record))
                    ->action(fn (Test $record, array $data) => PanelActions::run(DeleteTest::class, $record, $data, 'removeAction')),
            ]);
    }
}
