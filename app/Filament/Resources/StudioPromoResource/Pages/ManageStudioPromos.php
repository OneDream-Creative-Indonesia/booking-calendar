<?php

namespace App\Filament\Resources\StudioPromoResource\Pages;

use App\Filament\Resources\StudioPromoResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageStudioPromos extends ManageRecords
{
    protected static string $resource = StudioPromoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
        ];
    }
}
