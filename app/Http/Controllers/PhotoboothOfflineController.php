<?php

namespace App\Http\Controllers;

use App\Livewire\TicketingForms;
use App\Mail\PhotoboothTicketMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PhotoboothOfflineController extends Controller
{
    public static function ensureColumnsExist(): void
    {
        try {
            if (Cache::get('photobooth_offline_cols_v1')) {
                return;
            }
            if (Schema::hasTable('ticketings') && !Schema::hasColumn('ticketings', 'client_uid')) {
                Schema::table('ticketings', function ($table) {
                    $table->string('client_uid', 64)->nullable()->index();
                });
            }
            Cache::forever('photobooth_offline_cols_v1', true);
        } catch (\Throwable $e) {
            // Ignore if DB is temporarily unavailable
        }
    }

    public function bootstrap()
    {
        PanitiaDashboardController::ensureColumnsExist();
        self::ensureColumnsExist();

        $events = DB::table('events')
            ->where('is_active', true)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($e) {
                $lastTicket = DB::table('ticketings')
                    ->where('event_id', $e->id)
                    ->orderBy('id', 'desc')
                    ->first(['queue_number']);
                $lastNum = $lastTicket && $lastTicket->queue_number
                    ? (int) preg_replace('/\D+/', '', (string) $lastTicket->queue_number)
                    : 0;

                return [
                    'id' => (int) $e->id,
                    'nama_event' => (string) ($e->nama_event ?? 'Snap Fun Photobooth'),
                    'tanggal_event' => (string) ($e->tanggal_event ?? ''),
                    'is_receipt_active' => property_exists($e, 'is_receipt_active') ? (bool) $e->is_receipt_active : true,
                    'is_receipt_photo_active' => property_exists($e, 'is_receipt_photo_active') ? (bool) $e->is_receipt_photo_active : true,
                    'is_email_active' => property_exists($e, 'is_email_active') ? (bool) $e->is_email_active : true,
                    'is_wa_active' => property_exists($e, 'is_wa_active') ? (bool) $e->is_wa_active : true,
                    'last_queue_num' => $lastNum,
                ];
            })
            ->values();

        $baseUrl = rtrim(config('services.snaplink.url') ?: 'https://send.snapfunstudio.id', '/');

        return response()->json([
            'ok' => true,
            'snaplink_base' => $baseUrl,
            'events' => $events,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function sync(Request $request)
    {
        PanitiaDashboardController::ensureColumnsExist();
        self::ensureColumnsExist();

        $records = $request->input('records', []);
        if (!is_array($records) || empty($records)) {
            return response()->json(['ok' => true, 'synced' => [], 'failed' => []]);
        }

        $baseUrl = rtrim(config('services.snaplink.url') ?: 'https://send.snapfunstudio.id', '/');
        $synced = [];
        $failed = [];
        $postTasks = [];

        $hasBgChoiceColumn = Schema::hasColumn('ticketings', 'bg_choice');
        $hasAlbumsTable = Schema::hasTable('albums');

        foreach ($records as $raw) {
            $clientUid = trim((string) ($raw['client_uid'] ?? ''));
            if ($clientUid === '') {
                continue;
            }

            try {
                // Idempotency: jika client_uid sudah pernah masuk, langsung anggap sukses
                $existing = DB::table('ticketings')->where('client_uid', $clientUid)->first();
                if ($existing) {
                    $synced[] = [
                        'client_uid' => $clientUid,
                        'id' => (int) $existing->id,
                        'queue_number' => (string) $existing->queue_number,
                        'album_id' => strtoupper(trim((string) ($raw['album_id'] ?? ''))),
                        'duplicate' => true,
                    ];
                    continue;
                }

                $eventId = !empty($raw['event_id']) ? (int) $raw['event_id'] : null;
                if (!$eventId) {
                    $activeEvent = DB::table('events')->where('is_active', true)->orderBy('id', 'desc')->first();
                    $eventId = $activeEvent ? (int) $activeEvent->id : null;
                }

                $nama = TicketingForms::formatTitleCaseName((string) ($raw['nama'] ?? ''));
                if ($nama === '') {
                    $failed[] = ['client_uid' => $clientUid, 'error' => 'Nama kosong'];
                    continue;
                }

                $email = strtolower(trim((string) ($raw['email'] ?? '')));
                $telpon = trim((string) ($raw['telpon'] ?? ''));
                $jumlah = max(0, (int) ($raw['jumlah'] ?? 1));
                $cetak = max(0, (int) ($raw['cetak'] ?? 1));
                $additional = max(0, (int) ($raw['additional'] ?? 0));
                $bgChoice = isset($raw['bg_choice']) && in_array((int) $raw['bg_choice'], [1, 2], true) ? (int) $raw['bg_choice'] : null;
                $isFoto = !empty($raw['is_foto']) ? 1 : 0;
                $isPrint = !empty($raw['is_print']) ? 1 : 0;
                $txType = in_array(strtolower((string) ($raw['transaction_type'] ?? 'tunai')), ['tunai', 'qris'], true)
                    ? strtolower((string) ($raw['transaction_type'] ?? 'tunai'))
                    : 'tunai';

                // Pertahankan album_id yang sudah dibuat offline agar QR Code di struk tetap valid!
                $albumId = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($raw['album_id'] ?? '')));
                if (strlen($albumId) < 4) {
                    $albumId = strtoupper(Str::random(6));
                }
                $albumId = substr($albumId, 0, 12);

                $createdAt = now();
                if (!empty($raw['created_at'])) {
                    try {
                        $createdAt = \Carbon\Carbon::parse($raw['created_at']);
                    } catch (\Throwable $e) {
                        $createdAt = now();
                    }
                }

                $assignedQueue = null;
                $insertedId = null;
                $preferredQueue = strtoupper(trim((string) ($raw['queue_number'] ?? '')));

                DB::transaction(function () use (
                    &$assignedQueue,
                    &$insertedId,
                    $preferredQueue,
                    $eventId,
                    $nama,
                    $email,
                    $telpon,
                    $jumlah,
                    $cetak,
                    $additional,
                    $bgChoice,
                    $isFoto,
                    $isPrint,
                    $txType,
                    $hasBgChoiceColumn,
                    $clientUid,
                    $createdAt
                ) {
                    if ($eventId) {
                        // Lock parent event row so concurrent first-ticket inserts cannot collide on SF001
                        DB::table('events')->where('id', $eventId)->lockForUpdate()->first(['id']);
                    }

                    $q = DB::table('ticketings');
                    if ($eventId) {
                        $q->where('event_id', $eventId);
                    } else {
                        $q->whereNull('event_id');
                    }

                    // Jika nomor antrean offline belum dipakai di event tersebut, pertahankan agar cocok dengan struk!
                    $usePreferred = false;
                    if ($preferredQueue !== '' && preg_match('/^SF\d+$/', $preferredQueue)) {
                        $taken = (clone $q)->where('queue_number', $preferredQueue)->exists();
                        if (!$taken) {
                            $usePreferred = true;
                        }
                    }

                    if ($usePreferred) {
                        $assignedQueue = $preferredQueue;
                    } else {
                        $lastTicket = (clone $q)->orderBy('id', 'desc')->lockForUpdate()->first();
                        $lastNum = ($lastTicket && $lastTicket->queue_number)
                            ? (int) preg_replace('/\D+/', '', (string) $lastTicket->queue_number)
                            : 0;
                        $assignedQueue = 'SF' . str_pad((string) ($lastNum + 1), 3, '0', STR_PAD_LEFT);
                    }

                    $data = [
                        'event_id' => $eventId,
                        'nama' => $nama,
                        'email' => $email,
                        'telpon' => $telpon,
                        'jumlah' => $jumlah,
                        'cetak' => $cetak,
                        'additional' => $additional,
                        'transaction_type' => $txType,
                        'queue_number' => $assignedQueue,
                        'status' => 'menunggu',
                        'is_foto' => $isFoto,
                        'is_print' => $isPrint,
                        'client_uid' => $clientUid,
                        'created_at' => $createdAt,
                        'updated_at' => now(),
                    ];

                    if ($hasBgChoiceColumn) {
                        $data['bg_choice'] = $bgChoice;
                    }

                    $insertedId = DB::table('ticketings')->insertGetId($data);
                });

                if ($cetak > 0) {
                    \App\Services\InventoryPrintSyncService::syncByScope('event', $cetak);
                }

                // Pastikan record album tersimpan dengan album_id yang sama persis seperti di QR Code offline
                $angkaAntrean = (int) preg_replace('/\D+/', '', (string) $assignedQueue);
                $nomorFormat = str_pad((string) $angkaAntrean, 2, '0', STR_PAD_LEFT);
                $namaFolderDrive = $nomorFormat . ' ' . $nama;

                $folderUtamaDriveId = null;
                $groupName = 'Antrean Tanpa Event';
                if ($eventId) {
                    $event = DB::table('events')->where('id', $eventId)->first();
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

                if ($hasAlbumsTable) {
                    $existingAlbum = DB::table('albums')->where('id', $albumId)->first();
                    if (!$existingAlbum) {
                        DB::table('albums')->insert([
                            'id' => $albumId,
                            'name' => $namaFolderDrive,
                            'phone' => $telpon,
                            'paket' => 'Photobooth',
                            'drive_link' => null,
                            'folder_id' => null,
                            'group_name' => $groupName,
                            'expires_at' => now()->addDays(14)->timestamp,
                            'created_at' => $createdAt->timestamp,
                        ]);
                    }
                }

                $galleryUrl = $baseUrl . '/gallery/' . $albumId;
                $postTasks[] = [
                    'namaFolderDrive' => $namaFolderDrive,
                    'folderUtamaDriveId' => $folderUtamaDriveId,
                    'albumId' => $albumId,
                    'email' => $email,
                    'nama' => $nama,
                    'queueNumber' => $assignedQueue,
                    'galleryUrl' => $galleryUrl,
                ];

                $synced[] = [
                    'client_uid' => $clientUid,
                    'id' => (int) $insertedId,
                    'queue_number' => $assignedQueue,
                    'album_id' => $albumId,
                    'gallery_url' => $galleryUrl,
                ];
            } catch (\Throwable $e) {
                $failed[] = [
                    'client_uid' => $clientUid,
                    'error' => $e->getMessage(),
                ];
            }
        }

        // Jalankan pembuatan folder Google Drive & pengiriman email setelah response JSON dikirim
        if (!empty($postTasks)) {
            dispatch(function () use ($postTasks) {
                foreach ($postTasks as $task) {
                    try {
                        $driveData = TicketingForms::createDriveFolderPublic($task['namaFolderDrive'], $task['folderUtamaDriveId']);
                        $childFolderId = $driveData['id'] ?? null;
                        $driveLink = $childFolderId
                            ? ('https://drive.google.com/drive/folders/' . $childFolderId)
                            : ($driveData['webViewLink'] ?? null);

                        if (($childFolderId || $driveLink) && Schema::hasTable('albums')) {
                            DB::table('albums')->where('id', $task['albumId'])->update([
                                'folder_id' => $childFolderId,
                                'drive_link' => $driveLink,
                            ]);
                        }
                    } catch (\Throwable $e) {
                        \Log::warning('Offline sync GDrive error: ' . $e->getMessage());
                    }

                    if (!empty($task['email']) && filter_var($task['email'], FILTER_VALIDATE_EMAIL)) {
                        try {
                            Mail::to($task['email'])->send(new PhotoboothTicketMail([
                                'nama' => $task['nama'],
                                'queue_number' => $task['queueNumber'],
                                'album_id' => $task['albumId'],
                                'drive_link' => $task['galleryUrl'],
                            ]));
                        } catch (\Throwable $e) {
                            \Log::warning('Offline sync Email error: ' . $e->getMessage());
                        }
                    }
                }
            })->afterResponse();
        }

        return response()->json([
            'ok' => true,
            'synced' => $synced,
            'failed' => $failed,
        ]);
    }
}
