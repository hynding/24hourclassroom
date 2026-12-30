<?php

declare(strict_types=1);

namespace App\Filament\Resources\UrlSlugs\Schemas;

use App\Enums\SlugKind;
use App\Enums\SlugStatus;
use App\Filament\CamisPanel\Actions\ApproveHandle;
use App\Filament\CamisPanel\Actions\DeclineHandle;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\UrlSlug;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class UrlSlugsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('slug')->searchable()->sortable(),
            TextColumn::make('kind')->formatStateUsing(fn ($state): string => PanelEnum::label(SlugKind::class, $state))->badge(),
            TextColumn::make('status')->formatStateUsing(fn ($state): string => PanelEnum::label(SlugStatus::class, $state))->badge(),
            TextColumn::make('user.name')->label('Teacher')->searchable(),
            TextColumn::make('user.email')->label('Email')->searchable(),
            TextColumn::make('course.title')->label('Course'),
            TextColumn::make('created_at')->label('Asked')->since()->sortable(),
            TextColumn::make('reviewed_at')->dateTime()->label('Reviewed')->since(),
        ])->filters([
            SelectFilter::make('status')->options(fn (): array => PanelEnum::options(SlugStatus::class)),
            SelectFilter::make('kind')->options(fn (): array => PanelEnum::options(SlugKind::class)),
        ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->authorize(fn (UrlSlug $record): bool => Gate::allows('approveAction', $record))
                    ->action(fn (UrlSlug $record, array $data) => PanelActions::run(ApproveHandle::class, $record, $data, 'approveAction')),
                Action::make('reject')
                    ->label('Decline')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('A declined address is never given to anyone again.')
                    ->authorize(fn (UrlSlug $record): bool => Gate::allows('rejectAction', $record))
                    ->action(fn (UrlSlug $record, array $data) => PanelActions::run(DeclineHandle::class, $record, $data, 'rejectAction')),
            ]);
    }
}
