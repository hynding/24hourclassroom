<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Generation;
use App\Models\User;
use App\Filament\CamisPanel\PanelRole;
use App\Filament\CamisPanel\PanelValue;
use App\Support\Ring1;

class GenerationPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Generation $record): bool
    {
        return false;
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, Generation $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function update(User $user, Generation $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function cancelAction(User $user, Generation $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.title' => $record->title,
            'record.status' => PanelValue::of($record->status),
            'record.subject' => PanelValue::of($record->subject),
            'record.listCostCents' => $record->list_cost_cents,
            'record.instructions' => $record->instructions,
            'record.sessionId' => $record->session_id,
            'record.error' => $record->error,
            'record.agentNote' => $record->agent_note,
            'record.toolFailures' => $record->tool_failures,
            'record.teardownAttempts' => $record->teardown_attempts,
            'record.startedAt' => $record->started_at,
            'record.finishedAt' => $record->finished_at,
            'record.archivedAt' => $record->archived_at,
        ];
        $result = Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('queued')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('running')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('awaiting_tool')));
        return $result['ok'] === true && $result['value'] === true;
    }

    public function retryTeardownAction(User $user, Generation $record): bool
    {
        if (! in_array(PanelRole::of($user), ['admin'], true)) {
            return false;
        }
        $data = [
            'user.id' => $user->id,
            'user.email' => $user->email,
            'user.role' => PanelRole::of($user),
            'record.title' => $record->title,
            'record.status' => PanelValue::of($record->status),
            'record.subject' => PanelValue::of($record->subject),
            'record.listCostCents' => $record->list_cost_cents,
            'record.instructions' => $record->instructions,
            'record.sessionId' => $record->session_id,
            'record.error' => $record->error,
            'record.agentNote' => $record->agent_note,
            'record.toolFailures' => $record->tool_failures,
            'record.teardownAttempts' => $record->teardown_attempts,
            'record.startedAt' => $record->started_at,
            'record.finishedAt' => $record->finished_at,
            'record.archivedAt' => $record->archived_at,
        ];
        $result = Ring1::or(fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('done')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('failed')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('cancelled')), fn() => Ring1::eq(fn() => Ring1::var($data, 'record.status'), fn() => Ring1::lit('budget_reached')));
        return $result['ok'] === true && $result['value'] === true;
    }
}
