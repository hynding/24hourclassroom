<?php

declare(strict_types=1);

namespace App\Filament\Resources\UrlSlugs\Pages;

use App\Filament\Resources\UrlSlugs\UrlSlugResource;
use Filament\Resources\Pages\ListRecords;

class ListUrlSlugs extends ListRecords
{
    protected static string $resource = UrlSlugResource::class;
}
