<?php

declare(strict_types=1);

namespace App\Filament\Resources\SiteSettings\Pages;

use App\Filament\Resources\SiteSettings\SiteSettingResource;
use Filament\Resources\Pages\ListRecords;

class ListSiteSettings extends ListRecords
{
    protected static string $resource = SiteSettingResource::class;

    /** Strapi's Content Manager opens a single type's one entry, or its create form while it has none. */
    public function mount(): void
    {
        parent::mount();
        $entry = SiteSettingResource::entry();
        if ($entry !== null) {
            $this->redirect(SiteSettingResource::getUrl('edit', ['record' => $entry]));
        } elseif (SiteSettingResource::canCreate()) {
            $this->redirect(SiteSettingResource::getUrl('create'));
        }
    }
}
