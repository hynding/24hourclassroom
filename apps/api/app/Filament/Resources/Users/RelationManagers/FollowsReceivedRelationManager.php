<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\CamisPanel\Actions\RemoveFollow;
use App\Filament\CamisPanel\PanelActions;
use App\Models\Follow;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class FollowsReceivedRelationManager extends RelationManager
{
    protected static string $relationship = 'followsReceived';

    protected static ?string $title = 'Followers';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('follower.name'),
            TextColumn::make('created_at')->label('Since')->since(),
        ])
            ->recordActions([
                Action::make('remove')
                    ->label('Remove')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Neither of them is told.')
                    ->authorize(fn (Follow $record): bool => Gate::allows('removeAction', $record))
                    ->action(fn (Follow $record, array $data) => PanelActions::run(RemoveFollow::class, $record, $data, 'removeAction')),
            ]);
    }
}
