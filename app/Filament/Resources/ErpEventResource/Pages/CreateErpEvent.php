<?php

namespace App\Filament\Resources\ErpEventResource\Pages;

use App\Filament\Resources\ErpEventResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateErpEvent extends CreateRecord
{
    protected static string $resource = ErpEventResource::class;

    protected function afterCreate(): void
    {
        $sent = $this->record->sendAssignmentEmails();
        if ($sent > 0) {
            Notification::make()
                ->title("List Register tersinkron & email penugasan dikirim ke {$sent} tim.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Jadwal Event tersimpan & otomatis disinkronkan ke List Register.')
                ->success()
                ->send();
        }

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
