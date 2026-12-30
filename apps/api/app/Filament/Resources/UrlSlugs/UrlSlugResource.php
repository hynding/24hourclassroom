<?php

declare(strict_types=1);

namespace App\Filament\Resources\UrlSlugs;

use BackedEnum;
use App\Filament\Resources\UrlSlugs\Pages\ListUrlSlugs;
use App\Filament\Resources\UrlSlugs\Schemas\UrlSlugForm;
use App\Filament\Resources\UrlSlugs\Schemas\UrlSlugsTable;
use App\Models\UrlSlug;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class UrlSlugResource extends Resource
{
    protected static ?string $model = UrlSlug::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return UrlSlugForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UrlSlugsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUrlSlugs::route('/'),
        ];
    }
}
