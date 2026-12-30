<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpProcurementRequestResource\Pages;
use App\Models\ErpInventory;
use App\Models\ErpProcurementRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpProcurementRequestResource extends Resource
{
    protected static ?string $model = ErpProcurementRequest::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'Procurement (PO)';
    protected static ?string $pluralModelLabel = 'Procurement Requests';
    protected static ?string $modelLabel = 'Procurement Request';
    protected static ?string $navigationGroup = 'Keuangan';
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Pengadaan')->schema([
                Forms\Components\TextInput::make('code')->label('Kode PR')->disabled()->dehydrated(false)->placeholder('Otomatis (PR-00001)'),
                Forms\Components\TextInput::make('requested_by')->label('Diminta Oleh')->default(fn () => auth()->user()?->name)->required(),
                Forms\Components\Select::make('erp_vendor_id')
                    ->label('Vendor')
                    ->relationship('vendor', 'name')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($state, Set $set) {
                        if ($state) {
                            $v = \App\Models\ErpVendor::find($state);
                            if ($v) {
                                $set('supplier_name', $v->name);
                                if ($v->marketplace_link) {
                                    $set('marketplace_link', $v->marketplace_link);
                                }
                            }
                        }
                    }),
                Forms\Components\TextInput::make('supplier_name')->label('Nama Supplier')->maxLength(255),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'Draft' => 'Draft',
                        'Waiting Approval' => 'Waiting Approval',
                        'Approved' => 'Approved',
                        'Rejected' => 'Rejected',
                        'Received' => 'Received (Stok Masuk Otomatis)',
                    ])
                    ->default('Draft')
                    ->required()
                    ->live(),
                Forms\Components\TextInput::make('marketplace_link')->label('Link Pembelian')->url()->maxLength(500),
                Forms\Components\Textarea::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->visible(fn (Get $get) => $get('status') === 'Rejected')
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Daftar Item')->schema([
                Forms\Components\Repeater::make('items')
                    ->relationship()
                    ->schema([
                        Forms\Components\Select::make('item_classification')
                            ->label('Tipe')
                            ->options(['Supplies' => 'Supplies', 'Equipment' => 'Equipment'])
                            ->default('Supplies')
                            ->required(),
                        Forms\Components\Select::make('erp_inventory_id')
                            ->label('Link Inventori (opsional)')
                            ->options(fn () => ErpInventory::pluck('name', 'id'))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($state) {
                                    $inv = ErpInventory::find($state);
                                    if ($inv) {
                                        $set('item_name', $inv->name);
                                        $set('cost', (float) $inv->unit_price);
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('item_name')->label('Nama Item')->required(),
                        Forms\Components\TextInput::make('quantity')->label('Qty')->numeric()->minValue(1)->default(1)->required()->live(),
                        Forms\Components\TextInput::make('cost')->label('Harga Satuan')->numeric()->prefix('Rp')->default(0)->required()->live(),
                        Forms\Components\TextInput::make('additional_charge')->label('Keterangan Biaya Lain'),
                        Forms\Components\TextInput::make('additional_cost')->label('Biaya Lain')->numeric()->prefix('Rp')->default(0)->live(),
                    ])
                    ->columns(4)
                    ->addActionLabel('Tambah Item')
                    ->defaultItems(1),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode PR')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('requested_by')->label('Pemohon')->searchable(),
                Tables\Columns\TextColumn::make('supplier_name')->label('Supplier')->default('-')->searchable(),
                Tables\Columns\TextColumn::make('total_cost')->label('Total Biaya')->money('IDR', locale: 'id')->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Approved' => 'info',
                        'Received' => 'success',
                        'Rejected' => 'danger',
                        'Waiting Approval' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')->label('Tanggal')->date('d M Y')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'Draft' => 'Draft',
                    'Waiting Approval' => 'Waiting Approval',
                    'Approved' => 'Approved',
                    'Rejected' => 'Rejected',
                    'Received' => 'Received',
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('info')
                    ->visible(fn (ErpProcurementRequest $record) => in_array($record->status, ['Draft', 'Waiting Approval'], true))
                    ->requiresConfirmation()
                    ->action(function (ErpProcurementRequest $record) {
                        $record->update([
                            'status' => 'Approved',
                            'approved_by' => auth()->user()?->name,
                        ]);
                        Notification::make()->title("PR {$record->code} disetujui.")->success()->send();
                    }),
                Tables\Actions\Action::make('mark_received')
                    ->label('Terima Barang')
                    ->icon('heroicon-o-archive-box-arrow-down')
                    ->color('success')
                    ->visible(fn (ErpProcurementRequest $record) => $record->status === 'Approved')
                    ->requiresConfirmation()
                    ->action(function (ErpProcurementRequest $record) {
                        $record->update(['status' => 'Received']);
                        Notification::make()->title("PR {$record->code} diterima & stok inventori diperbarui.")->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListErpProcurementRequests::route('/'),
            'create' => Pages\CreateErpProcurementRequest::route('/create'),
            'edit' => Pages\EditErpProcurementRequest::route('/{record}/edit'),
        ];
    }
}
