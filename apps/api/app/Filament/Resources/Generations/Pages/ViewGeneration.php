<?php

declare(strict_types=1);

namespace App\Filament\Resources\Generations\Pages;

use App\Filament\CamisPanel\Actions\CancelGeneration;
use App\Filament\CamisPanel\Actions\RetryTeardown;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\Resources\Generations\GenerationResource;
use App\Models\Generation;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewGeneration extends ViewRecord
{
    protected static string $resource = GenerationResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
        ];
    }
}
