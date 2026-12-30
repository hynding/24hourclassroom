<?php

declare(strict_types=1);

namespace App\Filament\Resources\SiteSettings\Pages;

use App\Filament\Resources\SiteSettings\SiteSettingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSiteSetting extends CreateRecord
{
    protected static string $resource = SiteSettingResource::class;

    /** A single type has one entry: once it is made, its edit page is where it changes. */
    public function mount(): void
    {
        $entry = SiteSettingResource::entry();
        if ($entry !== null) {
            $this->redirect(SiteSettingResource::getUrl('edit', ['record' => $entry]));

            return;
        }
        parent::mount();
    }
}
