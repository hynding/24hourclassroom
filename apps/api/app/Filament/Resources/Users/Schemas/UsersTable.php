<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use App\Filament\CamisPanel\Actions\ChangeRole;
use App\Filament\CamisPanel\Actions\ClearAnthropicKey;
use App\Filament\CamisPanel\Actions\ClearProfile;
use App\Filament\CamisPanel\Actions\DeactivateUser;
use App\Filament\CamisPanel\Actions\DeleteAccount;
use App\Filament\CamisPanel\Actions\ForceVerify;
use App\Filament\CamisPanel\Actions\ReactivateUser;
use App\Filament\CamisPanel\Actions\ResendVerification;
use App\Filament\CamisPanel\Filters\DeactivatedUsers;
use App\Filament\CamisPanel\Filters\UnverifiedUsers;
use App\Filament\CamisPanel\PanelActions;
use App\Filament\CamisPanel\PanelEnum;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('role')->formatStateUsing(fn ($state): string => PanelEnum::label(Role::class, $state))->badge(),
            TextColumn::make('email_verified_at')->dateTime()->label('Verified')->since(),
            TextColumn::make('deactivated_at')->dateTime()->label('Deactivated')->since(),
            TextColumn::make('created_at')->label('Joined')->since()->sortable(),
        ])->filters([
            SelectFilter::make('role')->options(fn (): array => PanelEnum::options(Role::class)),
            Filter::make('unverified')->label('Unverified')->toggle()->query(fn (Builder $query): Builder => app(UnverifiedUsers::class)->apply($query, true)),
            Filter::make('deactivated')->label('Deactivated')->toggle()->query(fn (Builder $query): Builder => app(DeactivatedUsers::class)->apply($query, true)),
        ])
            ->defaultSort('name', 'asc')
            ->paginationPageOptions([20, 50, 100])
            ->defaultPaginationPageOption(20)
            ->recordActions([
                Action::make('changeRole')
                    ->label('Change role')
                    ->schema([
                        Select::make('role')->options(fn (): array => PanelEnum::options(Role::class, 'selfAssignableValues'))->required()->label('New role'),
                    ])
                    ->authorize(fn (User $record): bool => Gate::allows('changeRoleAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(ChangeRole::class, $record, $data, 'changeRoleAction')),
                Action::make('deactivate')
                    ->label('Deactivate')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('They are signed out of everything and can no longer sign in. You can reactivate them.')
                    ->authorize(fn (User $record): bool => Gate::allows('deactivateAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(DeactivateUser::class, $record, $data, 'deactivateAction')),
                Action::make('reactivate')
                    ->label('Reactivate')
                    ->color('success')
                    ->authorize(fn (User $record): bool => Gate::allows('reactivateAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(ReactivateUser::class, $record, $data, 'reactivateAction')),
                Action::make('resendVerification')
                    ->label('Resend verification email')
                    ->color('gray')
                    ->authorize(fn (User $record): bool => Gate::allows('resendVerificationAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(ResendVerification::class, $record, $data, 'resendVerificationAction', limit: [6, 1])),
                Action::make('forceVerify')
                    ->label('Mark email verified')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Their address is treated as verified without the link being clicked.')
                    ->authorize(fn (User $record): bool => Gate::allows('forceVerifyAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(ForceVerify::class, $record, $data, 'forceVerifyAction')),
                Action::make('clearProfile')
                    ->label('Clear profile content')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Their bio, specialties and avatar are removed, and they are told.')
                    ->authorize(fn (User $record): bool => Gate::allows('clearProfileAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(ClearProfile::class, $record, $data, 'clearProfileAction')),
                Action::make('clearAnthropicKey')
                    ->label('Remove Anthropic key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Their key is removed and every running generation is cancelled; they are told.')
                    ->authorize(fn (User $record): bool => Gate::allows('clearAnthropicKeyAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(ClearAnthropicKey::class, $record, $data, 'clearAnthropicKeyAction')),
                Action::make('deleteAccount')
                    ->label('Delete account')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Deletes the account and everything it owns, for good.')
                    ->schema([
                        TextInput::make('confirmation')->label('Type the email to confirm')->trim()->required()->in(fn (User $record): array => [(string) $record->email])->validationMessages(['in' => 'That is not its email.']),
                    ])
                    ->authorize(fn (User $record): bool => Gate::allows('deleteAccountAction', $record))
                    ->action(fn (User $record, array $data) => PanelActions::run(DeleteAccount::class, $record, $data, 'deleteAccountAction')),
            ]);
    }
}
