<?php

namespace App\Filament\Resources\ErpUomResource\Pages;

use App\Filament\Resources\ErpUomResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageErpUoms extends ManageRecords
{
    protected static string $resource = ErpUomResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
