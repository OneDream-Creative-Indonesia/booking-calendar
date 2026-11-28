<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';
        protected static ?int $navigationSort = 1;
    public static function form(Form $form): Form
    {
        User::ensurePlainPasswordColumn();

        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('email')->email()->required(),
                Forms\Components\Select::make('roles')
                    ->relationship('roles', 'name')
                    ->preload()
                    ->searchable(),

                Forms\Components\TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable(fn () => auth()->user()?->hasRole('super_admin') ?? true)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->placeholder(fn (string $operation): string => $operation === 'edit' ? 'Kosongkan jika tidak ingin mengubah password' : 'Masukkan password')
                    ->helperText(function (string $operation, ?User $record) {
                        if ($operation === 'edit' && (auth()->user()?->hasRole('super_admin') ?? false)) {
                            return !empty($record?->plain_password)
                                ? 'Klik ikon mata untuk melihat password saat ini, atau ketik password baru untuk menggantinya.'
                                : 'Password lama belum tercatat. Ketik password baru lalu simpan agar password dapat dilihat.';
                        }
                        return null;
                    })
                    ->afterStateHydrated(function (Forms\Components\TextInput $component, ?User $record) {
                        if ($record && (auth()->user()?->hasRole('super_admin') ?? false) && !empty($record->plain_password)) {
                            $component->state($record->plain_password);
                        }
                    })
                    ->dehydrated(fn (?string $state): bool => filled($state)),
            ]);
    }

    public static function table(Table $table): Table
    {
        User::ensurePlainPasswordColumn();

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge(),
                Tables\Columns\ViewColumn::make('plain_password')
                    ->label('Password')
                    ->view('filament.tables.columns.user-password')
                    ->visible(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
