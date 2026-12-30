<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpEventResource\Pages;
use App\Models\ErpAsset;
use App\Models\ErpEvent;
use App\Models\ErpInventory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpEventResource extends Resource
{
    protected static ?string $model = ErpEvent::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'Jadwal Event ERP';
    protected static ?string $pluralModelLabel = 'Jadwal Event ERP';
    protected static ?string $modelLabel = 'Event ERP';
    protected static ?string $navigationGroup = 'ERP';
    protected static ?int $navigationSort = 3;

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
            Forms\Components\Section::make('Detail Event')->schema([
                Forms\Components\TextInput::make('code')->label('Kode Event')->disabled()->dehydrated(false)->placeholder('Otomatis (EVT-001)'),
                Forms\Components\TextInput::make('name')->label('Nama Event')->required()->maxLength(255),
                Forms\Components\DatePicker::make('start_date')->label('Tanggal Mulai')->required(),
                Forms\Components\DatePicker::make('end_date')->label('Tanggal Selesai')->afterOrEqual('start_date')->required(),
                Forms\Components\TextInput::make('location')->label('Lokasi')->maxLength(255),
                Forms\Components\Select::make('erp_customer_id')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\TextInput::make('customer_name')->label('Nama Klien / Panitia')->maxLength(255),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'upcoming' => 'Upcoming',
                        'in_progress' => 'Berlangsung',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ])
                    ->default('upcoming')
                    ->required(),
                Forms\Components\TextInput::make('expected_revenue')
                    ->label('Estimasi Pendapatan (Super Admin)')
                    ->numeric()
                    ->prefix('Rp')
                    ->visible($isSuperAdmin),
                Forms\Components\Textarea::make('booth_setup')->label('Setup Booth')->columnSpanFull(),
                Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Alokasi Aset (Cek Bentrok Otomatis)')->schema([
                Forms\Components\Repeater::make('eventAssets')
                    ->relationship()
                    ->schema([
                        Forms\Components\Select::make('erp_asset_id')
                            ->label('Aset')
                            ->options(fn () => ErpAsset::where('status', 'active')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('quantity')->label('Jumlah')->numeric()->minValue(1)->default(1)->required(),
                    ])
                    ->columns(2)
                    ->addActionLabel('Tambah Aset'),
            ]),

            Forms\Components\Section::make('Alokasi Inventori / Supplies')->schema([
                Forms\Components\Repeater::make('eventInventories')
                    ->relationship()
                    ->schema([
                        Forms\Components\Select::make('erp_inventory_id')
                            ->label('Item Inventori')
                            ->options(fn () => ErpInventory::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('quantity')->label('Jumlah')->numeric()->minValue(1)->default(1)->required(),
                    ])
                    ->columns(2)
                    ->addActionLabel('Tambah Item'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $isSuperAdmin = auth()->user()?->hasRole('super_admin') ?? false;

        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Nama Event')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('start_date')->label('Mulai')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('end_date')->label('Selesai')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('location')->label('Lokasi')->default('-')->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'upcoming' => 'info',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('expected_revenue')
                    ->label('Est. Pendapatan')
                    ->money('IDR', locale: 'id')
                    ->visible($isSuperAdmin)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'upcoming' => 'Upcoming',
                    'in_progress' => 'Berlangsung',
                    'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('check_conflicts')
                    ->label('Cek Bentrok')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('warning')
                    ->action(function (ErpEvent $record) {
                        $conflicts = $record->checkAssetConflicts();
                        if (empty($conflicts)) {
                            Notification::make()->title("Aman! Tidak ada bentrok aset untuk {$record->name}.")->success()->send();
                        } else {
                            Notification::make()
                                ->title('Terdeteksi Bentrok Aset!')
                                ->body(implode("\n", $conflicts))
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListErpEvents::route('/'),
            'create' => Pages\CreateErpEvent::route('/create'),
            'edit' => Pages\EditErpEvent::route('/{record}/edit'),
        ];
    }
}
