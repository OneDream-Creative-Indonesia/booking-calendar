<?php

namespace App\Filament\Resources\ErpProcurementRequestResource\Pages;

use App\Filament\Resources\ErpProcurementRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditErpProcurementRequest extends EditRecord
{
    protected static string $resource = ErpProcurementRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
