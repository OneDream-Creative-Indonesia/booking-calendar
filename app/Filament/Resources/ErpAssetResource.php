<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpAssetResource\Pages;
use App\Models\ErpAsset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpAssetResource extends Resource
{
    protected static ?string $model = ErpAsset::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'Aset & Peralatan';
    protected static ?string $pluralModelLabel = 'Aset & Peralatan';
    protected static ?string $modelLabel = 'Aset';
    protected static ?string $navigationGroup = 'ERP';
    protected static ?int $navigationSort = 1;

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
            Forms\Components\TextInput::make('code')->label('Kode Aset')->disabled()->dehydrated(false)->placeholder('Otomatis (AST-001)'),
            Forms\Components\TextInput::make('name')->label('Nama Aset')->required()->maxLength(255),
            Forms\Components\Select::make('erp_category_id')
                ->label('Kategori')
                ->relationship('category', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\TextInput::make('stock')->label('Jumlah Unit')->numeric()->minValue(0)->default(1)->required(),
            Forms\Components\Select::make('condition')
                ->label('Kondisi')
                ->options(['good' => 'Baik', 'repair' => 'Perbaikan', 'broken' => 'Rusak'])
                ->default('good')
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(['active' => 'Aktif', 'inactive' => 'Nonaktif'])
                ->default('active')
                ->required(),
            Forms\Components\TextInput::make('location')->label('Lokasi Penyimpanan')->maxLength(255),
            Forms\Components\TextInput::make('purchase_price')
                ->label('Harga Beli (Super Admin)')
                ->numeric()
                ->prefix('Rp')
                ->visible($isSuperAdmin),
            Forms\Components\FileUpload::make('photo_path')
                ->label('Foto Aset')
                ->image()
                ->directory('erp/assets')
                ->columnSpanFull(),
            Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $isSuperAdmin = auth()->user()?->hasRole('super_admin') ?? false;

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Nama Aset')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category.name')->label('Kategori')->default('-')->sortable(),
                Tables\Columns\TextColumn::make('stock')->label('Stok')->sortable(),
                Tables\Columns\TextColumn::make('condition')
                    ->label('Kondisi')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'good' => 'Baik',
                        'repair' => 'Perbaikan',
                        'broken' => 'Rusak',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'good' => 'success',
                        'repair' => 'warning',
                        'broken' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('location')->label('Lokasi')->default('-')->toggleable(),
                Tables\Columns\TextColumn::make('purchase_price')
                    ->label('Harga Beli')
                    ->money('IDR', locale: 'id')
                    ->visible($isSuperAdmin)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('condition')->options(['good' => 'Baik', 'repair' => 'Perbaikan', 'broken' => 'Rusak']),
                Tables\Filters\SelectFilter::make('status')->options(['active' => 'Aktif', 'inactive' => 'Nonaktif']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErpAssets::route('/'),
        ];
    }
}
