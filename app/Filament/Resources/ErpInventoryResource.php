<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpInventoryResource\Pages;
use App\Models\ErpInventory;
use App\Models\ErpProcurementRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpInventoryResource extends Resource
{
    protected static ?string $model = ErpInventory::class;
    protected static ?string $navigationIcon = 'heroicon-o-archive-box';
    protected static ?string $navigationLabel = 'Inventori & Stok';
    protected static ?string $pluralModelLabel = 'Inventori & Stok';
    protected static ?string $modelLabel = 'Item Inventori';
    protected static ?string $navigationGroup = 'ERP';
    protected static ?int $navigationSort = 2;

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
            Forms\Components\TextInput::make('code')->label('Kode')->disabled()->dehydrated(false)->placeholder('Otomatis (INV-001)'),
            Forms\Components\TextInput::make('name')->label('Nama Barang')->required()->maxLength(255),
            Forms\Components\Select::make('erp_category_id')
                ->label('Kategori')
                ->relationship('category', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\Select::make('erp_uom_id')
                ->label('Satuan (UOM)')
                ->relationship('uom', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\TextInput::make('stock')->label('Stok Saat Ini')->numeric()->default(0)->required(),
            Forms\Components\TextInput::make('min_stock')->label('Batas Stok Minimum')->numeric()->default(5)->required(),
            Forms\Components\TextInput::make('unit_price')
                ->label('Harga Satuan (Super Admin)')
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
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Nama Barang')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category.name')->label('Kategori')->default('-'),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Stok')
                    ->badge()
                    ->color(fn (ErpInventory $record) => $record->isLowStock() ? 'danger' : 'success')
                    ->formatStateUsing(fn ($state, ErpInventory $record) => $state . ($record->uom ? ' ' . $record->uom->name : ''))
                    ->sortable(),
                Tables\Columns\TextColumn::make('min_stock')->label('Min Stok')->sortable(),
                Tables\Columns\TextColumn::make('unit_price')
                    ->label('Harga Satuan')
                    ->money('IDR', locale: 'id')
                    ->visible($isSuperAdmin)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('low_stock')
                    ->label('Stok Menipis')
                    ->query(fn ($query) => $query->whereColumn('stock', '<=', 'min_stock')),
            ])
            ->actions([
                Tables\Actions\Action::make('auto_draft_po')
                    ->label('Auto-Draft PO')
                    ->icon('heroicon-o-shopping-cart')
                    ->color('warning')
                    ->visible(fn (ErpInventory $record) => (auth()->user()?->hasRole('super_admin') ?? false) && $record->isLowStock())
                    ->requiresConfirmation()
                    ->action(function (ErpInventory $record) {
                        $qtyNeeded = max(1, ((int) $record->min_stock * 2) - (int) $record->stock);
                        $pr = ErpProcurementRequest::create([
                            'requested_by' => auth()->user()?->name ?? 'System',
                            'supplier_name' => 'Draft Otomatis',
                            'status' => 'Draft',
                            'notes' => "Auto-draft dari stok menipis: {$record->name} (stok {$record->stock}/min {$record->min_stock})",
                        ]);
                        $pr->items()->create([
                            'item_classification' => 'Supplies',
                            'erp_inventory_id' => $record->id,
                            'item_name' => $record->name,
                            'quantity' => $qtyNeeded,
                            'cost' => (float) $record->unit_price,
                            'additional_cost' => 0,
                        ]);
                        Notification::make()->title("Draft PO {$pr->code} dibuat ({$qtyNeeded}x {$record->name}).")->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErpInventories::route('/'),
        ];
    }
}
