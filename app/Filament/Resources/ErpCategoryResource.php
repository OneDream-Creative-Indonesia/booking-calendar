<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpCategoryResource\Pages;
use App\Models\ErpCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpCategoryResource extends Resource
{
    protected static ?string $model = ErpCategory::class;
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'Kategori ERP';
    protected static ?string $pluralModelLabel = 'Kategori ERP';
    protected static ?string $navigationGroup = 'ERP';
    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama Kategori')->required()->unique(ignoreRecord: true)->maxLength(100),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama Kategori')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('assets_count')->counts('assets')->label('Aset'),
                Tables\Columns\TextColumn::make('inventories_count')->counts('inventories')->label('Inventori'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErpCategories::route('/'),
        ];
    }
}
