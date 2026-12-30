<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
            Select::make('role')->options(fn (): array => PanelEnum::options(Role::class)),
            DateTimePicker::make('email_verified_at'),
            DateTimePicker::make('deactivated_at'),
        ]);
    }
}
