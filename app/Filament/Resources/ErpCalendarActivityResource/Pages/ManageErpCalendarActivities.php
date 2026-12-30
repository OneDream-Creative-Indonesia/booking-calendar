<?php

namespace App\Filament\Resources\ErpCalendarActivityResource\Pages;

use App\Filament\Resources\ErpCalendarActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageErpCalendarActivities extends ManageRecords
{
    protected static string $resource = ErpCalendarActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
