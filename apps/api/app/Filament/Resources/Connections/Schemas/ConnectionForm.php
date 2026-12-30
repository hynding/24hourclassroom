<?php

declare(strict_types=1);

namespace App\Filament\Resources\Connections\Schemas;

use App\Enums\ConnectionStatus;
use App\Filament\CamisPanel\PanelEnum;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class ConnectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')->options(fn (): array => PanelEnum::options(ConnectionStatus::class)),
        ]);
    }
}
