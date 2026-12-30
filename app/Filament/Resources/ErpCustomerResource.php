<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpCustomerResource\Pages;
use App\Models\ErpCustomer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpCustomerResource extends Resource
{
    protected static ?string $model = ErpCustomer::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'Master Pelanggan';
    protected static ?string $pluralModelLabel = 'Master Pelanggan';
    protected static ?string $modelLabel = 'Pelanggan';
    protected static ?string $navigationGroup = 'ERP';
    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->hasRole('super_admin') || !$user->hasRole('event_viewer'));
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Form $form): Form
    {
        $isSuperAdmin = auth()->user()?->hasRole('super_admin') ?? false;

        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama Pelanggan')->required()->maxLength(255),
            Forms\Components\TextInput::make('phone')->label('Telepon / WA')->maxLength(30),
            Forms\Components\TextInput::make('email')->label('Email')->email()->maxLength(255),
            Forms\Components\TextInput::make('total_visits')->label('Total Kunjungan')->numeric()->default(0),
            Forms\Components\DatePicker::make('last_visit_date')->label('Kunjungan Terakhir'),
            Forms\Components\TextInput::make('total_spending')
                ->label('Total Belanja (Super Admin)')
                ->numeric()
                ->prefix('Rp')
                ->default(0)
                ->visible($isSuperAdmin),
            Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $isSuperAdmin = auth()->user()?->hasRole('super_admin') ?? false;

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('phone')->label('Telepon / WA')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('total_visits')->label('Kunjungan')->sortable(),
                Tables\Columns\TextColumn::make('last_visit_date')->label('Terakhir')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('total_spending')
                    ->label('Total Belanja')
                    ->money('IDR', locale: 'id')
                    ->visible($isSuperAdmin)
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErpCustomers::route('/'),
        ];
    }
}
