<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpUomResource\Pages;
use App\Models\ErpUom;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpUomResource extends Resource
{
    protected static ?string $model = ErpUom::class;
    protected static ?string $navigationIcon = 'heroicon-o-scale';
    protected static ?string $navigationLabel = 'Satuan (UOM)';
    protected static ?string $pluralModelLabel = 'Satuan (UOM)';
    protected static ?string $navigationGroup = 'ERP';
    protected static ?int $navigationSort = 7;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama Satuan')->required()->unique(ignoreRecord: true)->maxLength(50),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Satuan')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('inventories_count')->counts('inventories')->label('Dipakai Inventori'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErpUoms::route('/'),
        ];
    }
}
