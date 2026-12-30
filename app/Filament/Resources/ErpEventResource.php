<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpEventResource\Pages;
use App\Models\ErpAsset;
use App\Models\ErpEvent;
use App\Models\ErpInventory;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpEventResource extends Resource
{
    protected static ?string $model = ErpEvent::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'Jadwal Event';
    protected static ?string $pluralModelLabel = 'Jadwal Event';
    protected static ?string $modelLabel = 'Jadwal Event';
    protected static ?string $navigationGroup = 'Photobooth';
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
        ErpEvent::ensureExtraColumns();
        $isSuperAdmin = auth()->user()?->hasRole('super_admin') ?? false;

        return $form->schema([
            Forms\Components\Section::make('Detail Event')->schema([
                Forms\Components\TextInput::make('code')->label('Kode Event')->disabled()->dehydrated(false)->placeholder('Otomatis (EVT-001)'),
                Forms\Components\TextInput::make('name')->label('Nama Event')->required()->maxLength(255),
                Forms\Components\DatePicker::make('start_date')->label('Tanggal Mulai')->required(),
                Forms\Components\DatePicker::make('end_date')->label('Tanggal Selesai')->afterOrEqual('start_date')->required(),
                Forms\Components\TextInput::make('location')->label('Lokasi')->maxLength(255),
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

            Forms\Components\Section::make('Penugasan Tim (Kirim Email Otomatis)')
                ->description('Pilih dari daftar user (email terisi otomatis) atau ketik manual. Email penugasan akan dikirim otomatis saat event disimpan.')
                ->schema([
                    Forms\Components\Repeater::make('assigned_staff')
                        ->label('Daftar Tim Ditugaskan')
                        ->schema([
                            Forms\Components\Select::make('user_id')
                                ->label('Pilih dari Daftar Tim')
                                ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->placeholder('Cari nama tim...')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    if ($state) {
                                        $u = User::find($state);
                                        if ($u) {
                                            $set('name', $u->name);
                                            $set('email', $u->email);
                                        }
                                    }
                                }),
                            Forms\Components\TextInput::make('name')->label('Nama')->required(),
                            Forms\Components\TextInput::make('email')->label('Email Penerima')->email()->required(),
                        ])
                        ->columns(3)
                        ->addActionLabel('Tambah Orang yang Ditugaskan')
                        ->defaultItems(0),
                ]),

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
        ErpEvent::ensureExtraColumns();
        $isSuperAdmin = auth()->user()?->hasRole('super_admin') ?? false;

        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Nama Event')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('start_date')->label('Mulai')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('end_date')->label('Selesai')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('assigned_staff')
                    ->label('Tim Ditugaskan')
                    ->formatStateUsing(function ($state) {
                        if (!is_array($state) || empty($state)) {
                            return '-';
                        }
                        return collect($state)->pluck('name')->filter()->implode(', ') ?: '-';
                    })
                    ->wrap(),
                Tables\Columns\TextColumn::make('linked_event_id')
                    ->label('Register')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Tersinkron' : '-')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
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
                Tables\Actions\Action::make('send_assignment_email')
                    ->label('Kirim Email Tim')
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->visible(fn (ErpEvent $record) => !empty($record->assigned_staff))
                    ->action(function (ErpEvent $record) {
                        $count = $record->sendAssignmentEmails();
                        Notification::make()->title("Email penugasan dijadwalkan ke {$count} penerima.")->success()->send();
                    }),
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
