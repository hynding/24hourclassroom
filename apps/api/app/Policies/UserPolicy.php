<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Filament\CamisPanel\PanelRole;
use App\Filament\CamisPanel\PanelValue;
use App\Support\Ring1;

class UserPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function delete(User $user, User $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, User $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function update(User $user, User $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function changeRoleAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian'))));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function deactivateAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian')))), fn() => Ring1::isNull(fn() => Ring1::var($data, 'record.deactivatedAt')));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function reactivateAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian')))), fn() => Ring1::not(fn() => Ring1::isNull(fn() => Ring1::var($data, 'record.deactivatedAt'))));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function resendVerificationAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian')))), fn() => Ring1::isNull(fn() => Ring1::var($data, 'record.emailVerifiedAt')));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function forceVerifyAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian')))), fn() => Ring1::isNull(fn() => Ring1::var($data, 'record.emailVerifiedAt')));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function clearProfileAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian'))));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function clearAnthropicKeyAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian'))));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function deleteAccountAction(User $user, User $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.name' => $record->name,
            'record.email' => $record->email,
            'record.role' => PanelValue::of($record->role),
            'record.emailVerifiedAt' => $record->email_verified_at,
            'record.deactivatedAt' => $record->deactivated_at,
            'record.id' => $record->getKey(),
        ];
        $result = Ring1::and(fn() => Ring1::and(fn() => Ring1::ne(fn() => Ring1::var($data, 'record.id'), fn() => Ring1::var($data, 'user.id')), fn() => Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('teacher')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('student')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('tutor')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('assistant')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.role'), fn() => Ring1::lit('guardian')))), fn() => Ring1::not(fn() => Ring1::isNull(fn() => Ring1::var($data, 'record.deactivatedAt'))));
        return $result['ok'] === true && $result['value'] === true;
    }
}
