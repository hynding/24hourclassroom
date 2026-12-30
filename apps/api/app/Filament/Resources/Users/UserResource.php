<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use BackedEnum;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use Filament\Infolists\Components\TextEntry;
use App\Filament\Resources\Users\RelationManagers\TestsRelationManager;
use App\Filament\Resources\Users\RelationManagers\MaterialsRelationManager;
use App\Filament\Resources\Users\RelationManagers\FollowsMadeRelationManager;
use App\Filament\Resources\Users\RelationManagers\FollowsReceivedRelationManager;
use App\Filament\Resources\Users\RelationManagers\ConnectionsMadeRelationManager;
use App\Filament\Resources\Users\RelationManagers\ConnectionsReceivedRelationManager;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UsersTable;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'view' => ViewUser::route('/{record}'),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name'),
            TextEntry::make('email'),
            TextEntry::make('role')->badge(),
            TextEntry::make('email_verified_at')->label('Verified')->dateTime(),
            TextEntry::make('deactivated_at')->label('Deactivated')->dateTime(),
            TextEntry::make('created_at')->label('Joined')->dateTime(),
            TextEntry::make('profile.school')->label('School'),
            TextEntry::make('profile.bio')->label('Bio'),
            TextEntry::make('integration.anthropic_key_hint')->label('Anthropic key'),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            TestsRelationManager::class,
            MaterialsRelationManager::class,
            FollowsMadeRelationManager::class,
            FollowsReceivedRelationManager::class,
            ConnectionsMadeRelationManager::class,
            ConnectionsReceivedRelationManager::class,
        ];
    }
}
