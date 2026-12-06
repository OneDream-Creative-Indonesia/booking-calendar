<?php

namespace App\Filament\Resources;

use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Tables;
use App\Models\Package;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\BlockedDate;
use Filament\Resources\Resource;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\BlockedDaysResource\Pages;
use App\Filament\Resources\BlockedDaysResource\RelationManagers;


class BlockedDaysResource extends Resource
{
    protected static ?string $model = BlockedDate::class;

    protected static ?string $navigationIcon = 'heroicon-o-x-mark';
    protected static ?string $navigationLabel = 'Studios Unavailable';
    protected static ?string $pluralModelLabel = 'Studios Unavailable';
    protected static ?string $navigationGroup = 'Operational';
    protected static ?int $navigationSort = 3;
    public static function form(Form $form): Form
    {
        BlockedDate::ensureExtraColumns();

        return $form
            ->schema([
                Section::make('Tandai Studio Tidak Tersedia')
                    ->schema([
                        Toggle::make('is_full_day')
                            ->label('Gunakan Rentang Tanggal (Seharian Tidak Tersedia)')
                            ->helperText('Aktifkan jika ingin memblokir beberapa hari sekaligus. Jika aktif, studio otomatis tidak tersedia seharian penuh pada rentang tanggal tersebut.')
                            ->live()
                            ->default(false)
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($state) {
                                    $set('start_time', '00:00');
                                    $set('end_time', '23:59');
                                } else {
                                    $set('end_date', null);
                                }
                            }),

                        DatePicker::make('date')
                            ->label(fn (Get $get): string => $get('is_full_day') ? 'Tanggal Mulai' : 'Tanggal')
                            ->required()
                            ->live(),

                        DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->visible(fn (Get $get): bool => (bool) $get('is_full_day'))
                            ->required(fn (Get $get): bool => (bool) $get('is_full_day'))
                            ->minDate(fn (Get $get) => $get('date'))
                            ->afterOrEqual('date')
                            ->helperText('Studio akan tidak tersedia seharian dari Tanggal Mulai sampai Tanggal Selesai (inklusif).'),

                        TimePicker::make('start_time')
                            ->label('Mulai')
                            ->seconds(false)
                            ->visible(fn (Get $get): bool => !$get('is_full_day'))
                            ->required(fn (Get $get): bool => !$get('is_full_day'))
                            ->dehydrateStateUsing(fn ($state, Get $get) => $get('is_full_day') ? '00:00:00' : $state),

                        TimePicker::make('end_time')
                            ->label('Selesai')
                            ->seconds(false)
                            ->visible(fn (Get $get): bool => !$get('is_full_day'))
                            ->required(fn (Get $get): bool => !$get('is_full_day'))
                            ->dehydrateStateUsing(fn ($state, Get $get) => $get('is_full_day') ? '23:59:59' : $state),

                        Checkbox::make('select_all_packages')
                            ->label('Pilih Semua Paket')
                            ->live()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Checkbox $component, ?BlockedDate $record) {
                                if (!$record) {
                                    return;
                                }
                                $allIds = Package::pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
                                $raw = $record->package_ids;
                                if (is_string($raw) && str_starts_with($raw, '[')) {
                                    $raw = json_decode($raw, true) ?: [];
                                }
                                $selected = collect((array) $raw)->map(fn ($id) => (int) $id)->sort()->values()->all();
                                $component->state(!empty($allIds) && empty(array_diff($allIds, $selected)));
                            })
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($state) {
                                    $set('package_ids', Package::pluck('id')->map(fn ($id) => (string) $id)->all());
                                } else {
                                    $set('package_ids', []);
                                }
                            }),

                        CheckboxList::make('package_ids')
                            ->label('Paket yang Diblokir')
                            ->options(fn () => Package::orderBy('id')->pluck('title', 'id')->mapWithKeys(fn ($title, $id) => [(string) $id => $title])->all())
                            ->columns(2)
                            ->required()
                            ->live()
                            ->afterStateHydrated(function (CheckboxList $component, $state) {
                                if (is_string($state) && str_starts_with($state, '[')) {
                                    $state = json_decode($state, true) ?: [];
                                }
                                $component->state(collect((array) $state)->map(fn ($id) => (string) $id)->values()->all());
                            })
                            ->afterStateUpdated(function ($state, Set $set) {
                                $allIds = Package::pluck('id')->map(fn ($id) => (string) $id)->all();
                                $selected = collect((array) $state)->map(fn ($id) => (string) $id)->all();
                                $set('select_all_packages', !empty($allIds) && empty(array_diff($allIds, $selected)));
                            }),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        BlockedDate::ensureExtraColumns();

        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->sortable()
                    ->searchable()
                    ->formatStateUsing(function ($state, BlockedDate $record) {
                        $start = Carbon::parse($state)->translatedFormat('d F Y');
                        if (!empty($record->end_date) && $record->end_date !== $state) {
                            $end = Carbon::parse($record->end_date)->translatedFormat('d F Y');
                            return "{$start} – {$end}";
                        }
                        return $start;
                    }),

                TextColumn::make('start_time')
                    ->label('Mulai')
                    ->formatStateUsing(function ($state, BlockedDate $record) {
                        if ($record->is_full_day || !empty($record->end_date) || !$state) {
                            return 'Seharian';
                        }
                        return Carbon::parse($state)->format('H:i');
                    })
                    ->badge(fn (BlockedDate $record) => (bool) ($record->is_full_day || !empty($record->end_date)))
                    ->color(fn (BlockedDate $record) => ($record->is_full_day || !empty($record->end_date)) ? 'danger' : null),

                TextColumn::make('end_time')
                    ->label('Selesai')
                    ->formatStateUsing(function ($state, BlockedDate $record) {
                        if ($record->is_full_day || !empty($record->end_date) || !$state) {
                            return 'Seharian';
                        }
                        return Carbon::parse($state)->format('H:i');
                    })
                    ->badge(fn (BlockedDate $record) => (bool) ($record->is_full_day || !empty($record->end_date)))
                    ->color(fn (BlockedDate $record) => ($record->is_full_day || !empty($record->end_date)) ? 'danger' : null),

                TextColumn::make('package_ids')
                    ->label('Paket')
                    ->formatStateUsing(function ($state) {
                        if (!$state) return '-';

                        if (is_string($state) && str_starts_with($state, '[')) {
                            $ids = json_decode($state, true) ?: [];
                        } else {
                            $ids = (array) $state;
                        }

                        $allCount = Package::count();
                        $ids = array_values(array_unique(array_map('intval', $ids)));
                        if ($allCount > 0 && count($ids) >= $allCount) {
                            return "Semua Paket ({$allCount} paket)";
                        }

                        return Package::whereIn('id', $ids)->pluck('title')->implode(', ');
                    }),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlockedDays::route('/'),
            'create' => Pages\CreateBlockedDays::route('/create'),
            'edit' => Pages\EditBlockedDays::route('/{record}/edit'),
        ];
    }
}
