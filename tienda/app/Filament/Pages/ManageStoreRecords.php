<?php

namespace App\Filament\Pages;

use Filament\Resources\Pages\ManageRecords;

abstract class ManageStoreRecords extends ManageRecords
{
    protected function authorizeAccess(): void
    {
        static::getResource()::authorizeViewAny();
    }

    protected function getHeaderActions(): array
    {
        $resource = static::getResource();
        $actions = [];
        if ($resource::canCreate()) {
            $actions[] = $resource::createAction();
        }
        if ($resource::exportFields()) {
            $actions[] = $resource::csvAction();
        }
        return $actions;
    }
}
