<?php

declare(strict_types=1);

namespace App\Filament\Resources\Generations\Schemas;

use App\Enums\GenerationStatus;
use App\Enums\Subject;
use App\Filament\CamisPanel\Actions\CancelGeneration;
use App\Filament\CamisPanel\Actions\RetryTeardown;
use App\Filament\CamisPanel\Filters\GenerationsWithLeftovers;
use App\Filament\CamisPanel\Filters\LiveGenerations;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\Generation;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class GenerationsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable(),
            TextColumn::make('user.name')->label('Teacher')->searchable(),
            TextColumn::make('status')->formatStateUsing(fn ($state): string => PanelEnum::label(GenerationStatus::class, $state))->badge(),
            TextColumn::make('list_cost_cents')->label('Cost (cents)')->sortable(),
            TextColumn::make('started_at')->dateTime()->label('Started')->since(),
            TextColumn::make('finished_at')->dateTime()->label('Finished')->since(),
            TextColumn::make('created_at')->label('Created')->since()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options(fn (): array => PanelEnum::options(GenerationStatus::class)),
            Filter::make('live')->label('Live')->toggle()->query(fn (Builder $query): Builder => app(LiveGenerations::class)->apply($query, true)),
            Filter::make('leftovers')->label('Has leftovers')->toggle()->query(fn (Builder $query): Builder => app(GenerationsWithLeftovers::class)->apply($query, true)),
        ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([20, 50, 100])
            ->defaultPaginationPageOption(20)
            ->recordActions([
                Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The run is stopped and its session torn down; the teacher is told.')
                    ->authorize(fn (Generation $record): bool => Gate::allows('cancelAction', $record))
                    ->action(fn (Generation $record, array $data) => PanelActions::run(CancelGeneration::class, $record, $data, 'cancelAction')),
                Action::make('retryTeardown')
                    ->label('Retry cleanup')
                    ->color('gray')
                    ->authorize(fn (Generation $record): bool => Gate::allows('retryTeardownAction', $record))
                    ->action(fn (Generation $record, array $data) => PanelActions::run(RetryTeardown::class, $record, $data, 'retryTeardownAction')),
            ]);
    }
}
