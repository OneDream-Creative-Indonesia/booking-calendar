<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        User::ensurePlainPasswordColumn();

        if (!empty($data['password'])) {
            $data['plain_password'] = $data['password'];
            $data['password'] = Hash::make($data['password']);
        }

        return $data;
    }
}
