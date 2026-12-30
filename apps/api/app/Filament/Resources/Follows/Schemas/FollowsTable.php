<?php

declare(strict_types=1);

namespace App\Filament\Resources\Follows\Schemas;

use App\Filament\CamisPanel\Actions\RemoveFollow;
use App\Filament\CamisPanel\PanelActions;
use App\Models\Follow;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class FollowsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('follower.name')->label('Follower'),
            TextColumn::make('followed.name')->label('Follows'),
            TextColumn::make('created_at')->since(),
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
