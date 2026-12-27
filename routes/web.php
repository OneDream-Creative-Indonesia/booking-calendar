<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\{
    BookingController,
    VoucherController,
    PackageController,
    SocialiteController,
    GoogleCalendarController,
    OperationalHourController,
    BookingExportController,
    PhotoGridController,
    KeychainController,
    PhotoOrderController,
    FrameController,
    TickettingReport,
    FrameSettingController,
    AdminFrameController,
    PhotoLinkController,
    GoogleDriveAuthController,
    PanitiaDashboardController,
};
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

Route::prefix('gdrive')->group(function () {
    Route::get('/connect', [GoogleDriveAuthController::class, 'connect'])->name('gdrive.connect');
    Route::get('/callback', [GoogleDriveAuthController::class, 'callback'])->name('gdrive.callback');
    Route::get('/select-folder', [GoogleDriveAuthController::class, 'selectFolder'])->name('gdrive.select-folder');
    Route::post('/select-folder', [GoogleDriveAuthController::class, 'saveFolder'])->name('gdrive.save-folder');
});
// =====================================================
// 🧍 ROUTES: PUBLIC BOOKING PAGE
// =====================================================

use App\Http\Controllers\SiteController;
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/tentang', [SiteController::class, 'about'])->name('site.about');
Route::get('/produk/snap-fun-studio', [SiteController::class, 'studio'])->name('site.studio');
Route::get('/produk/snap-fun-booth', [SiteController::class, 'booth'])->name('site.booth');
Route::get('/produk/snap-fun-express', [SiteController::class, 'express'])->name('site.express');
Route::get('/sirkel', [SiteController::class, 'sirkel'])->name('site.sirkel');
Route::post('/sirkel', [SiteController::class, 'sirkelStore'])->middleware('throttle:6,1')->name('site.sirkel.store');
Route::post('/custom-frame-register', [SiteController::class, 'customFrameStore'])->middleware('throttle:10,1')->name('site.custom-frame.store');
Route::get('/kontak', [SiteController::class, 'contact'])->name('site.contact');
Route::get('/booking', [BookingController::class, 'home']); // Custom frontend booking view
Route::get('/grid', function() {
     return view('qrcode');
    });

route::get('/photo-grids', [PhotoGridController::class, 'index']);
route::get('/keychains', [KeychainController::class, 'index']);
route::post('/photo-orders', [PhotoOrderController::class, 'store']);
// Paket & Booking
Route::get('/packages', [PackageController::class, 'index']);
Route::post('/api/submit-booking', [BookingController::class, 'submitBooking']);
Route::get('/booked-times/{date}', [BookingController::class, 'getBookedTimes']);

// Voucher

Route::get('/get-voucher', [VoucherController::class, 'getVoucher']);
Route::get('/check-voucher', [VoucherController::class, 'checkVoucher']);

// Background
Route::get('/api/backgrounds', [BookingController::class, 'getBackgrounds']);

// Operasional
Route::get('/operational-hours', [OperationalHourController::class, 'getOperationalHours']);
Route::get('/jam-tutup', [OperationalHourController::class, 'closedDays']);
Route::get('/api/time-slots', [OperationalHourController::class, 'getTimeSlots']);
Route::get('/blocked-dates', [OperationalHourController::class, 'blockedTimes']);
// ------------------------------
// ROUTE UNTUK AUTH SOCIALITE
// ------------------------------
Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])->name('socialite.redirect');
Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])->name('socialite.callback');


Route::get('/admin/google/connect', [GoogleCalendarController::class, 'redirectToGoogle'])->name('google.connect');
Route::get('/google/callback', [GoogleCalendarController::class, 'handleGoogleCallback'])->name('google.callback');


Route::get('/export-bookings', [BookingExportController::class, 'exportCsv'])->name('export.bookings');
Route::post('/logout', function () {
    Auth::logout();
    return redirect('/');
})->name('logout');

Route::get('/api/frames', [FrameController::class, 'index']);
Route::get('/ticketing/export', [TickettingReport::class, 'exportCsv'])->name('ticketings_reports.export');

Route::get('/photobooth', \App\Livewire\TicketingForms::class)->name('ticketing-forms');
Route::get('/api/photobooth/offline-bootstrap', [\App\Http\Controllers\PhotoboothOfflineController::class, 'bootstrap'])->name('photobooth.offline.bootstrap');
Route::post('/api/photobooth/sync', [\App\Http\Controllers\PhotoboothOfflineController::class, 'sync'])->name('photobooth.offline.sync');

Route::get('/edit', function() {
     return view('edit');
    });
    
Route::get('/api/antrian/get_queue/{slug?}', function($slug = null) {
    try {
        // Cari event berdasarkan slug
        $event = null;
        if ($slug) {
            $event = DB::table('events')->where('slug', $slug)->first();
        } else {
            // Kalau nggak ada slug, ambil event yang aktif
            $event = DB::table('events')->where('is_active', 1)->first();
        }

        $eventId = $event ? $event->id : null;

        // Ambil antrean khusus untuk event tersebut
        $queueQuery = DB::table('ticketings')
            ->where(function ($query) {
                $query->where('status', 'menunggu')
                      ->orWhereNull('status')
                      ->orWhere('status', '');
            });

        if ($eventId) {
            $queueQuery->where('event_id', $eventId);
        }
        
        $queue = $queueQuery->orderBy('id', 'asc')->get();

        // Ambil history khusus untuk event tersebut
        $historyQuery = DB::table('ticketings')
            ->where('status', 'dipanggil');

        if ($eventId) {
            $historyQuery->where('event_id', $eventId);
        }

        $history = $historyQuery->orderBy('updated_at', 'desc')->take(30)->get();

                $videoUrl = asset('img/sfanimasi.mp4');
        if ($event && !empty($event->video_path)) {
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($event->video_path)) {
                $videoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($event->video_path);
            } else {
                $videoUrl = asset('storage/' . ltrim($event->video_path, '/'));
            }
        }

        return response()->json([
            'success' => true, 
            'data' => $queue, 
            'history' => $history,
            'video_url' => $videoUrl
        ]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'message' => $e->getMessage()]);
    }
});
Route::get('/antrian/{slug?}', function($slug = null) {
    $event = null;
    if ($slug) {
        $event = DB::table('events')->where('slug', $slug)->first();
    } else {
        $event = DB::table('events')->where('is_active', 1)->first();
    }

    $videoUrl = asset('img/sfanimasi.mp4');
    if ($event && !empty($event->video_path)) {
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($event->video_path)) {
            $videoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($event->video_path);
        } else {
            $videoUrl = asset('storage/' . ltrim($event->video_path, '/'));
        }
    }

    return view('antrian', compact('event', 'videoUrl'));
});

