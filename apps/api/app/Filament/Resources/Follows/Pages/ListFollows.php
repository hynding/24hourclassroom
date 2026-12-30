<?php

declare(strict_types=1);

namespace App\Filament\Resources\Follows\Pages;

use App\Filament\Resources\Follows\FollowResource;
use Filament\Resources\Pages\ListRecords;

class ListFollows extends ListRecords
{
    protected static string $resource = FollowResource::class;
}
