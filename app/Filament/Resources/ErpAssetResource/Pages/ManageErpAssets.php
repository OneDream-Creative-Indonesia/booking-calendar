<?php

namespace App\Filament\Resources\ErpAssetResource\Pages;

use App\Filament\Resources\ErpAssetResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageErpAssets extends ManageRecords
{
    protected static string $resource = ErpAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