// =====================================================
// 📊 ROUTES: LIVE DASHBOARD & PREVIEW DATA PANITIA
// =====================================================
Route::get('/panitia/{slug}/export', [PanitiaDashboardController::class, 'exportCsv'])->name('panitia.export');
Route::post('/panitia/{slug}/unlock', [PanitiaDashboardController::class, 'unlock'])->name('panitia.unlock');
Route::get('/panitia/{slug?}', [PanitiaDashboardController::class, 'show'])->name('panitia.dashboard');
Route::get('/api/panitia/realtime/{slug?}', [PanitiaDashboardController::class, 'realtimeData'])->name('panitia.realtime');
Route::get('/api/antrian/get_queue', function() {
    try {
        // [OTOMATIS] Cek & Buat kolom 'status' jika belum ada di tabel ticketings
        if (!Schema::hasColumn('ticketings', 'status')) {
            Schema::table('ticketings', function ($table) {
                $table->string('status', 20)->nullable()->default('menunggu');
            });
        }

        // [OTOMATIS] Buat kolom checklist Foto, Export, Print jika belum ada
        if (!Schema::hasColumn('ticketings', 'is_foto')) {
            Schema::table('ticketings', function ($table) {
                $table->boolean('is_foto')->default(false);
                $table->boolean('is_export')->default(false);
                $table->boolean('is_print')->default(false);
            });
        }

        // [OTOMATIS] Buat kolom queue_number jika belum ada (Opsional untuk jaga-jaga)
        if (!Schema::hasColumn('ticketings', 'queue_number')) {
            Schema::table('ticketings', function ($table) {
                $table->string('queue_number', 20)->nullable();
            });
        }

        // Ambil data yang statusnya masih 'menunggu' (atau kosong)
        $queue = DB::table('ticketings')
            ->where(function ($query) {
                $query->where('status', 'menunggu')
                      ->orWhereNull('status')
                      ->orWhere('status', '');
            })
            ->orderBy('id', 'asc')
            ->get();

        // Ambil data riwayat yang 'sudah dipanggil' (Maksimal 30 agar ringan)
        $history = DB::table('ticketings')
            ->where('status', 'dipanggil')
            ->orderBy('updated_at', 'desc')
            ->take(30)
            ->get();

        return response()->json(['success' => true, 'data' => $queue, 'history' => $history]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'message' => $e->getMessage()]);
    }
});

Route::post('/api/antrian/update_status', function(Request $request) {
    $id = $request->input('id');
    if ($id) {
        try {
            DB::table('ticketings')->where('id', $id)->update([
                'status' => 'dipanggil',
                'updated_at' => now()
            ]);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    return response()->json(['success' => false, 'message' => 'ID tidak ditemukan']);
});
Route::get('/api/get-frames', [FrameSettingController::class, 'index']);
Route::get('/admin/frame-manager', function() {
    return view('admin_frame');
})->middleware('auth'); 

Route::get('/api/admin/get-frames', [\App\Http\Controllers\AdminFrameController::class, 'getFrames']);
Route::post('/api/admin/create-folder', [\App\Http\Controllers\AdminFrameController::class, 'createFolder']);
Route::delete('/api/admin/delete-folder/{id}', [\App\Http\Controllers\AdminFrameController::class, 'deleteFolder']);
Route::post('/api/admin/save-frame', [\App\Http\Controllers\AdminFrameController::class, 'saveFrame']);

Route::prefix('photo-link')->name('photo-link.')->group(function () {
    Route::get('/', [PhotoLinkController::class, 'index'])->name('index');
    Route::get('/album/{id}', [PhotoLinkController::class, 'customerView'])->name('customer');
    
    // Auth & Actions
    Route::post('/login', [PhotoLinkController::class, 'login'])->name('login');
    Route::get('/logout', [PhotoLinkController::class, 'logout'])->name('logout');
    
    // API & Downloads
    Route::post('/api/action', [PhotoLinkController::class, 'apiAction'])->name('api.action');
    Route::get('/download/file/{file}', [PhotoLinkController::class, 'downloadFile'])->name('download.file');
    Route::get('/download/zip/{album_id}', [PhotoLinkController::class, 'downloadZip'])->name('download.zip');
});
Route::get('/booking/success/{album_id}', function($album_id) {
    $album = \Illuminate\Support\Facades\DB::table('albums')->where('id', $album_id)->first();

    if (!$album) {
        return redirect('/');
    }

    return view('booking-success', ['album' => $album]);
})->name('booking.success');

Route::get('/storage/{path}', function (string $path) {
    abort_if(str_contains($path, '..'), 404);
    $full = storage_path('app/public/' . ltrim($path, '/'));
    abort_unless(is_file($full), 404);

    return response()->file($full);
})->where('path', '.*');
