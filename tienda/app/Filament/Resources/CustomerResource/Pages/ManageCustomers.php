<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Pages\ManageStoreRecords;
use App\Filament\Resources\CustomerResource;

class ManageCustomers extends ManageStoreRecords
{
    protected static string $resource = CustomerResource::class;
}
