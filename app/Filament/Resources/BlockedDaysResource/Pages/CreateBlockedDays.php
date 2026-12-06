<?php

namespace App\Filament\Resources\BlockedDaysResource\Pages;

use App\Filament\Resources\BlockedDaysResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateBlockedDays extends CreateRecord
{
    protected static string $resource = BlockedDaysResource::class;
    protected ?string $heading = 'Tambahkan Waktu Studio Tidak Tersedia';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        \App\Models\BlockedDate::ensureExtraColumns();

        if (!empty($data['is_full_day'])) {
            $data['start_time'] = '00:00:00';
            $data['end_time'] = '23:59:59';
            if (empty($data['end_date'])) {
                $data['end_date'] = $data['date'] ?? null;
            }
        } else {
            $data['end_date'] = null;
            $data['is_full_day'] = false;
        }

        return $data;
    }
}
