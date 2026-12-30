<?php

declare(strict_types=1);

namespace App\Filament\Resources\Connections;

use BackedEnum;
use App\Filament\Resources\Connections\Pages\ListConnections;
use App\Filament\Resources\Connections\Schemas\ConnectionForm;
use App\Filament\Resources\Connections\Schemas\ConnectionsTable;
use App\Models\Connection;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class ConnectionResource extends Resource
{
    protected static ?string $model = Connection::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return ConnectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConnectionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConnections::route('/'),
        ];
    }
}
