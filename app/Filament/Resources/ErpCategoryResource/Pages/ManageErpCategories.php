<?php

namespace App\Filament\Resources\ErpCategoryResource\Pages;

use App\Filament\Resources\ErpCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageErpCategories extends ManageRecords
{
    protected static string $resource = ErpCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
