<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Material;
use App\Models\User;
use App\Filament\CamisPanel\PanelRole;
use App\Filament\CamisPanel\PanelValue;
use App\Support\Ring1;

class MaterialPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function delete(User $user, Material $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, Material $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function update(User $user, Material $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function unpublishAction(User $user, Material $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.title' => $record->title,
            'record.subject' => PanelValue::of($record->subject),
            'record.gradeLevel' => PanelValue::of($record->grade_level),
            'record.visibility' => PanelValue::of($record->visibility),
            'record.publishedAt' => $record->published_at,
            'record.sizeBytes' => $record->size_bytes,
        ];
        $result = Ring1::eq(fn() => Ring1::var($data, 'record.visibility'), fn() => Ring1::lit('public'));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function removeAction(User $user, Material $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }
}
