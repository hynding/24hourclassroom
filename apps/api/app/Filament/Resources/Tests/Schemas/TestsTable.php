<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tests\Schemas;

use App\Enums\GradeLevel;
use App\Enums\Subject;
use App\Enums\Visibility;
use App\Filament\CamisPanel\Actions\DeleteTest;
use App\Filament\CamisPanel\Actions\UnpublishTest;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\Test;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class TestsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable()->sortable(),
            TextColumn::make('author.name')->label('Author')->searchable(),
            TextColumn::make('visibility')->formatStateUsing(fn ($state): string => PanelEnum::label(Visibility::class, $state))->badge(),
            TextColumn::make('subject')->formatStateUsing(fn ($state): string => PanelEnum::label(Subject::class, $state))->badge(),
            TextColumn::make('grade_level')->formatStateUsing(fn ($state): string => PanelEnum::label(GradeLevel::class, $state))->label('Grade')->badge(),
            TextColumn::make('questions_count')->label('Questions')->counts('questions')->sortable(),
            TextColumn::make('published_at')->dateTime()->label('Published')->since()->sortable(),
        ])->filters([
            SelectFilter::make('visibility')->options(fn (): array => PanelEnum::options(Visibility::class)),
        ])
            ->defaultSort('published_at', 'desc')
            ->paginationPageOptions([20, 50, 100])
            ->defaultPaginationPageOption(20)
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
