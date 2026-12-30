<?php

namespace App\Filament\Resources\ErpVendorResource\Pages;

use App\Filament\Resources\ErpVendorResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageErpVendors extends ManageRecords
{
    protected static string $resource = ErpVendorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
