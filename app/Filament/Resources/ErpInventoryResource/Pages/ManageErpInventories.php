<?php

namespace App\Filament\Resources\ErpInventoryResource\Pages;

use App\Filament\Resources\ErpInventoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageErpInventories extends ManageRecords
{
    protected static string $resource = ErpInventoryResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
