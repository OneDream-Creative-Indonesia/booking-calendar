<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpVendorResource\Pages;
use App\Models\ErpVendor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpVendorResource extends Resource
{
    protected static ?string $model = ErpVendor::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?string $navigationLabel = 'Vendor & Supplier';
    protected static ?string $pluralModelLabel = 'Vendor & Supplier';
    protected static ?string $modelLabel = 'Vendor';
    protected static ?string $navigationGroup = 'Keuangan';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama Vendor')->required()->maxLength(255),
            Forms\Components\TextInput::make('contact_person')->label('PIC / Kontak')->maxLength(255),
            Forms\Components\TextInput::make('phone')->label('Telepon / WA')->maxLength(50),
            Forms\Components\TextInput::make('email')->label('Email')->email()->maxLength(255),
            Forms\Components\TextInput::make('marketplace_link')->label('Link Toko / Marketplace')->url()->maxLength(500)->columnSpanFull(),
            Forms\Components\Textarea::make('address')->label('Alamat')->columnSpanFull(),
            Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama Vendor')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('contact_person')->label('PIC')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('phone')->label('Telepon')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->toggleable(),
                Tables\Columns\TextColumn::make('procurements_count')->counts('procurements')->label('Total PO')->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErpVendors::route('/'),
        ];
    }
}
