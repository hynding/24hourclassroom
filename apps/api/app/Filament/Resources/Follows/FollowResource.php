<?php

declare(strict_types=1);

namespace App\Filament\Resources\Follows;

use BackedEnum;
use App\Filament\Resources\Follows\Pages\ListFollows;
use App\Filament\Resources\Follows\Schemas\FollowForm;
use App\Filament\Resources\Follows\Schemas\FollowsTable;
use App\Models\Follow;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class FollowResource extends Resource
{
    protected static ?string $model = Follow::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return FollowForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FollowsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFollows::route('/'),
        ];
    }
}
