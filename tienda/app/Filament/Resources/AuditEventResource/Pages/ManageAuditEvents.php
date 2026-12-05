<?php

namespace App\Filament\Resources\AuditEventResource\Pages;

use App\Filament\Pages\ManageStoreRecords;
use App\Filament\Resources\AuditEventResource;

class ManageAuditEvents extends ManageStoreRecords
{
    protected static string $resource = AuditEventResource::class;
}
