<?php

declare(strict_types=1);

namespace App\Filament\Resources\Courses\Schemas;

use App\Enums\GradeLevel;
use App\Enums\Subject;
use App\Enums\Visibility;
use App\Filament\CamisPanel\Actions\DeleteCourse;
use App\Filament\CamisPanel\Actions\UnpublishCourse;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\Course;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable()->sortable(),
            TextColumn::make('author.name')->label('Author')->searchable(),
            TextColumn::make('visibility')->formatStateUsing(fn ($state): string => PanelEnum::label(Visibility::class, $state))->badge(),
            TextColumn::make('subject')->formatStateUsing(fn ($state): string => PanelEnum::label(Subject::class, $state))->badge(),
            TextColumn::make('grade_level')->formatStateUsing(fn ($state): string => PanelEnum::label(GradeLevel::class, $state))->label('Grade')->badge(),
            TextColumn::make('items_count')->label('Items')->counts('items')->sortable(),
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
                    ->authorize(fn (Course $record): bool => Gate::allows('unpublishAction', $record))
                    ->action(fn (Course $record, array $data) => PanelActions::run(UnpublishCourse::class, $record, $data, 'unpublishAction')),
                Action::make('remove')
                    ->label('Delete')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The course is deleted for good. Its tests and materials stay.')
                    ->authorize(fn (Course $record): bool => Gate::allows('removeAction', $record))
                    ->action(fn (Course $record, array $data) => PanelActions::run(DeleteCourse::class, $record, $data, 'removeAction')),
            ]);
    }
}
