<?php

namespace App\Filament\Resources\ErpEventResource\Pages;

use App\Filament\Resources\ErpEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListErpEvents extends ListRecords
{
    protected static string $resource = ErpEventResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
