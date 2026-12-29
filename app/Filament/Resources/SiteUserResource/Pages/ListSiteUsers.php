<?php

namespace App\Filament\Resources\SiteUserResource\Pages;

use App\Filament\Resources\SiteUserResource;
use Filament\Resources\Pages\ListRecords;

class ListSiteUsers extends ListRecords
{
    protected static string $resource = SiteUserResource::class;

    protected function extractTableSearchWords(string $search): array
    {
        if (preg_match('/^[+0-9() -]+$/D', $search)) {
            return [$search];
        }

        return parent::extractTableSearchWords($search);
    }
}
