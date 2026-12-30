<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErpCalendarActivityResource\Pages;
use App\Models\ErpCalendarActivity;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ErpCalendarActivityResource extends Resource
{
    protected static ?string $model = ErpCalendarActivity::class;
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'Aktivitas Internal';
    protected static ?string $pluralModelLabel = 'Aktivitas Internal';
    protected static ?string $modelLabel = 'Aktivitas';
    protected static ?string $navigationGroup = 'ERP';
    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->hasRole('super_admin') || !$user->hasRole('event_viewer'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')->label('Kode')->disabled()->dehydrated(false)->placeholder('Otomatis (ACT-001)'),
            Forms\Components\TextInput::make('title')->label('Judul Aktivitas')->required()->maxLength(255),
            Forms\Components\DatePicker::make('activity_date')->label('Tanggal')->required(),
            Forms\Components\Select::make('repeat_type')
                ->label('Pengulangan')
                ->options([
                    'none' => 'Sekali Saja',
                    'daily' => 'Harian',
                    'weekly' => 'Mingguan',
                    'monthly' => 'Bulanan',
                    'yearly' => 'Tahunan',
                ])
                ->default('none')
                ->required(),
            Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('activity_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable(),
                Tables\Columns\TextColumn::make('title')->label('Aktivitas')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('activity_date')->label('Tanggal')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('repeat_type')->label('Pengulangan')->badge(),
                Tables\Columns\TextColumn::make('created_by')->label('Dibuat Oleh')->default('-'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErpCalendarActivities::route('/'),
        ];
    }
}
