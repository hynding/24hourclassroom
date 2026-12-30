<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use App\Filament\CamisPanel\PanelRole;
use App\Filament\CamisPanel\PanelValue;
use App\Support\Ring1;

class CommentPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function delete(User $user, Comment $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, Comment $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function update(User $user, Comment $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function approveAction(User $user, Comment $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.body' => $record->body,
            'record.status' => PanelValue::of($record->status),
            'record.courseId' => $record->course_id,
            'record.parentId' => $record->parent_id,
            'record.editedAt' => $record->edited_at,
        ];
        $result = Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.courseId'), fn() => Ring1::lit(null)), fn() => Ring1::ne(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('approved')));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function denyAction(User $user, Comment $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.body' => $record->body,
            'record.status' => PanelValue::of($record->status),
            'record.courseId' => $record->course_id,
            'record.parentId' => $record->parent_id,
            'record.editedAt' => $record->edited_at,
        ];
        $result = Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.courseId'), fn() => Ring1::lit(null)), fn() => Ring1::ne(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('denied')));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function removeAction(User $user, Comment $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function restoreAction(User $user, Comment $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }
}
