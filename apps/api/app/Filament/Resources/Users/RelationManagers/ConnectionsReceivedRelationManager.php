<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\ConnectionStatus;
use App\Filament\CamisPanel\Actions\RemoveConnection;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\Connection;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class ConnectionsReceivedRelationManager extends RelationManager
{
    protected static string $relationship = 'connectionsReceived';

    protected static ?string $title = 'Connections received';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('requester.name'),
            TextColumn::make('status')->formatStateUsing(fn ($state): string => PanelEnum::label(ConnectionStatus::class, $state))->badge(),
            TextColumn::make('created_at')->label('Since')->since(),
        ])
            ->recordActions([
                Action::make('remove')
                    ->label('Remove')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Neither of them is told; either may ask again.')
                    ->authorize(fn (Connection $record): bool => Gate::allows('removeAction', $record))
                    ->action(fn (Connection $record, array $data) => PanelActions::run(RemoveConnection::class, $record, $data, 'removeAction')),
            ]);
    }
}
