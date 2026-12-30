<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\Visibility;
use App\Filament\CamisPanel\Actions\DeleteMaterial;
use App\Filament\CamisPanel\Actions\UnpublishMaterial;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\Material;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';

    protected static ?string $title = 'Materials';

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
                    ->authorize(fn (Material $record): bool => Gate::allows('unpublishAction', $record))
                    ->action(fn (Material $record, array $data) => PanelActions::run(UnpublishMaterial::class, $record, $data, 'unpublishAction')),
                Action::make('remove')
                    ->label('Delete')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The file is deleted for good.')
                    ->authorize(fn (Material $record): bool => Gate::allows('removeAction', $record))
                    ->action(fn (Material $record, array $data) => PanelActions::run(DeleteMaterial::class, $record, $data, 'removeAction')),
            ]);
    }
}
