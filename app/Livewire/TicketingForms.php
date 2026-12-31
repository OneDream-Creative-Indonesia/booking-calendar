<?php

namespace App\Livewire;

use App\Models\Ticketing;
use App\Services\GoogleDriveService;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\PhotoboothTicketMail;

class TicketingForms extends Component implements HasForms
{
    use InteractsWithForms;

    public $isSuccess = false;
    public $isSubmitting = false;
    public $customer_id = null;
    public $queue_number = null;
    public $album_id = null; 
    public $drive_link = null; 

    public $event_id;
    public $event_name = 'Snap Fun Photobooth';
    public $isMultipleEvents = false;
    public $isReceiptActive = true;
    public $isReceiptPhotoActive = true;
    public $isEmailActive = true;
    public $isWaActive = true;
    public $registered_at = null;

    public $nama;
    public $email;
    public $telpon;
    public $jumlah;
    public $cetak;
    public $transaction_type;

    public static function formatTitleCaseName(?string $name): string
    {
        $cleaned = trim((string) preg_replace('/\s+/u', ' ', (string) $name));
        if ($cleaned === '') {
            return '';
        }

        return mb_convert_case(mb_strtolower($cleaned, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    protected function syncEventReceiptSettings($eventId = null): void
    {
        $event = null;
        if ($eventId) {
            $event = DB::table('events')->where('id', $eventId)->first();
        }
        if (!$event) {
            $event = DB::table('events')->where('is_active', true)->orderBy('id', 'desc')->first();
        }

        if ($event) {
            $this->event_name = $event->nama_event ?: 'Snap Fun Photobooth';
            $this->isReceiptActive = property_exists($event, 'is_receipt_active')
                ? (bool) $event->is_receipt_active
                : true;
            $this->isReceiptPhotoActive = $this->isReceiptActive && (
                property_exists($event, 'is_receipt_photo_active')
                    ? (bool) $event->is_receipt_photo_active
                    : true
            );
            $this->isEmailActive = property_exists($event, 'is_email_active')
                ? (bool) $event->is_email_active
                : true;
            $this->isWaActive = property_exists($event, 'is_wa_active')
                ? (bool) $event->is_wa_active
                : true;
        } else {
            $this->event_name = 'Snap Fun Photobooth';
            $this->isReceiptActive = true;
            $this->isReceiptPhotoActive = true;
            $this->isEmailActive = true;
            $this->isWaActive = true;
        }
    }

    public function mount()
    {
        \App\Http\Controllers\PanitiaDashboardController::ensureColumnsExist();
        $activeEvents = DB::table('events')->where('is_active', true)->orderBy('id', 'desc')->get();

        if ($activeEvents->count() > 1) {
            $this->isMultipleEvents = true;
            $this->form->fill();
            $this->syncEventReceiptSettings($activeEvents->first()->id ?? null);
        } else {
            $this->isMultipleEvents = false;
            $this->event_id = $activeEvents->first()->id ?? null;
            $this->form->fill([
                'event_id' => $this->event_id,
            ]);
            $this->syncEventReceiptSettings($this->event_id);
        }
    }

    public function resetForNextCustomer(): void
    {
        $keepEventId = $this->event_id;
        $this->isSuccess = false;
        $this->isSubmitting = false;
        $this->customer_id = null;
        $this->queue_number = null;
        $this->album_id = null;
        $this->drive_link = null;
        $this->registered_at = null;
        $this->nama = null;
        $this->email = null;
        $this->telpon = null;
        $this->jumlah = null;
        $this->cetak = null;
        $this->transaction_type = null;

        $this->resetValidation();
        $this->form->fill([
            'event_id' => $keepEventId,
            'nama' => '',
            'email' => '',
            'telpon' => '',
            'jumlah' => '',
            'cetak' => '',
            'transaction_type' => '',
        ]);
        $this->syncEventReceiptSettings($keepEventId);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            $this->isMultipleEvents 
                ? Select::make('event_id')
                    ->label('Lokasi Event')
                    ->options(function () {
                        return DB::table('events')->where('is_active', true)->pluck('nama_event', 'id');
                    })
                    ->placeholder('Pilih lokasi event saat ini...')
                    ->live()
                    ->afterStateUpdated(fn ($state) => $this->syncEventReceiptSettings($state))
                    ->required()
                : Hidden::make('event_id'),

            TextInput::make('nama')
                ->label('Nama')
                ->placeholder('Masukkan nama lengkap kamu')
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, \Filament\Forms\Set $set) => $set('nama', self::formatTitleCaseName($state)))
                ->dehydrateStateUsing(fn ($state) => self::formatTitleCaseName($state))
                ->required(),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->placeholder('contoh@gmail.com / contoh@icloud.com')
                ->helperText('Hanya menerima email @gmail.com atau @icloud.com')
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, \Filament\Forms\Set $set) => $set('email', strtolower(trim((string) $state))))
                ->dehydrateStateUsing(fn ($state) => strtolower(trim((string) $state)))
                ->regex('/^[a-zA-Z0-9._%+\-]+@(gmail\.com|icloud\.com)$/i')
                ->validationMessages([
                    'regex' => 'Email hanya boleh menggunakan @gmail.com atau @icloud.com.',
                    'email' => 'Format email tidak valid.',
                ])
                ->visible(fn () => (bool) $this->isEmailActive)
                ->required(fn () => (bool) $this->isEmailActive),
            TextInput::make('telpon')
                ->label('Nomor Handphone (WhatsApp)')
                ->numeric()
                ->placeholder('08xx-xxxx-xxxx')
                ->visible(fn () => (bool) $this->isWaActive)
                ->required(fn () => (bool) $this->isWaActive),
            
