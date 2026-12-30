<?php

namespace App\Filament\Pages;

use App\Mail\NewBookingNotificationMail;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BookingNotificationSettings extends Page implements HasForms
{
    use InteractsWithForms;

    public const SETTINGS_KEY = 'booking_notification_emails';

    protected static ?string $navigationIcon = 'heroicon-o-envelope';
    protected static ?string $navigationGroup = 'Studio';
    protected static ?string $navigationLabel = 'Notifikasi Email Booking';
    protected static ?string $title = 'Pengaturan Email Notifikasi Booking Studio';
    protected static ?int $navigationSort = 5;
    protected static string $view = 'filament.pages.booking-notification-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        return $user->hasRole('super_admin') || $user->can('update_booking');
    }

    public static function getConfig(): array
    {
        try {
            $row = DB::table('settings')->where('key', self::SETTINGS_KEY)->first();
            $parsed = $row ? json_decode((string) $row->value, true) : null;
            if (is_array($parsed)) {
                $emails = array_values(array_unique(array_filter(
                    array_map(fn ($e) => strtolower(trim((string) $e)), (array) ($parsed['emails'] ?? [])),
                    fn ($e) => $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)
                )));

                return [
                    'enabled' => (bool) ($parsed['enabled'] ?? false),
                    'emails' => $emails,
                ];
            }
        } catch (\Throwable $e) {
            // Ignore if settings table not ready
        }

        return [
            'enabled' => false,
            'emails' => [],
        ];
    }

    public function mount(): void
    {
        $config = self::getConfig();
        $this->form->fill([
            'enabled' => $config['enabled'],
            'emails' => $config['emails'],
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Notifikasi Booking Studio Masuk')
                    ->description('Setiap ada booking studio baru (bukan registrasi photobooth), sistem akan otomatis mengirim email detail booking ke seluruh alamat email di bawah ini.')
                    ->schema([
                        Forms\Components\Toggle::make('enabled')
                            ->label('Aktifkan Notifikasi Email Otomatis')
                            ->default(false)
                            ->helperText('Jika dimatikan, tidak ada email notifikasi booking masuk yang dikirim.'),

                        Forms\Components\TagsInput::make('emails')
                            ->label('Daftar Email Penerima')
                            ->placeholder('Ketik email lalu tekan Enter (bisa lebih dari satu)')
                            ->helperText('Contoh: aditseptian189@gmail.com, admin@snapfunstudio.id')
                            ->nestedRecursiveRules(['email']),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $enabled = (bool) ($state['enabled'] ?? false);
        $emails = array_values(array_unique(array_filter(
            array_map(fn ($e) => strtolower(trim((string) $e)), (array) ($state['emails'] ?? [])),
            fn ($e) => $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)
        )));

        DB::table('settings')->updateOrInsert(
            ['key' => self::SETTINGS_KEY],
            ['value' => json_encode(['enabled' => $enabled, 'emails' => $emails])]
        );

        $this->form->fill([
            'enabled' => $enabled,
            'emails' => $emails,
        ]);

        Notification::make()
            ->title('Pengaturan notifikasi email booking berhasil disimpan!')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_email')
                ->label('Kirim Email Test')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->action(function () {
                    $config = self::getConfig();
                    if (empty($config['emails'])) {
                        Notification::make()
                            ->title('Simpan minimal 1 alamat email penerima terlebih dahulu.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $sample = Booking::with(['package', 'background', 'voucher'])->latest('id')->first();
                    if (!$sample) {
                        $sample = new Booking([
                            'name' => 'Contoh Customer Test',
                            'whatsapp' => '081234567890',
                            'email' => 'test@gmail.com',
                            'people_count' => 2,
                            'date' => now()->toDateString(),
                            'time' => '14:00:00',
                            'price' => 60000,
                            'status' => 'pending',
                            'confirmation' => true,
                        ]);
                    }

                    try {
                        Mail::to($config['emails'])->send(new NewBookingNotificationMail($sample, true));

                        Notification::make()
                            ->title('Email test berhasil dikirim!')
                            ->body('Terkirim ke: ' . implode(', ', $config['emails']))
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal mengirim email test')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
