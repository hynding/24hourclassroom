<?php

declare(strict_types=1);

namespace App\Filament\Resources\Comments\Schemas;

use App\Enums\CommentStatus;
use App\Filament\CamisPanel\Actions\ApproveComment;
use App\Filament\CamisPanel\Actions\DeleteComment;
use App\Filament\CamisPanel\Actions\DenyComment;
use App\Filament\CamisPanel\Actions\RestoreComment;
use App\Filament\CamisPanel\Filters\CommentTargetFilter;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\Comment;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class CommentsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('body')->searchable(),
            TextColumn::make('author.name')->label('By')->searchable(),
            TextColumn::make('status')->formatStateUsing(fn ($state): string => PanelEnum::label(CommentStatus::class, $state))->badge(),
            TextColumn::make('test.title')->label('Test'),
            TextColumn::make('question.prompt')->label('Question on'),
            TextColumn::make('material.title')->label('Material'),
            TextColumn::make('course.title')->label('Course'),
            TextColumn::make('created_at')->label('Posted')->since()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options(fn (): array => PanelEnum::options(CommentStatus::class)),
            TrashedFilter::make('trashed')->label('Deleted'),
            SelectFilter::make('target')->label('On')->options(['test' => 'Tests', 'question' => 'Questions', 'material' => 'Materials', 'course' => 'Courses'])->query(fn (Builder $query, array $data): Builder => app(CommentTargetFilter::class)->apply($query, $data['value'] ?? null)),
        ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->authorize(fn (Comment $record): bool => Gate::allows('approveAction', $record))
                    ->action(fn (Comment $record, array $data) => PanelActions::run(ApproveComment::class, $record, $data, 'approveAction')),
                Action::make('deny')
                    ->label('Deny')
                    ->color('warning')
                    ->authorize(fn (Comment $record): bool => Gate::allows('denyAction', $record))
                    ->action(fn (Comment $record, array $data) => PanelActions::run(DenyComment::class, $record, $data, 'denyAction')),
                Action::make('remove')
                    ->label('Delete')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The comment and its replies are hidden from everyone but admins. You can restore them.')
                    ->authorize(fn (Comment $record): bool => Gate::allows('removeAction', $record))
                    ->action(fn (Comment $record, array $data) => PanelActions::run(DeleteComment::class, $record, $data, 'removeAction')),
                Action::make('restore')
                    ->label('Restore')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('The comment comes back, with the replies deleted alongside it.')
                    ->authorize(fn (Comment $record): bool => Gate::allows('restoreAction', $record))
                    ->action(fn (Comment $record, array $data) => PanelActions::run(RestoreComment::class, $record, $data, 'restoreAction')),
            ]);
    }
}