            Grid::make(2)->schema([
                TextInput::make('jumlah')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->label('Jumlah Orang')
                    ->placeholder('2'),
                TextInput::make('cetak')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->label('Jumlah Cetak')
                    ->placeholder('4'),
            ]),

            Select::make('transaction_type')
                ->options(['tunai' => 'Tunai', 'qris' => 'QRIS'])
                ->placeholder('Pilih metode pembayaran...')
                ->live()
                ->reactive()
                ->afterStateUpdated(fn ($state) => $this->transaction_type = $state)
                ->label('Jenis Pembayaran')
                ->required(),
        ]);
    }

    public function submit()
    {
        if ($this->isSuccess || $this->isSubmitting) {
            return;
        }

        $this->syncEventReceiptSettings($this->event_id);

        $this->nama = self::formatTitleCaseName($this->nama);
        $this->email = $this->isEmailActive ? strtolower(trim((string) $this->email)) : '';
        $this->telpon = $this->isWaActive ? trim((string) $this->telpon) : '';

        $rules = [
            'event_id' => 'nullable',
            'nama' => 'required|string|max:255',
            'email' => $this->isEmailActive
                ? ['required', 'string', 'email', 'max:255', 'regex:/^[a-zA-Z0-9._%+\-]+@(gmail\.com|icloud\.com)$/i']
                : ['nullable', 'string', 'max:255'],
            'telpon' => $this->isWaActive
                ? 'required|string|max:15'
                : 'nullable|string|max:15',
            'jumlah' => 'required|integer|min:0',
            'cetak' => 'required|integer|min:0',
            'transaction_type' => 'required|string|in:tunai,qris',
        ];

        $validate = $this->validate($rules, [
            'email.regex' => 'Email hanya boleh menggunakan @gmail.com atau @icloud.com.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $validate['email'] = $this->isEmailActive ? strtolower(trim((string) ($validate['email'] ?? ''))) : '';
        $validate['telpon'] = $this->isWaActive ? trim((string) ($validate['telpon'] ?? '')) : '';

        $this->isSubmitting = true;

        try {
            if (empty($validate['event_id'])) {
                $activeEvent = DB::table('events')->where('is_active', true)->orderBy('id', 'desc')->first();
                if ($activeEvent) {
                    $validate['event_id'] = $activeEvent->id;
                }
            }

            // Format nama menjadi huruf besar di tiap awal kata (Title Case)
            $validate['nama'] = self::formatTitleCaseName($validate['nama']);
            $validate['email'] = strtolower(trim((string) $validate['email']));

            $newNumber = 'SF001';
            $insertedId = null;

            DB::transaction(function () use (&$newNumber, &$insertedId, $validate) {
                $query = DB::table('ticketings');
                
                if (empty($validate['event_id'])) {
                    $query->whereNull('event_id');
                } else {
                    $query->where('event_id', $validate['event_id']);
                }

                $lastTicket = $query->orderBy('id', 'desc')->lockForUpdate()->first();
                
                if ($lastTicket && $lastTicket->queue_number) {
                    $lastNumber = (int) str_replace('SF', '', $lastTicket->queue_number);
                    $newNumber = 'SF' . str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
                }

                $validate['queue_number'] = $newNumber; 
                $validate['status'] = 'menunggu';
                $validate['created_at'] = now();
                $validate['updated_at'] = now();

                $insertedId = DB::table('ticketings')->insertGetId($validate);
            });

            if ((int) ($validate['cetak'] ?? 0) > 0) {
                \App\Services\InventoryPrintSyncService::syncByScope('event', (int) $validate['cetak']);
            }
            
            $angkaAntrean = (int) str_replace('SF', '', $newNumber);
            $nomorFormat = str_pad($angkaAntrean, 2, '0', STR_PAD_LEFT);
            
            $namaAsli = $validate['nama']; 
            $namaFolderDrive = $nomorFormat . ' ' . $namaAsli;

            $event = null;
            $folderUtamaDriveId = null;
            $groupName = 'Antrean Tanpa Event';

            if (!empty($validate['event_id'])) {
                $event = DB::table('events')->where('id', $validate['event_id'])->first();
                if ($event) {
                    $folderUtamaDriveId = $event->gdrive_folder_id;
                    $groupName = $event->nama_event . ' - ' . $event->tanggal_event;
                }
            }

            if (!$folderUtamaDriveId) {
                $setting = DB::table('settings')->where('key', 'google_upload_folder')->first();
                if ($setting) {
                    $folderUtamaDriveId = json_decode($setting->value, true)['folder_id'] ?? null;
                }
            }

            // Simpan record album terlebih dahulu agar response ke customer instan (< 1 detik)
            $existingAlbum = DB::table('albums')
                ->where('group_name', $groupName)
                ->where('name', $namaFolderDrive)
                ->first();

            if ($existingAlbum) {
                $albumId = $existingAlbum->id;
                DB::table('albums')->where('id', $albumId)->update([
                    'name' => $namaFolderDrive,
                    'phone' => $validate['telpon'],
                    'paket' => 'Photobooth',
                ]);
            } else {
                $albumId = strtoupper(Str::random(6));
                DB::table('albums')->insert([
                    'id' => $albumId,
                    'name' => $namaFolderDrive,
                    'phone' => $validate['telpon'],
                    'paket' => 'Photobooth',
                    'drive_link' => null,
                    'folder_id' => null,
                    'group_name' => $groupName, 
                    'expires_at' => now()->addDays(14)->timestamp,
                    'created_at' => now()->timestamp,
                ]);
            }

            // Set properties komponen untuk langsung tampilkan antrean, QR, dan Receipt
            $this->customer_id = $insertedId;
            $this->queue_number = $newNumber; 
            $this->event_id = $validate['event_id'];
            $this->album_id = $albumId;
            $this->registered_at = now()->format('d/m/Y H:i');
            $this->syncEventReceiptSettings($validate['event_id']);
            
            // Buat URL Galeri
            $baseUrl = config('services.snaplink.url') ?: 'https://send.snapfunstudio.id';
            $galleryUrl = rtrim($baseUrl, '/') . '/gallery/' . $albumId;
            $this->drive_link = $galleryUrl;

            $customerEmail = $validate['email'];
            $customerName = $validate['nama'];

            // Jalankan pembuatan folder Google Drive & pengiriman email SETELAH response dikirim ke browser
            dispatch(function () use ($namaFolderDrive, $folderUtamaDriveId, $albumId, $customerEmail, $customerName, $newNumber, $galleryUrl) {
                try {
                    $driveData = self::createDriveFolderStatic($namaFolderDrive, $folderUtamaDriveId);
                    $childFolderId = $driveData['id'] ?? null;
                    $driveLink = $childFolderId
                        ? ('https://drive.google.com/drive/folders/' . $childFolderId)
                        : ($driveData['webViewLink'] ?? null);

                    if ($childFolderId || $driveLink) {
                        DB::table('albums')->where('id', $albumId)->update([
                            'folder_id' => $childFolderId,
                            'drive_link' => $driveLink,
                        ]);
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Gagal membuat folder GDrive (afterResponse): ' . $e->getMessage());
                }

                if (!empty($customerEmail) && filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $emailData = [
                            'nama' => $customerName,
                            'queue_number' => $newNumber,
                            'album_id' => $albumId,
                            'drive_link' => $galleryUrl,
                        ];

                        Mail::to($customerEmail)->send(new PhotoboothTicketMail($emailData));
                    } catch (\Throwable $e) {
                        \Log::warning('Gagal kirim email tiket photobooth (afterResponse): ' . $e->getMessage());
                    }
                }
            })->afterResponse();

            $this->isSuccess = true;
        } finally {
            $this->isSubmitting = false;
        }
    }

    public static function createDriveFolderPublic($folderName, $parentFolderId)
    {
        return self::createDriveFolderStatic($folderName, $parentFolderId);
    }

    private static function createDriveFolderStatic($folderName, $parentFolderId)
    {
        try {
            $drive = app(GoogleDriveService::class);
            $accessToken = $drive->getValidAccessToken();

            if (!$accessToken) {
                return null;
            }

            if ($parentFolderId) {
                $escapedName = addslashes($folderName);
                $checkQuery = "mimeType='application/vnd.google-apps.folder' and name='{$escapedName}' and '{$parentFolderId}' in parents and trashed=false";
                
                $checkResponse = Http::connectTimeout(4)->timeout(8)->withToken($accessToken)
                    ->get('https://www.googleapis.com/drive/v3/files', [
                        'q' => $checkQuery,
                        'fields' => 'files(id, name, webViewLink)',
                    ]);

                if ($checkResponse->successful() && !empty($checkResponse->json()['files'])) {
                    return $checkResponse->json()['files'][0];
                }
            }

            $response = Http::connectTimeout(4)->timeout(8)->withToken($accessToken)
                ->post('https://www.googleapis.com/drive/v3/files?fields=id,name,webViewLink', [
                    'name' => $folderName,
                    'mimeType' => 'application/vnd.google-apps.folder',
                    'parents' => $parentFolderId ? [$parentFolderId] : []
                ]);

            if ($response->successful()) {
                return $response->json(); 
            }
            
            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function checkQueueStatus()
    {
        if (!$this->customer_id) {
            return null;
        }

        $myTicket = DB::table('ticketings')->where('id', $this->customer_id)->first();
        if (!$myTicket) {
            return ['peopleAhead' => 0, 'isCalled' => false];
        }

        $query = DB::table('ticketings')
            ->where('status', 'menunggu')
            ->where('id', '<', $this->customer_id);

        if ($this->event_id) {
            $query->where('event_id', $this->event_id);
        } else {
            $query->whereNull('event_id');
        }

        $peopleAhead = $query->count();

        return [
            'peopleAhead' => $peopleAhead,
            'isCalled' => $myTicket->status !== 'menunggu', 
        ];
    }
    
    public function render()
    {
        return view('livewire.ticketing-forms');
    }
}