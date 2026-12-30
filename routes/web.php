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

Route::prefix('gdrive')->middleware('auth')->group(function () {
    Route::get('/connect', [GoogleDriveAuthController::class, 'connect'])->name('gdrive.connect');
    Route::get('/callback', [GoogleDriveAuthController::class, 'callback'])->name('gdrive.callback');
    Route::get('/select-folder', [GoogleDriveAuthController::class, 'selectFolder'])->name('gdrive.select-folder');
    Route::post('/select-folder', [GoogleDriveAuthController::class, 'saveFolder'])->name('gdrive.save-folder');
});
// =====================================================
// 🧍 ROUTES: PUBLIC BOOKING PAGE
// =====================================================

use App\Http\Controllers\SiteController;
Route::get('/robots.txt', function () {
    return response("User-agent: *\nAllow: /\nSitemap: " . url('/sitemap.xml') . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
});

Route::get('/sitemap.xml', function () {
    $pages = [
        ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'weekly'],
        ['loc' => url('/booking'), 'priority' => '0.9', 'changefreq' => 'daily'],
        ['loc' => url('/tentang'), 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['loc' => url('/produk/snap-fun-studio'), 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => url('/produk/snap-fun-booth'), 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => url('/produk/snap-fun-express'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ['loc' => url('/sirkel'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => url('/kontak'), 'priority' => '0.7', 'changefreq' => 'monthly'],
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($pages as $page) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>' . htmlspecialchars($page['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
        $xml .= '    <changefreq>' . $page['changefreq'] . "</changefreq>\n";
        $xml .= '    <priority>' . $page['priority'] . "</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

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
route::post('/photo-orders', [PhotoOrderController::class, 'store'])->middleware('throttle:10,1');
// Paket & Booking
Route::get('/packages', [PackageController::class, 'index']);
Route::post('/api/submit-booking', [BookingController::class, 'submitBooking']);
Route::get('/booked-times/{date}', [BookingController::class, 'getBookedTimes']);

// Voucher

Route::get('/get-voucher', [VoucherController::class, 'getVoucher'])->middleware('throttle:20,1');
Route::get('/check-voucher', [VoucherController::class, 'checkVoucher'])->middleware('throttle:20,1');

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


Route::get('/admin/google/connect', [GoogleCalendarController::class, 'redirectToGoogle'])->middleware('auth')->name('google.connect');
Route::get('/google/callback', [GoogleCalendarController::class, 'handleGoogleCallback'])->name('google.callback');


Route::get('/export-bookings', [BookingExportController::class, 'exportCsv'])->middleware('auth')->name('export.bookings');
Route::post('/logout', function () {
    Auth::logout();
    return redirect('/');
})->name('logout');

Route::get('/api/frames', [FrameController::class, 'index']);
Route::get('/ticketing/export', [TickettingReport::class, 'exportCsv'])->middleware('auth')->name('ticketings_reports.export');

Route::get('/photobooth', \App\Livewire\TicketingForms::class)->name('ticketing-forms');
Route::get('/api/photobooth/offline-bootstrap', [\App\Http\Controllers\PhotoboothOfflineController::class, 'bootstrap'])->middleware('throttle:30,1')->name('photobooth.offline.bootstrap');
Route::post('/api/photobooth/sync', [\App\Http\Controllers\PhotoboothOfflineController::class, 'sync'])->middleware('throttle:15,1')->name('photobooth.offline.sync');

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
        
        $queue = $queueQuery
            ->orderBy('id', 'asc')
            ->get(['id', 'event_id', 'queue_number', 'nama', 'status', 'updated_at']);

        // Ambil history khusus untuk event tersebut
        $historyQuery = DB::table('ticketings')
            ->where('status', 'dipanggil');

        if ($eventId) {
            $historyQuery->where('event_id', $eventId);
        }

        $history = $historyQuery
            ->orderBy('updated_at', 'desc')
            ->take(30)
            ->get(['id', 'event_id', 'queue_number', 'nama', 'status', 'updated_at']);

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
Route::post('/panitia/{slug}/unlock', [PanitiaDashboardController::class, 'unlock'])->middleware('throttle:10,1')->name('panitia.unlock');
Route::get('/panitia/{slug?}', [PanitiaDashboardController::class, 'show'])->name('panitia.dashboard');
Route::get('/api/panitia/realtime/{slug?}', [PanitiaDashboardController::class, 'realtimeData'])->middleware('throttle:30,1')->name('panitia.realtime');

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
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui status antrean.'], 500);
        }
    }
    return response()->json(['success' => false, 'message' => 'ID tidak ditemukan'], 400);
})->middleware('auth');
Route::get('/api/get-frames', [FrameSettingController::class, 'index']);
Route::get('/admin/frame-manager', function() {
    return view('admin_frame');
})->middleware('auth'); 

Route::middleware('auth')->group(function () {
    Route::get('/api/admin/get-frames', [\App\Http\Controllers\AdminFrameController::class, 'getFrames']);
    Route::post('/api/admin/create-folder', [\App\Http\Controllers\AdminFrameController::class, 'createFolder']);
    Route::delete('/api/admin/delete-folder/{id}', [\App\Http\Controllers\AdminFrameController::class, 'deleteFolder']);
    Route::post('/api/admin/save-frame', [\App\Http\Controllers\AdminFrameController::class, 'saveFrame']);
    Route::post('/api/admin/ai-chat', function (Request $request) {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
        $question = trim((string) $request->input('question', ''));
        if ($question === '') {
            return response()->json(['answer' => 'Masukkan pertanyaan terlebih dahulu.'], 422);
        }
        return response()->json([
            'answer' => app(\App\Services\SnapFunAiService::class)->answer($question),
        ]);
    })->middleware('throttle:30,1');
});

Route::prefix('photo-link')->name('photo-link.')->group(function () {
    Route::get('/', [PhotoLinkController::class, 'index'])->middleware('auth')->name('index');
    Route::get('/album/{id}', [PhotoLinkController::class, 'customerView'])->name('customer');
    Route::post('/api/action', [PhotoLinkController::class, 'apiAction'])->middleware('auth')->name('api.action');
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
    $base = realpath(storage_path('app/public'));
    $full = realpath(storage_path('app/public/' . ltrim($path, '/')));
    abort_unless($base && $full && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full), 404);

    return response()->file($full);
})->where('path', '.*');
