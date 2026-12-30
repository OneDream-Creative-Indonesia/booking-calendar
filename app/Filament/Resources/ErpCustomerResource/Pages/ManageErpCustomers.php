<?php

namespace App\Filament\Resources\ErpCustomerResource\Pages;

use App\Filament\Resources\ErpCustomerResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageErpCustomers extends ManageRecords
{
    protected static string $resource = ErpCustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
