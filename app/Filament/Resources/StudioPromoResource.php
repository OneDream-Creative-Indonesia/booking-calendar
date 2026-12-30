<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StudioPromoResource\Pages;
use App\Models\StudioPromo;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StudioPromoResource extends Resource
{
    protected static ?string $model = StudioPromo::class;
    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'Info Promo';
    protected static ?string $pluralModelLabel = 'Info Promo Studio';
    protected static ?string $modelLabel = 'Promo Studio';
    protected static ?string $navigationGroup = 'Studio';
    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canView($record): bool
    {
        return auth()->check();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Form $form): Form
    {
        StudioPromo::ensureTableExists();

        return $form->schema([
            Forms\Components\Section::make('Informasi Utama Promo')->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Nama / Judul Promo')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('promo_code')
                    ->label('Kode Promo (Opsional)')
                    ->placeholder('Contoh: HEMAT20')
                    ->maxLength(100),
                Forms\Components\DatePicker::make('start_date')
                    ->label('Mulai Berlaku'),
                Forms\Components\DatePicker::make('end_date')
                    ->label('Berakhir Pada')
                    ->afterOrEqual('start_date'),
                Forms\Components\Select::make('discount_type')
                    ->label('Jenis Potongan')
                    ->options([
                        'percent' => 'Persen (%)',
                        'nominal' => 'Nominal (Rp)',
                    ])
                    ->default('percent')
                    ->required()
                    ->live(),
                Forms\Components\TextInput::make('discount_value')
                    ->label(fn (Get $get) => $get('discount_type') === 'nominal' ? 'Besar Potongan (Rp)' : 'Besar Potongan (%)')
                    ->numeric()
                    ->minValue(0)
                    ->prefix(fn (Get $get) => $get('discount_type') === 'nominal' ? 'Rp' : null)
                    ->suffix(fn (Get $get) => $get('discount_type') === 'percent' ? '%' : null)
                    ->default(0)
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Promo Aktif')
                    ->default(true)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('info')
                    ->label('Info & Penjelasan Promo')
                    ->rows(3)
                    ->placeholder('Jelaskan ringkas promo ini berlaku untuk apa saja...')
                    ->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Ketentuan & Cara Menghitung')->schema([
                Forms\Components\Textarea::make('terms')
                    ->label('Syarat & Ketentuan')
                    ->rows(4)
                    ->placeholder("Contoh:\n- Hanya berlaku weekday\n- Tidak dapat digabung dengan promo lain")
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('calculation_guide')
                    ->label('Cara Menghitung Potongan')
                    ->rows(4)
                    ->placeholder("Contoh:\nHarga paket Rp60.000 - diskon 20% (Rp12.000) = Rp48.000\nBiaya tambah orang dihitung normal / ikut diskon sesuai ketentuan.")
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Detail Promo')->schema([
                Infolists\Components\TextEntry::make('title')->label('Nama Promo'),
                Infolists\Components\TextEntry::make('promo_code')->label('Kode Promo')->placeholder('-')->copyable(),
                Infolists\Components\TextEntry::make('period_label')->label('Periode Berlangsung'),
                Infolists\Components\TextEntry::make('formatted_discount')->label('Besar Potongan')->badge()->color('success'),
                Infolists\Components\TextEntry::make('runtime_status')->label('Status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Aktif' => 'success',
                        'Akan Datang' => 'info',
                        'Berakhir' => 'warning',
                        default => 'gray',
                    }),
                Infolists\Components\TextEntry::make('info')->label('Info Promo')->placeholder('-')->columnSpanFull(),
            ])->columns(2),

            Infolists\Components\Section::make('Ketentuan & Cara Menghitung')->schema([
                Infolists\Components\TextEntry::make('terms')->label('Syarat & Ketentuan')->placeholder('-')->markdown()->columnSpanFull(),
                Infolists\Components\TextEntry::make('calculation_guide')->label('Cara Menghitung')->placeholder('-')->markdown()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        StudioPromo::ensureTableExists();

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Nama Promo')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('promo_code')
                    ->label('Kode')
                    ->placeholder('-')
                    ->copyable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('formatted_discount')
                    ->label('Potongan')
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('period_label')
                    ->label('Periode Promo'),
                Tables\Columns\TextColumn::make('runtime_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Aktif' => 'success',
                        'Akan Datang' => 'info',
                        'Berakhir' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Lihat Detail'),
                Tables\Actions\EditAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
            ])
            ->emptyStateHeading('Belum ada info promo');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStudioPromos::route('/'),
        ];
    }
}
