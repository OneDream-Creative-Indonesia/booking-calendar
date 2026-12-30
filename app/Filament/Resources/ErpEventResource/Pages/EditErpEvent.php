<?php

namespace App\Filament\Resources\ErpEventResource\Pages;

use App\Filament\Resources\ErpEventResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditErpEvent extends EditRecord
{
    protected static string $resource = ErpEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
        ];
    }

    protected function afterSave(): void
    {
        $conflicts = $this->record->checkAssetConflicts();
        if (!empty($conflicts)) {
            Notification::make()
                ->title('Peringatan: Bentrok Aset!')
                ->body(implode("\n", $conflicts))
                ->warning()
                ->persistent()
                ->send();
        }
    }
}
