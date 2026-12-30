<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UrlSlug;
use App\Models\User;
use App\Filament\CamisPanel\PanelRole;
use App\Filament\CamisPanel\PanelValue;
use App\Support\Ring1;

class UrlSlugPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function delete(User $user, UrlSlug $record): bool
    {
        return false;
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, UrlSlug $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function update(User $user, UrlSlug $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function approveAction(User $user, UrlSlug $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.slug' => $record->slug,
            'record.kind' => PanelValue::of($record->kind),
            'record.status' => PanelValue::of($record->status),
            'record.reviewedAt' => $record->reviewed_at,
        ];
        $result = Ring1::and(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.kind'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('pending')));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function rejectAction(User $user, UrlSlug $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.slug' => $record->slug,
            'record.kind' => PanelValue::of($record->kind),
            'record.status' => PanelValue::of($record->status),
            'record.reviewedAt' => $record->reviewed_at,
        ];
        $result = Ring1::and(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.kind'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('pending')));
        return $result['ok'] === true && $result['value'] === true;
    }
}
