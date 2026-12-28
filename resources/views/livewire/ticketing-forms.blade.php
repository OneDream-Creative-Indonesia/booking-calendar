<div class="flex flex-col items-center p-4 text-gray-900 dark:bg-gray-900 dark:text-white">
    <!-- SCRIPT OFFLINE-FIRST (LOCAL QR GENERATOR + SYNC QUEUE) -->
    <script src="{{ asset('js/sf-qrcode.js') }}"></script>
    <script src="{{ asset('js/sf-offline-store.js') }}"></script>

    <!-- INDIKATOR ONLINE / OFFLINE & PENDING SYNC -->
    <div wire:ignore id="sf-offline-bar" class="sf-no-print w-full max-w-3xl mb-3 flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-xl border text-xs font-bold" style="background:#f0fdf4;border-color:#bbf7d0;color:#15803d;">
        <div class="inline-flex items-center gap-2">
            <span id="sf-net-dot" style="width:9px;height:9px;border-radius:999px;background:#22c55e;display:inline-block;"></span>
            <span id="sf-net-text">Online</span>
            <span id="sf-pending-badge" style="display:none;background:#f59e0b;color:#fff;padding:2px 8px;border-radius:999px;font-size:11px;"></span>
        </div>
        <div class="inline-flex items-center gap-1.5">
            <button
                type="button"
                id="sf-force-offline-btn"
                onclick="sfToggleForceOffline()"
                style="background:#ffffff;color:#374151;border:1px solid #d1d5db;border-radius:8px;padding:4px 9px;font-size:11px;font-weight:700;cursor:pointer;"
            >
                Mode Offline
            </button>
            <button
                type="button"
                id="sf-sync-now-btn"
                onclick="sfManualSyncOffline()"
                style="display:none;background:#1759CA;color:#fff;border:0;border-radius:8px;padding:4px 10px;font-size:11px;font-weight:700;cursor:pointer;"
            >
                Sync Sekarang
            </button>
        </div>
    </div>

    <!-- PANEL HASIL REGISTRASI OFFLINE (TAMPIL SAAT SUBMIT TANPA INTERNET) -->
    <div wire:ignore id="sf-offline-success-panel" class="sf-no-print w-full max-w-lg" style="display:none;flex-direction:column;align-items:center;text-align:center;margin:0 auto 1.5rem auto;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:20px;box-shadow:0 8px 24px rgba(0,0,0,0.08);">
        <div style="background:#fef3c7;color:#92400e;border:1px solid #fcd34d;font-size:11px;font-weight:800;padding:4px 10px;border-radius:999px;margin-bottom:10px;">
            TERSIMPAN OFFLINE — AKAN DIUPLOAD SAAT ONLINE
        </div>
        <div style="background-color:#CE004F;border-radius:12px;padding:1rem 2.2rem;margin-top:4px;display:inline-block;">
            <p style="margin:0;font-size:0.8rem;color:#fff;font-weight:600;text-transform:uppercase;">Nomor Antrean Kamu</p>
            <h2 id="sf-off-queue" style="margin:4px 0 0 0;font-size:2.6rem;font-weight:900;color:#fff;letter-spacing:2px;">SF001</h2>
        </div>

        <div style="margin-top:14px;padding:12px;border:1px solid #e5e7eb;border-radius:14px;width:100%;max-width:320px;display:flex;flex-direction:column;align-items:center;">
            <div style="font-size:12px;font-weight:800;color:#374151;margin-bottom:6px;">Scan QR untuk Soft File</div>
            <img id="sf-off-qr-img" src="" alt="QR Offline" style="width:180px;height:180px;object-fit:contain;display:block;">
            <div style="font-size:12px;color:#4b5563;margin-top:8px;">ID Folder: <strong id="sf-off-album" style="font-family:monospace;color:#111827;"></strong></div>
            <div id="sf-off-link" style="font-size:10px;color:#2563eb;word-break:break-all;margin-top:4px;"></div>
        </div>

        <div style="width:100%;max-width:320px;margin-top:12px;display:flex;flex-direction:column;gap:8px;">
            <button type="button" onclick="sfPrintOfflineReceipt()" style="background:#111827;color:#fff;border:0;font-weight:800;font-size:14px;padding:12px;border-radius:12px;cursor:pointer;">
                Print Struk (Offline)
            </button>
            <button type="button" onclick="sfResetAfterOffline()" style="background:#fff;color:#1759CA;border:1.5px solid #1759CA;font-weight:800;font-size:13px;padding:10px;border-radius:10px;cursor:pointer;">
                + Registrasi Pelanggan Baru
            </button>
        </div>
    </div>

    <!-- IKON PENGATURAN PRINTER BLUETOOTH (POJOK KANAN ATAS, BISA DINONAKTIFKAN) -->
    <div wire:ignore class="sf-no-print">
        <button
            type="button"
            id="sf-bt-gear-btn"
            onclick="sfOpenBtModal()"
            title="Pengaturan Printer Bluetooth (58mm RPP02N)"
            style="position:fixed;top:12px;right:12px;z-index:60;width:38px;height:38px;border-radius:999px;background:rgba(17,24,39,0.82);color:#ffffff;border:1px solid rgba(255,255,255,0.22);display:inline-flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(0,0,0,0.22);cursor:pointer;backdrop-filter:blur(6px);"
        >
            <svg style="width:19px;height:19px;" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
            </svg>
            <span id="sf-bt-dot" style="position:absolute;top:2px;right:2px;width:9px;height:9px;border-radius:999px;background:#9ca3af;border:1.5px solid #111827;"></span>
        </button>

        <!-- MODAL PENGATURAN PRINTER BLUETOOTH -->
        <div
            id="sf-bt-modal"
            onclick="if(event.target === this) sfCloseBtModal()"
            style="display:none;position:fixed;inset:0;z-index:70;background:rgba(0,0,0,0.55);align-items:center;justify-content:center;padding:16px;"
        >
            <div style="background:#ffffff;color:#111827;width:100%;max-width:360px;border-radius:16px;padding:18px;box-shadow:0 16px 40px rgba(0,0,0,0.28);text-align:left;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <div>
                        <div style="font-size:15px;font-weight:800;">Printer Thermal 58mm</div>
                        <div style="font-size:11px;color:#6b7280;">Android • Windows • iOS (RPP02N)</div>
                    </div>
                    <button type="button" onclick="sfCloseBtModal()" style="border:0;background:#f3f4f6;color:#374151;width:28px;height:28px;border-radius:8px;font-weight:800;cursor:pointer;">✕</button>
                </div>

                <!-- Toggle Aktifkan / Nonaktifkan Direct Print -->
                <label style="display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border-radius:10px;background:#f9fafb;border:1px solid #e5e7eb;margin-bottom:10px;cursor:pointer;">
                    <div>
                        <div style="font-size:12px;font-weight:700;">Aktifkan Direct Print (ESC/POS)</div>
                        <div style="font-size:10px;color:#6b7280;">Nonaktifkan jika ingin pakai print browser biasa</div>
                    </div>
                    <input type="checkbox" id="sf-bt-enable-toggle" onchange="sfToggleBtEnabled(this.checked)" style="width:18px;height:18px;accent-color:#1759CA;cursor:pointer;">
                </label>

                <div id="sf-bt-controls-wrap">
                    <!-- Status Koneksi -->
                    <div style="padding:10px 12px;border-radius:10px;border:1px solid #e5e7eb;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <div>
                            <div style="font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:700;">Status Printer</div>
                            <div id="sf-bt-status-text" style="font-size:12px;font-weight:800;color:#6b7280;">Belum Terhubung</div>
                        </div>
                        <span id="sf-bt-status-pill" style="font-size:10px;font-weight:700;padding:3px 8px;border-radius:999px;background:#f3f4f6;color:#6b7280;">Offline</span>
                    </div>

                    <!-- Info Khusus iOS Safari/Chrome -->
                    <div id="sf-bt-ios-hint" style="display:none;padding:9px 11px;border-radius:10px;background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;font-size:11px;line-height:1.45;margin-bottom:10px;">
                        <strong>Pengguna iPhone / iPad (iOS):</strong> Safari/Chrome iOS belum mendukung Web Bluetooth. Untuk cetak langsung ke <strong>RPP02N</strong>, buka halaman ini lewat browser <strong>Bluefy</strong> (App Store), atau klik <strong>Print Receipt</strong> untuk cetak lewat AirPrint/Print biasa.
                    </div>

                    <!-- Tombol Connect (Bluetooth BLE & Windows Serial/COM/USB) / Disconnect / Test -->
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                        <button
                            type="button"
                            id="sf-bt-connect-btn"
                            onclick="sfConnectBluetooth()"
                            style="flex:1;min-width:135px;background:#1759CA;color:#ffffff;border:0;border-radius:10px;padding:9px 12px;font-size:12px;font-weight:700;cursor:pointer;"
                        >
                            Hubungkan Bluetooth
                        </button>
                        <button
                            type="button"
                            id="sf-serial-connect-btn"
                            onclick="sfConnectSerial()"
                            style="display:none;flex:1;min-width:135px;background:#0f766e;color:#ffffff;border:0;border-radius:10px;padding:9px 12px;font-size:12px;font-weight:700;cursor:pointer;"
                        >
                            COM / USB (Windows)
                        </button>
                        <button
                            type="button"
                            id="sf-bt-disconnect-btn"
                            onclick="sfDisconnectPrinter()"
                            style="display:none;flex:1;background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;border-radius:10px;padding:9px 12px;font-size:12px;font-weight:700;cursor:pointer;"
                        >
                            Putuskan
                        </button>
                        <button
                            type="button"
                            id="sf-bt-test-btn"
                            onclick="sfTestBluetoothPrint()"
                            style="background:#f3f4f6;color:#111827;border:1px solid #d1d5db;border-radius:10px;padding:9px 12px;font-size:12px;font-weight:700;cursor:pointer;"
                        >
                            Test Print
                        </button>
                    </div>

                    <!-- Toggle Auto Print -->
                    <label style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:8px;border:1px solid #e5e7eb;margin-bottom:8px;cursor:pointer;">
                        <div>
                            <div style="font-size:12px;font-weight:700;">Auto-Print Setelah Daftar</div>
                            <div style="font-size:10px;color:#6b7280;">Otomatis cetak struk saat submit berhasil</div>
                        </div>
                        <input type="checkbox" id="sf-bt-autoprint-toggle" onchange="sfToggleBtAutoPrint(this.checked)" style="width:16px;height:16px;accent-color:#1759CA;cursor:pointer;">
                    </label>

                    <!-- Mode QR -->
                    <label style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:8px;border:1px solid #e5e7eb;margin-bottom:8px;cursor:pointer;">
                        <div>
                            <div style="font-size:12px;font-weight:700;">QR Mode Gambar (Fallback)</div>
                            <div style="font-size:10px;color:#6b7280;">Aktifkan hanya jika QR bawaan tidak muncul</div>
                        </div>
                        <input type="checkbox" id="sf-bt-qrraster-toggle" onchange="sfToggleBtQrRaster(this.checked)" style="width:16px;height:16px;accent-color:#1759CA;cursor:pointer;">
                    </label>
                </div>

                <div id="sf-bt-modal-msg" style="display:none;font-size:11px;font-weight:600;padding:8px 10px;border-radius:8px;margin-top:6px;"></div>
                <div style="font-size:10px;color:#6b7280;margin-top:8px;line-height:1.45;">
                    <strong>Auto-Reconnect:</strong> Windows (COM/USB) otomatis terhubung ulang saat reload. Di Chrome Android, aktifkan <code>chrome://flags/#enable-web-bluetooth-new-permissions-backend</code> agar otomatis terhubung saat reload, atau gunakan tombol <strong>Registrasi Pelanggan Baru</strong> agar tidak perlu reload.
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Thermal Receipt Print Styling (58mm / 80mm compatible) */
        #sf-receipt-print-area {
            font-family: 'Courier New', Courier, monospace;
            color: #000000;
            background: #ffffff;
            width: 100%;
            max-width: 290px;
            margin: 0 auto;
            padding: 14px 12px;
            border: 1px dashed #9ca3af;
            border-radius: 10px;
            text-align: center;
            box-sizing: border-box;
        }
        .sf-receipt-divider {
            border: 0;
            border-top: 1px dashed #111111;
            margin: 8px 0;
        }
        .sf-receipt-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 12px;
            line-height: 1.45;
            text-align: left;
            gap: 6px;
        }
        .sf-receipt-photo-frame {
            margin: 8px auto;
            padding: 4px;
            border: 1.5px solid #000000;
            background: #ffffff;
            display: inline-block;
            width: 100%;
            box-sizing: border-box;
        }
        .sf-receipt-photo-frame img {
            width: 100%;
            height: auto;
            display: block;
            filter: grayscale(100%) contrast(1.25);
        }
        @media print {
            @page {
                size: 58mm auto;
                margin: 0;
            }
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .fixed-bg,
            footer,
            .sf-no-print {
                display: none !important;
            }
            #page-menunggu {
                padding: 0 !important;
                margin: 0 !important;
            }
            #sf-receipt-print-area {
                display: block !important;
                width: 48mm !important;
                max-width: 48mm !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                margin: 0 auto !important;
                padding: 1.5mm 1mm !important;
                overflow: visible !important;
            }
            #sf-receipt-qr-img {
                width: 36mm !important;
                height: 36mm !important;
                max-width: 100% !important;
            }
            #sf-receipt-logo-img {
                width: 40mm !important;
                max-width: 100% !important;
            }
        }
    </style>

    @if (!$isSuccess)
        <!-- HALAMAN FORM INPUT -->
        <div id="sf-reg-form-card" class="w-full max-w-3xl p-8 bg-white rounded-lg shadow dark:bg-gray-800 sf-no-print">
            <h2 class="mb-4 font-bold text-center text-xl sm:text-2xl md:text-3xl">
                Silahkan Masukan Data Kamu
            </h2>

            <form id="sf-reg-form" wire:submit.prevent="submit" class="space-y-6">
                {{ $this->form }}

                @if ($this->isReceiptActive && $this->isReceiptPhotoActive)
                    <!-- FITUR FOTO RECEIPT PHOTOBOOTH (OPSIONAL & BISA DIMATIKAN DARI ADMIN EVENT) -->
                    <div
                        wire:ignore
                        id="sf-reg-photo-box"
                        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 p-4 space-y-3"
                    >
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <div class="font-bold text-sm text-gray-800 dark:text-gray-100">
                                    Foto Receipt Photobooth (Opsional)
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    Ambil foto sekarang supaya foto kamu ikut tercetak di struk receipt photobooth!
                                </div>
                            </div>
                            <span id="sf-photo-badge" class="hidden text-xs font-bold px-2.5 py-1 rounded-full" style="background:#dcfce7;color:#15803d;">
                                Foto Siap Dicetak
                            </span>
                        </div>

                        <!-- Live Camera Area -->
                        <div id="sf-cam-wrap" class="hidden relative overflow-hidden rounded-xl bg-black mx-auto" style="max-width: 360px;">
                            <video id="sf-cam-video" autoplay playsinline muted class="w-full h-auto block" style="transform: scaleX(-1); aspect-ratio: 4/3; object-fit: cover;"></video>
                            <div id="sf-cam-countdown" class="hidden absolute inset-0 flex items-center justify-center bg-black/40 text-white font-black" style="font-size: 4rem;"></div>
                        </div>

                        <!-- Captured Thermal Preview -->
                        <div id="sf-photo-preview-wrap" class="hidden mx-auto text-center" style="max-width: 260px;">
                            <div class="p-2 bg-white border-2 border-gray-900 rounded-lg inline-block shadow-sm">
                                <img id="sf-photo-preview-img" src="" alt="Preview Foto Receipt" class="w-full h-auto block" style="filter: grayscale(100%) contrast(1.25);">
                                <div class="text-[10px] font-mono font-bold text-gray-900 mt-1 tracking-wider">SNAP FUN RECEIPT PHOTO</div>
                            </div>
                        </div>

                        <!-- Controls -->
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                id="sf-btn-open-cam"
                                onclick="sfStartCamera()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-white transition cursor-pointer"
                                style="background-color: #1759CA;"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z"/></svg>
                                <span>Buka Kamera</span>
                            </button>

                            <button
                                type="button"
                                id="sf-btn-capture-timer"
                                onclick="sfCaptureWithCountdown()"
                                class="hidden inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-white transition cursor-pointer"
                                style="background-color: #CE004F;"
                            >
                                <span>Ambil Foto (3s)</span>
                            </button>

                            <button
                                type="button"
                                id="sf-btn-capture-now"
                                onclick="sfCaptureNow()"
                                class="hidden inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold text-gray-900 transition cursor-pointer"
                                style="background-color: #FEDD03;"
                            >
                                <span>Jepret Langsung</span>
                            </button>

                            <button
                                type="button"
                                id="sf-btn-switch-cam"
                                onclick="sfSwitchCamera()"
                                class="hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 cursor-pointer"
                            >
                                <span>Ganti Kamera</span>
                            </button>

                            <button
                                type="button"
                                id="sf-btn-stop-cam"
                                onclick="sfStopCamera()"
                                class="hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 cursor-pointer"
                            >
                                <span>Tutup Kamera</span>
                            </button>

                            <button
                                type="button"
                                id="sf-btn-clear-photo"
                                onclick="sfClearPhoto()"
                                class="hidden inline-flex items-center gap-1 px-3 py-2 rounded-lg text-xs font-semibold text-red-600 border border-red-200 bg-red-50 cursor-pointer"
                            >
                                <span>Hapus Foto</span>
                            </button>
                        </div>

                        <p id="sf-cam-error" class="hidden text-xs text-red-600 font-medium"></p>
                    </div>
                @endif

                <div class="w-full mt-4">
                    <button 
                        type="submit" 
                        wire:loading.attr="disabled"
                        wire:target="submit"
                        class="w-full relative overflow-hidden rounded-lg shadow-sm transition-all hover:opacity-90 active:scale-95 disabled:cursor-not-allowed"
                    >
                        <!-- Placeholder transparan untuk mengunci ukuran tombol agar tidak bergeser -->
                        <div class="invisible flex items-center justify-center gap-2 px-6 py-3 text-lg font-bold">
                            <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="4"></circle></svg>
                            <span>Memproses...</span>
                        </div>

                        <!-- Tampilan Normal (Warna Biru) -->
                        <div wire:loading.remove wire:target="submit" class="absolute inset-0 flex items-center justify-center text-white" style="background-color: #004fbf;">
                            <span class="text-lg font-bold">{{ __('Kirim') }}</span>
                        </div>
                        
                        <!-- Tampilan Loading (Warna Kuning #ffc20e, Teks Hitam) -->
                        <div wire:loading wire:target="submit" class="absolute inset-0" style="background-color: #ffc20e; color: #111827;">
                            <div class="flex w-full h-full items-center justify-center gap-2">
                                <svg class="w-5 h-5 animate-spin text-gray-900" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span class="text-lg font-bold">Memproses...</span>
                            </div>
                        </div>
                    </button>
                </div>
            </form>
        </div>

    @else
        <!-- HALAMAN QR CODE, RECEIPT & ANTREAN (LANGSUNG MUNCUL SETELAH SUBMIT) -->
        @php
            $galleryUrl = ($this->drive_link && str_starts_with($this->drive_link, 'http'))
                ? $this->drive_link
                : ($this->album_id ? 'https://send.snapfunstudio.id/gallery/' . $this->album_id : url('/photobooth'));
            $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=6&data=' . urlencode($galleryUrl);
            $barcodeValue = strtoupper((string) ($this->album_id ?: $this->queue_number ?: 'SNAPFUN'));
        @endphp

        <section id="page-menunggu" class="page active" style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; width: 100%; padding: 2rem 1rem;">
            
            <div class="success-container sf-no-print" style="display: flex; flex-direction: column; align-items: center; max-width: 500px; width: 100%;">
                
                <div class="success-icon" style="display: flex; justify-content: center; width: 100%; margin-bottom: 1.5rem;">
                    <img src="{{ asset('img/Pinpin-01.png') }}" alt="Mascot Snap Fun" style="height: 150px; width: auto; object-fit: contain;">
                </div>
                
                <h1 style="font-weight: 800; font-size: clamp(1.8rem, 5vw, 2.2rem); margin-top: 0.5rem; line-height: 1.2; color: #333;">
                    Maaciw, udah mau nunggu..
                </h1>

                <!-- TAMPILAN NOMOR ANTREAN CUSTOMER -->
                <div style="background-color: #CE004F; border-radius: 12px; padding: 1.2rem 2.5rem; margin-top: 1.5rem; display: inline-block; box-shadow: 0 4px 10px rgba(206, 0, 79, 0.2);">
                    <p style="margin: 0; font-size: 0.9rem; color: #ffffff; font-weight: 600; text-transform: uppercase; opacity: 0.9;">Nomor Antrean Kamu</p>
                    <h2 style="margin: 5px 0 0 0; font-size: 3rem; font-weight: 900; color: #ffffff; letter-spacing: 2px;">{{ $this->queue_number }}</h2>
                </div>

                <!-- TAMPILAN QR CODE & LINK GALERI SEND.SNAPFUNSTUDIO.ID -->
                @if($this->album_id)
                    <div style="background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 1.25rem; margin-top: 1.25rem; width: 100%; max-width: 350px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); display: flex; flex-direction: column; align-items: center;">
                        <p style="margin: 0 0 0.75rem 0; font-size: 0.85rem; font-weight: 700; color: #4b5563; text-transform: uppercase; letter-spacing: 0.5px;">
                            QR Code & Link Hasil Foto
                        </p>

                        <div style="background-color: #ffffff; padding: 0.5rem; border-radius: 12px; border: 1px solid #f3f4f6; margin-bottom: 0.75rem;">
                            <img 
                                src="{{ $qrImageUrl }}" 
                                alt="QR Code Galeri {{ $this->queue_number }}" 
                                style="width: 180px; height: 180px; object-fit: contain; display: block;"
                            >
                        </div>

                        <p style="margin: 0 0 0.85rem 0; font-size: 0.8rem; color: #6b7280;">
                            ID Folder: <strong style="color: #111827; font-family: monospace; font-size: 0.9rem;">{{ $this->album_id }}</strong>
                        </p>

                        <a 
                            href="{{ $galleryUrl }}" 
                            target="_blank" 
                            rel="noopener noreferrer"
                            style="background-color: #004fbf; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 0.95rem; padding: 0.75rem 1.25rem; border-radius: 10px; width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 2px 6px rgba(0, 79, 191, 0.25); transition: opacity 0.2s;"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                            </svg>
                            Klik Link Hasil Foto
                        </a>
                    </div>
                @endif

                @if($this->isReceiptActive)
                    <!-- TOMBOL PRINT RECEIPT & OPSIONAL FOTO RECEIPT -->
                    <div style="width: 100%; max-width: 350px; margin-top: 1rem; display: flex; flex-direction: column; gap: 8px;">
                        <button
                            type="button"
                            id="sf-btn-print-receipt"
                            onclick="sfPrintReceipt()"
                            style="background-color: #111827; color: #ffffff; border: 0; font-weight: 800; font-size: 0.95rem; padding: 0.85rem 1.25rem; border-radius: 12px; width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(17, 24, 39, 0.2); cursor: pointer;"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" style="width: 19px; height: 19px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                            </svg>
                            <span id="sf-btn-print-label">Print Receipt</span>
                        </button>
                        <div id="sf-bt-print-feedback" style="display:none;font-size:12px;font-weight:700;padding:6px 10px;border-radius:8px;"></div>

                        <button
                            type="button"
                            onclick="sfToggleReceiptPreview()"
                            style="background-color: #f3f4f6; color: #374151; border: 1px solid #d1d5db; font-weight: 700; font-size: 0.8rem; padding: 0.6rem 0.85rem; border-radius: 10px; cursor: pointer;"
                        >
                            Preview Struk Receipt
                        </button>

                        <button
                            type="button"
                            onclick="window.__sfResettingForm = true; sfSetStoredPhoto('');"
                            wire:click="resetForNextCustomer"
                            style="background-color: #ffffff; color: #1759CA; border: 1.5px solid #1759CA; font-weight: 800; font-size: 0.85rem; padding: 0.7rem 1rem; border-radius: 10px; cursor: pointer;"
                        >
                            + Registrasi Pelanggan Baru (Tanpa Reload)
                        </button>
                    </div>
                @endif

                <p style="margin-top: 1.5rem; margin-bottom: 1rem; font-size: 1.1rem; color: #555;">
                    Sabar yaw. Kamu akan foto setelah :
                </p>

                <!-- FITUR LIVE ANTREAN CUSTOMER -->
                <div wire:poll.3s class="w-full mb-2 flex justify-center">
                    @php
                        $statusAntrean = $this->checkQueueStatus();
                    @endphp

                    @if($statusAntrean)
                        @if($statusAntrean['isCalled'])
                            <div style="background-color: #28a745; border-radius: 15px; padding: 1.5rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 1rem; color: white; width: 100%; max-width: 350px;">
                                <h2 style="font-weight: 800; font-size: 1.8rem; margin: 0; line-height: 1;">GILIRAN KAMU!</h2>
                                <p style="font-size: 1rem; margin-top: 0.5rem; margin-bottom: 0;">Ayo bergegas menuju area Photobooth sekarang.</p>
                            </div>
                        @else
                            <div style="background-color: #cb314d; border-radius: 15px; padding: 1.5rem 0; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 1rem; display: flex; color: white; width: 100%; max-width: 350px;">
                                <!-- Antrean Section -->
                                <div style="flex: 1; border-right: 2px solid rgba(255,255,255,0.5); display: flex; flex-direction: column; justify-content: center; align-items: center;">
                                    <span style="font-size: 4rem; font-weight: 800; line-height: 1; margin-bottom: -5px;">{{ $statusAntrean['peopleAhead'] }}</span>
                                    <span style="font-size: 1.1rem; font-weight: 500;">antrean lagi</span>
                                </div>
                                <!-- Menit Section -->
                                <div style="flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                                    <span style="font-size: 4rem; font-weight: 800; line-height: 1; margin-bottom: -5px;">{{ $statusAntrean['peopleAhead'] * 5 }}</span>
                                    <span style="font-size: 1.1rem; font-weight: 500;">menit lagi</span>
                                </div>
                            </div>
                            
                            <span class="hidden queue-tracker" data-ahead="{{ $statusAntrean['peopleAhead'] }}"></span>
                        @endif
                    @endif
                </div>
                
                <p style="line-height: 1.6; color: #666; font-size: 1rem; margin-bottom: 1.5rem; margin-top: 1rem; padding: 0 20px;">
                    Jangan lupa buat pantau terus, biar sesi foto kamu ga terlewat.
                </p>
            </div>

            @if($this->isReceiptActive)
                <!-- AREA THERMAL RECEIPT (TAMPIL SAAT PRINT & SAAT PREVIEW DIBUKA) -->
                <div id="sf-receipt-wrapper" class="w-full flex justify-center mt-2">
                    <div
                        id="sf-receipt-print-area"
                        data-barcode="{{ $barcodeValue }}"
                        data-logo="{{ asset('img/logo/snapfun-booth-receipt.png') }}"
                        data-event="{{ $this->event_name }}"
                        data-nama="{{ $this->nama }}"
                        data-cetak="{{ (int) $this->cetak }}"
                        data-queue="{{ $this->queue_number }}"
                        data-gallery="{{ $galleryUrl }}"
                        data-photo-enabled="{{ $this->isReceiptPhotoActive ? '1' : '0' }}"
                    >
                        <div style="display: flex; justify-content: center; margin-bottom: 4px;">
                            <img
                                id="sf-receipt-logo-img"
                                src="{{ asset('img/logo/snapfun-booth-receipt.png') }}"
                                alt="SnapFun Booth"
                                style="width: 165px; max-width: 85%; height: auto; display: block; object-fit: contain;"
                            >
                        </div>
                        <div style="font-size: 11px; font-weight: 700; margin-top: 2px;">{{ $this->event_name }}</div>
                        <div style="font-size: 11px; font-weight: 700; margin-top: 2px;">{{ $this->nama }} • {{ (int) $this->cetak }} Cetak</div>

                        <hr class="sf-receipt-divider">

                        <!-- FOTO RECEIPT PHOTOBOOTH (OTOMATIS TAMPIL JIKA FITUR AKTIF & FOTO DIAMBIL) -->
                        @if($this->isReceiptPhotoActive)
                            <div id="sf-receipt-photo-slot" style="display: none;">
                                <div class="sf-receipt-photo-frame">
                                    <img id="sf-receipt-photo-img" src="" alt="Foto Receipt Photobooth">
                                    <div style="font-size: 9px; font-weight: 800; letter-spacing: 1px; margin-top: 3px;">SNAP FUN PHOTOBOOTH</div>
                                </div>
                                <hr class="sf-receipt-divider">
                            </div>
                        @endif

                        <!-- NOMOR ANTREAN -->
                        <div style="font-size: 10px; font-weight: 700; letter-spacing: 1px;">NOMOR ANTREAN</div>
                        <div style="font-size: 30px; font-weight: 900; letter-spacing: 2px; line-height: 1.1; margin: 2px 0 4px 0;">
                            {{ $this->queue_number }}
                        </div>

                        <hr class="sf-receipt-divider">

                        <!-- QR CODE SOFT FILE -->
                        <div style="font-size: 11px; font-weight: 800; margin-bottom: 4px;">Scan QR untuk Soft File</div>
                        <div style="display: flex; justify-content: center; margin: 4px 0;">
                            <img
                                id="sf-receipt-qr-img"
                                src="{{ $qrImageUrl }}"
                                alt="QR Code {{ $barcodeValue }}"
                                style="width: 155px; height: 155px; object-fit: contain; display: block;"
                            >
                        </div>
                        <div style="font-size: 11px; font-weight: 900; letter-spacing: 2px; margin-top: 2px;">{{ $barcodeValue }}</div>

                        <hr class="sf-receipt-divider">
                        <div style="font-size: 10px; font-weight: 700;">Terima kasih sudah foto bareng!</div>
                        <div style="font-size: 10px;">@snapfunstudio</div>
                    </div>
                </div>
            @endif
        </section>
    @endif
</div>

<script>
    window.__sfCamStream = null;
    window.__sfFacingMode = 'user';

    function sfGetStoredPhoto() {
        try {
            return window.__sfReceiptPhoto || sessionStorage.getItem('sf_receipt_photo') || '';
        } catch (e) {
            return window.__sfReceiptPhoto || '';
        }
    }

    function sfSetStoredPhoto(dataUrl) {
        window.__sfReceiptPhoto = dataUrl || '';
        try {
            if (dataUrl) {
                sessionStorage.setItem('sf_receipt_photo', dataUrl);
            } else {
                sessionStorage.removeItem('sf_receipt_photo');
            }
        } catch (e) {}
        const regImg = document.getElementById('sf-photo-preview-img');
        const receiptImg = document.getElementById('sf-receipt-photo-img');
        if (regImg) delete regImg.dataset.synced;
        if (receiptImg) delete receiptImg.dataset.synced;
        sfSyncPhotoPreviews();
    }

    function sfProcessImageToThermal(sourceEl, sourceWidth, sourceHeight, mirror) {
        const maxWidth = 384;
        const scale = Math.min(1, maxWidth / Math.max(1, sourceWidth));
        const w = Math.round(sourceWidth * scale);
        const h = Math.round(sourceHeight * scale);

        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');

        if (mirror) {
            ctx.translate(w, 0);
            ctx.scale(-1, 1);
        }
        ctx.drawImage(sourceEl, 0, 0, w, h);

        // Convert to crisp high-contrast grayscale suitable for thermal receipt paper
        const imgData = ctx.getImageData(0, 0, w, h);
        const d = imgData.data;
        const contrast = 1.25;
        const intercept = 128 * (1 - contrast);
        for (let i = 0; i < d.length; i += 4) {
            const gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
            const adj = Math.max(0, Math.min(255, gray * contrast + intercept));
            d[i] = d[i + 1] = d[i + 2] = adj;
        }
        ctx.putImageData(imgData, 0, 0);

        return canvas.toDataURL('image/jpeg', 0.82);
    }

    async function sfStartCamera() {
        const errEl = document.getElementById('sf-cam-error');
        if (errEl) { errEl.classList.add('hidden'); errEl.textContent = ''; }

        sfStopCamera();

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (errEl) {
                errEl.textContent = 'Browser/perangkat ini tidak mendukung akses kamera langsung. Pastikan mengakses melalui HTTPS dan izinkan akses kamera.';
                errEl.classList.remove('hidden');
            }
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: window.__sfFacingMode, width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            });
            window.__sfCamStream = stream;

            const video = document.getElementById('sf-cam-video');
            const wrap = document.getElementById('sf-cam-wrap');
            if (video && wrap) {
                video.srcObject = stream;
                video.style.transform = window.__sfFacingMode === 'user' ? 'scaleX(-1)' : 'none';
                wrap.classList.remove('hidden');
                await video.play();
            }

            ['sf-btn-capture-timer', 'sf-btn-capture-now', 'sf-btn-switch-cam', 'sf-btn-stop-cam'].forEach((id) => {
                document.getElementById(id)?.classList.remove('hidden');
            });
            document.getElementById('sf-btn-open-cam')?.classList.add('hidden');
        } catch (err) {
            if (errEl) {
                errEl.textContent = 'Tidak dapat membuka kamera (' + (err.message || 'izin kamera ditolak') + '). Silakan izinkan akses kamera pada browser.';
                errEl.classList.remove('hidden');
            }
        }
    }

    function sfStopCamera() {
        if (window.__sfCamStream) {
            window.__sfCamStream.getTracks().forEach((t) => t.stop());
            window.__sfCamStream = null;
        }
        const video = document.getElementById('sf-cam-video');
        if (video) video.srcObject = null;
        document.getElementById('sf-cam-wrap')?.classList.add('hidden');
        ['sf-btn-capture-timer', 'sf-btn-capture-now', 'sf-btn-switch-cam', 'sf-btn-stop-cam'].forEach((id) => {
            document.getElementById(id)?.classList.add('hidden');
        });
        document.getElementById('sf-btn-open-cam')?.classList.remove('hidden');
    }

    function sfSwitchCamera() {
        window.__sfFacingMode = window.__sfFacingMode === 'user' ? 'environment' : 'user';
        sfStartCamera();
    }

    function sfCaptureNow() {
        const video = document.getElementById('sf-cam-video');
        if (!video || !video.videoWidth) return;
        const dataUrl = sfProcessImageToThermal(video, video.videoWidth, video.videoHeight, window.__sfFacingMode === 'user');
        sfSetStoredPhoto(dataUrl);
        sfStopCamera();
    }

    function sfCaptureWithCountdown() {
        const cdEl = document.getElementById('sf-cam-countdown');
        if (!cdEl) { sfCaptureNow(); return; }
        let count = 3;
        cdEl.textContent = String(count);
        cdEl.classList.remove('hidden');
        const timer = setInterval(() => {
            count -= 1;
            if (count <= 0) {
                clearInterval(timer);
                cdEl.classList.add('hidden');
                sfCaptureNow();
            } else {
                cdEl.textContent = String(count);
            }
        }, 1000);
    }

    function sfClearPhoto() {
        sfSetStoredPhoto('');
    }

    function sfSyncPhotoPreviews() {
        const photo = sfGetStoredPhoto();

        // Form preview
        const regWrap = document.getElementById('sf-photo-preview-wrap');
        const regImg = document.getElementById('sf-photo-preview-img');
        const badge = document.getElementById('sf-photo-badge');
        const clearBtn = document.getElementById('sf-btn-clear-photo');
        if (regWrap && regImg && regImg.dataset.synced !== (photo ? '1' : '0')) {
            regImg.dataset.synced = photo ? '1' : '0';
            if (photo) {
                regImg.src = photo;
                regWrap.classList.remove('hidden');
                badge?.classList.remove('hidden');
                clearBtn?.classList.remove('hidden');
            } else {
                regImg.src = '';
                regWrap.classList.add('hidden');
                badge?.classList.add('hidden');
                clearBtn?.classList.add('hidden');
            }
        }

        // Receipt preview
        const receiptSlot = document.getElementById('sf-receipt-photo-slot');
        const receiptImg = document.getElementById('sf-receipt-photo-img');
        if (receiptSlot && receiptImg && receiptImg.dataset.synced !== (photo ? '1' : '0')) {
            receiptImg.dataset.synced = photo ? '1' : '0';
            if (photo) {
                receiptImg.src = photo;
                receiptSlot.style.display = 'block';
            } else {
                receiptImg.src = '';
                receiptSlot.style.display = 'none';
            }
        }
    }

    // Generate crisp 1D Code-39 SVG Barcode (no external library needed)
    function sfRenderCode39Barcode(containerId, text) {
        const container = document.getElementById(containerId);
        if (!container) return;

        const clean = '*' + String(text || 'SNAPFUN').toUpperCase().replace(/[^0-9A-Z\-\.\s]/g, '') + '*';
        // Guard against re-rendering the same barcode (prevents MutationObserver infinite loop)
        if (container.dataset.renderedCode === clean && container.childElementCount > 0) {
            return;
        }
        container.dataset.renderedCode = clean;

        const map = {
            '0':'nnnwwnwnn','1':'wnnwnnnnw','2':'nnwwnnnnw','3':'wnwwnnnnn','4':'nnnwwnnnw',
            '5':'wnnwwnnnn','6':'nnwwwnnnn','7':'nnnwnnwnw','8':'wnnwnnwnn','9':'nnwwnnwnn',
            'A':'wnnnnwnnw','B':'nnwnnwnnw','C':'wnwnnwnnn','D':'nnnnwwnnw','E':'wnnnwwnnn',
            'F':'nnwnwwnnn','G':'nnnnnwwnw','H':'wnnnnwwnn','I':'nnwnnwwnn','J':'nnnnwwwnn',
            'K':'wnnnnnnww','L':'nnwnnnnww','M':'wnwnnnnwn','N':'nnnnwnnww','O':'wnnnwnnwn',
            'P':'nnwnwnnwn','Q':'nnnnnnwww','R':'wnnnnnwwn','S':'nnwnnnwwn','T':'nnnnwnwwn',
            'U':'wwnnnnnnw','V':'nwwnnnnnw','W':'wwwnnnnnn','X':'nwnnwnnnw','Y':'wwnnwnnnn',
            'Z':'nwwnwnnnn','-':'nwnnnnwnw','.':'wwnnnnwnn',' ':'nwwnnnwnn','*':'nwnnwnwnn'
        };

        const narrow = 1.4;
        const wide = 3.2;
        const height = 38;
        let x = 0;
        let rects = '';

        for (let i = 0; i < clean.length; i++) {
            const pattern = map[clean[i]] || map['-'];
            for (let j = 0; j < pattern.length; j++) {
                const w = pattern[j] === 'w' ? wide : narrow;
                if (j % 2 === 0) {
                    rects += `<rect x="${x.toFixed(2)}" y="0" width="${w.toFixed(2)}" height="${height}" fill="#000"/>`;
                }
                x += w;
            }
            x += narrow; // inter-character gap
        }

        container.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${x.toFixed(2)} ${height}" style="width:100%;max-width:210px;height:${height}px;display:block;">${rects}</svg>`;
    }

    function sfToggleReceiptPreview() {
        const wrap = document.getElementById('sf-receipt-wrapper');
        if (!wrap) return;
        wrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // =========================================================================
    // MULTI-PLATFORM DIRECT ESC/POS PRINTER (58MM RPP02N: ANDROID, WINDOWS, IOS)
    // =========================================================================
    window.__sfBtDevice = window.__sfBtDevice || null;
    window.__sfBtChar = window.__sfBtChar || null;
    window.__sfSerialPort = window.__sfSerialPort || null;
    window.__sfBtPrinting = false;
    window.__sfBtManualDisconnect = false;
    window.__sfResettingForm = false;
    window.__sfAutoPrintedKeys = window.__sfAutoPrintedKeys || new Set();

    const SF_BT_SERVICES = [
        '000018f0-0000-1000-8000-00805f9b34fb', // RPP02N / Rongta utama
        'e7810a71-73ae-499d-8c15-faa9aef0c3f2', // Rongta / Star / Xprinter
        '0000ffe0-0000-1000-8000-00805f9b34fb', // Generic BLE Thermal
        '49535343-fe7d-4ae5-8fa9-9fafd205e455', // ISSC / Microchip
        '0000ff00-0000-1000-8000-00805f9b34fb', // Generic Thermal
        '0000ae30-0000-1000-8000-00805f9b34fb', // RPP02N V2
    ];

    function sfIsIOS() {
        return /iPad|iPhone|iPod/.test(navigator.userAgent || '') ||
            (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    }

    function sfIsBtEnabled() {
        try {
            const v = localStorage.getItem('sf_bt_enabled');
            return v === null ? true : v === '1';
        } catch (e) {
            return true;
        }
    }

    function sfIsBtAutoPrint() {
        try { return localStorage.getItem('sf_bt_autoprint') === '1'; } catch (e) { return false; }
    }

    function sfIsBtQrRaster() {
        try { return localStorage.getItem('sf_bt_qrraster') === '1'; } catch (e) { return false; }
    }

    function sfIsSerialConnected() {
        return Boolean(window.__sfSerialPort && window.__sfSerialPort.writable);
    }

    function sfIsBleConnected() {
        return Boolean(window.__sfBtDevice && window.__sfBtDevice.gatt && window.__sfBtDevice.gatt.connected && window.__sfBtChar);
    }

    function sfIsBtConnected() {
        return sfIsBleConnected() || sfIsSerialConnected();
    }

    function sfGetPrinterName() {
        if (sfIsBleConnected()) return window.__sfBtDevice?.name || 'RPP02N (BLE)';
        if (sfIsSerialConnected()) return 'Printer Serial / COM / USB';
        return 'Belum Terhubung';
    }

    function sfOpenBtModal() {
        const modal = document.getElementById('sf-bt-modal');
        if (modal) modal.style.display = 'flex';
        sfUpdateBtUi();
    }

    function sfCloseBtModal() {
        const modal = document.getElementById('sf-bt-modal');
        if (modal) modal.style.display = 'none';
    }

    function sfShowBtModalMsg(msg, isError) {
        const el = document.getElementById('sf-bt-modal-msg');
        if (!el) return;
        el.textContent = msg;
        el.style.display = 'block';
        el.style.background = isError ? '#fef2f2' : '#f0fdf4';
        el.style.color = isError ? '#b91c1c' : '#15803d';
        el.style.border = isError ? '1px solid #fecaca' : '1px solid #bbf7d0';
    }

    function sfShowPrintFeedback(msg, isError) {
        const el = document.getElementById('sf-bt-print-feedback');
        if (!el) return;
        el.textContent = msg;
        el.style.display = 'block';
        el.style.background = isError ? '#fef2f2' : '#f0fdf4';
        el.style.color = isError ? '#b91c1c' : '#15803d';
    }

    function sfToggleBtEnabled(checked) {
        try { localStorage.setItem('sf_bt_enabled', checked ? '1' : '0'); } catch (e) {}
        if (!checked && sfIsBtConnected()) {
            sfDisconnectPrinter();
        }
        sfUpdateBtUi();
    }

    function sfToggleBtAutoPrint(checked) {
        try { localStorage.setItem('sf_bt_autoprint', checked ? '1' : '0'); } catch (e) {}
    }

    function sfToggleBtQrRaster(checked) {
        try { localStorage.setItem('sf_bt_qrraster', checked ? '1' : '0'); } catch (e) {}
    }

    function sfUpdateBtUi() {
        const enabled = sfIsBtEnabled();
        const connected = sfIsBtConnected();
        const hasBle = Boolean(navigator.bluetooth);
        const hasSerial = Boolean(navigator.serial);
        const iosNoBle = sfIsIOS() && !hasBle;

        const enableToggle = document.getElementById('sf-bt-enable-toggle');
        const autoToggle = document.getElementById('sf-bt-autoprint-toggle');
        const qrToggle = document.getElementById('sf-bt-qrraster-toggle');
        const controlsWrap = document.getElementById('sf-bt-controls-wrap');
        const iosHint = document.getElementById('sf-bt-ios-hint');
        const dot = document.getElementById('sf-bt-dot');
        const statusText = document.getElementById('sf-bt-status-text');
        const statusPill = document.getElementById('sf-bt-status-pill');
        const connectBtn = document.getElementById('sf-bt-connect-btn');
        const serialBtn = document.getElementById('sf-serial-connect-btn');
        const disconnectBtn = document.getElementById('sf-bt-disconnect-btn');
        const testBtn = document.getElementById('sf-bt-test-btn');
        const printLabel = document.getElementById('sf-btn-print-label');

        if (enableToggle) enableToggle.checked = enabled;
        if (autoToggle) autoToggle.checked = sfIsBtAutoPrint();
        if (qrToggle) qrToggle.checked = sfIsBtQrRaster();
        if (controlsWrap) controlsWrap.style.display = enabled ? 'block' : 'none';
        if (iosHint) iosHint.style.display = iosNoBle ? 'block' : 'none';

        if (dot) {
            dot.style.background = !enabled ? '#6b7280' : (connected ? '#22c55e' : '#f59e0b');
        }
        if (statusText && statusPill) {
            if (connected) {
                statusText.textContent = sfGetPrinterName();
                statusText.style.color = '#15803d';
                statusPill.textContent = sfIsSerialConnected() ? 'COM/USB' : 'Bluetooth';
                statusPill.style.background = '#dcfce7';
                statusPill.style.color = '#15803d';
            } else {
                statusText.textContent = 'Belum Terhubung';
                statusText.style.color = '#6b7280';
                statusPill.textContent = 'Offline';
                statusPill.style.background = '#f3f4f6';
                statusPill.style.color = '#6b7280';
            }
        }
        if (connectBtn) connectBtn.style.display = (!connected && hasBle) ? 'inline-block' : 'none';
        if (serialBtn) serialBtn.style.display = (!connected && hasSerial) ? 'inline-block' : 'none';
        if (disconnectBtn) disconnectBtn.style.display = connected ? 'inline-block' : 'none';
        if (testBtn) testBtn.style.display = (hasBle || hasSerial) ? 'inline-block' : 'none';

        if (printLabel) {
            if (enabled && connected) {
                printLabel.textContent = 'Print Langsung (' + sfGetPrinterName() + ')';
            } else if (enabled && (hasBle || hasSerial)) {
                printLabel.textContent = 'Print Receipt (58mm Direct)';
            } else {
                printLabel.textContent = 'Print Receipt';
            }
        }
    }

    async function sfAttachBleDevice(device, silent = false) {
        if (!device) return false;
        if (!device.__sfListenerAttached) {
            device.__sfListenerAttached = true;
            device.addEventListener('gattserverdisconnected', () => {
                window.__sfBtChar = null;
                sfUpdateBtUi();
                // Auto-reconnect diam-diam jika terputus tanpa klik Putuskan
                if (!window.__sfBtManualDisconnect && sfIsBtEnabled()) {
                    setTimeout(() => {
                        if (!sfIsBleConnected() && !window.__sfBtManualDisconnect) {
                            sfAttachBleDevice(device, true).catch(() => {});
                        }
                    }, 1500);
                }
            });
        }

        const server = device.gatt.connected ? device.gatt : await device.gatt.connect();
        const services = await server.getPrimaryServices();
        let writeChar = null;

        for (const svc of services) {
            try {
                const chars = await svc.getCharacteristics();
                for (const ch of chars) {
                    if (ch.properties.writeWithoutResponse || ch.properties.write) {
                        writeChar = ch;
                        break;
                    }
                }
                if (writeChar) break;
            } catch (e) {}
        }

        if (!writeChar) {
            if (!silent) {
                sfShowBtModalMsg('Karakteristik tulis BLE tidak ditemukan. Di Windows, coba tombol "COM / USB (Windows)".', true);
            }
            return false;
        }

        window.__sfBtManualDisconnect = false;
        window.__sfBtDevice = device;
        window.__sfBtChar = writeChar;
        try {
            localStorage.setItem('sf_bt_last_type', 'ble');
            localStorage.setItem('sf_bt_last_id', device.id || '');
            localStorage.setItem('sf_bt_last_name', device.name || '');
        } catch (e) {}
        sfUpdateBtUi();
        if (!silent) {
            sfShowBtModalMsg('Berhasil terhubung ke ' + (device.name || 'Printer Bluetooth') + '!', false);
        }
        return true;
    }

    async function sfConnectBluetooth() {
        if (!navigator.bluetooth) {
            sfShowBtModalMsg(
                sfIsIOS()
                    ? 'Di iOS Safari/Chrome gunakan browser Bluefy untuk Bluetooth langsung, atau pakai Print Receipt biasa.'
                    : 'Browser tidak mendukung Web Bluetooth. Gunakan Chrome/Edge atau tombol COM / USB (Windows).',
                true
            );
            return false;
        }
        try {
            sfShowBtModalMsg('Mencari printer Bluetooth (RPP02N)...', false);
            const device = await navigator.bluetooth.requestDevice({
                acceptAllDevices: true,
                optionalServices: SF_BT_SERVICES,
            });
            return await sfAttachBleDevice(device, false);
        } catch (err) {
            if (err && err.name === 'NotFoundError') {
                sfShowBtModalMsg('Pemilihan printer dibatalkan.', true);
            } else {
                sfShowBtModalMsg('Gagal menghubungkan: ' + (err?.message || err), true);
            }
            return false;
        }
    }

    async function sfAttachSerialPort(port, silent = false) {
        if (!port) return false;
        try {
            if (!port.writable) {
                await port.open({ baudRate: 9600 });
            }
        } catch (openErr) {
            if (!port.writable) throw openErr;
        }
        if (!port.__sfListenerAttached) {
            port.__sfListenerAttached = true;
            port.addEventListener('disconnect', () => {
                window.__sfSerialPort = null;
                sfUpdateBtUi();
            });
        }
        window.__sfBtManualDisconnect = false;
        window.__sfSerialPort = port;
        try {
            localStorage.setItem('sf_bt_last_type', 'serial');
        } catch (e) {}
        sfUpdateBtUi();
        if (!silent) {
            sfShowBtModalMsg('Berhasil terhubung ke Port Serial / COM / USB!', false);
        }
        return true;
    }

    // Web Serial API untuk Windows / macOS Chrome & Edge (RPP02N Bluetooth Classic COM Port atau Kabel USB)
    async function sfConnectSerial() {
        if (!navigator.serial) {
            sfShowBtModalMsg('Web Serial hanya tersedia di Chrome / Edge desktop (Windows / Mac).', true);
            return false;
        }
        try {
            sfShowBtModalMsg('Pilih port COM Bluetooth (RPP02N) atau USB printer...', false);
            const port = await navigator.serial.requestPort();
            return await sfAttachSerialPort(port, false);
        } catch (err) {
            if (err && err.name === 'NotFoundError') {
                sfShowBtModalMsg('Pemilihan port dibatalkan.', true);
            } else {
                sfShowBtModalMsg('Gagal membuka port: ' + (err?.message || err), true);
            }
            return false;
        }
    }

    // Auto-Reconnect otomatis setelah reload halaman (Windows Serial COM/USB & BLE getDevices)
    async function sfAutoReconnectPrinter() {
        if (!sfIsBtEnabled() || sfIsBtConnected() || window.__sfBtManualDisconnect) return;

        let lastType = '';
        let lastId = '';
        let lastName = '';
        try {
            lastType = localStorage.getItem('sf_bt_last_type') || '';
            lastId = localStorage.getItem('sf_bt_last_id') || '';
            lastName = localStorage.getItem('sf_bt_last_name') || '';
        } catch (e) {}

        // 1. Coba auto-reconnect Web Serial (Windows COM / USB — selalu jalan otomatis tanpa popup!)
        if (navigator.serial && typeof navigator.serial.getPorts === 'function' && (lastType === 'serial' || !lastType)) {
            try {
                const ports = await navigator.serial.getPorts();
                if (ports && ports.length > 0) {
                    await sfAttachSerialPort(ports[0], true);
                    if (sfIsBtConnected()) return;
                }
            } catch (e) {}
        }

        // 2. Coba auto-reconnect Web Bluetooth via getDevices() (Chrome dengan persistent permission)
        if (navigator.bluetooth && typeof navigator.bluetooth.getDevices === 'function') {
            try {
                const devices = await navigator.bluetooth.getDevices();
                if (devices && devices.length > 0) {
                    const target = devices.find((d) => (lastId && d.id === lastId) || (lastName && d.name === lastName)) || devices[0];
                    if (target) {
                        try {
                            await sfAttachBleDevice(target, true);
                        } catch (connectErr) {
                            // Jika perangkat belum di-scan ulang oleh OS, aktifkan watchAdvertisements singkat
                            if (typeof target.watchAdvertisements === 'function') {
                                try {
                                    const ac = new AbortController();
                                    const onAdv = async () => {
                                        ac.abort();
                                        target.removeEventListener('advertisementreceived', onAdv);
                                        await sfAttachBleDevice(target, true).catch(() => {});
                                    };
                                    target.addEventListener('advertisementreceived', onAdv);
                                    await target.watchAdvertisements({ signal: ac.signal });
                                    setTimeout(() => {
                                        ac.abort();
                                        target.removeEventListener('advertisementreceived', onAdv);
                                    }, 6000);
                                } catch (e2) {}
                            }
                        }
                    }
                }
            } catch (e) {}
        }
    }

    async function sfDisconnectPrinter() {
        window.__sfBtManualDisconnect = true;
        try {
            localStorage.removeItem('sf_bt_last_type');
            localStorage.removeItem('sf_bt_last_id');
            localStorage.removeItem('sf_bt_last_name');
        } catch (e) {}
        try {
            if (window.__sfBtDevice && window.__sfBtDevice.gatt && window.__sfBtDevice.gatt.connected) {
                window.__sfBtDevice.gatt.disconnect();
            }
        } catch (e) {}
        try {
            if (window.__sfSerialPort) {
                await window.__sfSerialPort.close();
            }
        } catch (e) {}
        window.__sfBtChar = null;
        window.__sfSerialPort = null;
        sfUpdateBtUi();
        sfShowBtModalMsg('Koneksi printer diputuskan.', false);
    }

    async function sfBtWriteBytes(bytes, chunkSize = 20, delayMs = 20) {
        if (sfIsSerialConnected()) {
            const writer = window.__sfSerialPort.writable.getWriter();
            try {
                const serialChunk = 256;
                for (let i = 0; i < bytes.length; i += serialChunk) {
                    await writer.write(bytes.slice(i, i + serialChunk));
                    await new Promise((r) => setTimeout(r, 8));
                }
            } finally {
                writer.releaseLock();
            }
            return;
        }

        if (!sfIsBleConnected()) throw new Error('Printer belum terhubung.');
        const ch = window.__sfBtChar;
        // Utamakan write dengan ACK (writeValueWithResponse / writeValue) agar RPP02N tidak pernah kehilangan paket data gambar/QR
        const canWriteAck = Boolean(ch.properties.write);
        const effectiveChunk = canWriteAck ? (sfIsIOS() ? 20 : Math.min(chunkSize, 48)) : 20;
        const effectiveDelay = canWriteAck ? (sfIsIOS() ? 18 : 10) : 32;

        for (let i = 0; i < bytes.length; i += effectiveChunk) {
            const slice = bytes.slice(i, i + effectiveChunk);
            if (canWriteAck) {
                if (typeof ch.writeValueWithResponse === 'function') {
                    await ch.writeValueWithResponse(slice);
                } else {
                    await ch.writeValue(slice);
                }
            } else if (typeof ch.writeValueWithoutResponse === 'function') {
                await ch.writeValueWithoutResponse(slice);
            } else {
                await ch.writeValue(slice);
            }
            if (effectiveDelay > 0) {
                await new Promise((r) => setTimeout(r, effectiveDelay));
            }
        }
    }

    function sfEncodeAscii(str) {
        const clean = String(str || '').replace(/[^\x20-\x7E\n]/g, ' ');
        const arr = [];
        for (let i = 0; i < clean.length; i++) arr.push(clean.charCodeAt(i));
        return arr;
    }

    function sfEscPosQrBytes(dataStr) {
        const data = sfEncodeAscii(dataStr);
        const storeLen = data.length + 3;
        const pL = storeLen & 0xff;
        const pH = (storeLen >> 8) & 0xff;
        return [
            0x1B, 0x61, 0x01,                                     // Pastikan Center Align
            0x1D, 0x28, 0x6B, 0x04, 0x00, 0x31, 0x41, 0x32, 0x00, // Model 2
            0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x43, 0x05,       // Module size 5 (pas & aman tidak terpotong di 58mm)
            0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x45, 0x30,       // Error correction L (versi QR lebih ringkas & cepat scan)
            0x1D, 0x28, 0x6B, pL, pH, 0x31, 0x50, 0x30, ...data,  // Store data
            0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x51, 0x30,       // Print QR
        ];
    }

    // Convert image (photo or QR) to 58mm ESC/POS raster bitmap (GS v 0) with Floyd-Steinberg dithering
    function sfImageUrlToEscPosRaster(imgUrl, maxWidth = 384, useDither = true) {
        return new Promise((resolve) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                try {
                    const targetW = Math.min(maxWidth, img.width);
                    const width = Math.floor(targetW / 8) * 8 || 8;
                    const drawH = Math.max(8, Math.round(img.height * (width / img.width)));
                    const height = drawH + 4;

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, width, height);
                    ctx.drawImage(img, 0, 0, width, drawH);

                    const imgData = ctx.getImageData(0, 0, width, height).data;
                    const gray = new Float32Array(width * height);
                    for (let i = 0; i < width * height; i++) {
                        gray[i] = 0.299 * imgData[i * 4] + 0.587 * imgData[i * 4 + 1] + 0.114 * imgData[i * 4 + 2];
                    }

                    if (useDither) {
                        for (let y = 0; y < height; y++) {
                            for (let x = 0; x < width; x++) {
                                const idx = y * width + x;
                                const oldVal = gray[idx];
                                const newVal = oldVal < 128 ? 0 : 255;
                                gray[idx] = newVal;
                                const err = oldVal - newVal;
                                if (x + 1 < width) gray[idx + 1] += err * 7 / 16;
                                if (y + 1 < height) {
                                    if (x > 0) gray[(y + 1) * width + (x - 1)] += err * 3 / 16;
                                    gray[(y + 1) * width + x] += err * 5 / 16;
                                    if (x + 1 < width) gray[(y + 1) * width + (x + 1)] += err * 1 / 16;
                                }
                            }
                        }
                    }

                    const bytesPerRow = width / 8;
                    const out = [
                        0x1D, 0x76, 0x30, 0x00,
                        bytesPerRow & 0xff, (bytesPerRow >> 8) & 0xff,
                        height & 0xff, (height >> 8) & 0xff,
                    ];

                    for (let y = 0; y < height; y++) {
                        for (let bx = 0; bx < bytesPerRow; bx++) {
                            let byte = 0;
                            for (let bit = 0; bit < 8; bit++) {
                                const px = gray[y * width + (bx * 8 + bit)];
                                if (px < 128) byte |= (0x80 >> bit);
                            }
                            out.push(byte);
                        }
                    }
                    resolve(out);
                } catch (e) {
                    resolve([]);
                }
            };
            img.onerror = () => resolve([]);
            img.src = imgUrl;
        });
    }

    const SF_RECEIPT_LOGO_URL = @json(asset('img/logo/snapfun-booth-receipt.png'));

    async function sfTestBluetoothPrint() {
        if (!sfIsBtConnected()) {
            const ok = navigator.bluetooth
                ? await sfConnectBluetooth()
                : (navigator.serial ? await sfConnectSerial() : false);
            if (!ok) return;
        }
        try {
            sfShowBtModalMsg('Mengirim test print ke 58mm...', false);
            const logoRaster = await sfImageUrlToEscPosRaster(SF_RECEIPT_LOGO_URL, 288, false);
            const buf = [
                0x1B, 0x40,             // Init
                0x1B, 0x61, 0x01,       // Center
            ];
            if (logoRaster.length) {
                buf.push(...logoRaster, ...sfEncodeAscii('\n'));
            } else {
                buf.push(0x1B, 0x45, 0x01, 0x1D, 0x21, 0x11, ...sfEncodeAscii('SNAPFUN BOOTH\n'), 0x1D, 0x21, 0x00, 0x1B, 0x45, 0x00);
            }
            buf.push(
                ...sfEncodeAscii('--------------------------------\n'),
                ...sfEncodeAscii('TEST PRINT 58MM BERHASIL!\n'),
                ...sfEncodeAscii('RPP02N Siap Digunakan\n'),
                ...sfEncodeAscii('--------------------------------\n\n\n\n'),
            );
            await sfBtWriteBytes(new Uint8Array(buf), 64, 15);
            sfShowBtModalMsg('Test print berhasil dikirim!', false);
        } catch (err) {
            sfShowBtModalMsg('Gagal test print: ' + (err?.message || err), true);
        }
    }

    async function sfPrintViaBluetooth() {
        if (window.__sfBtPrinting) return;
        const area = document.getElementById('sf-receipt-print-area');
        if (!area) return;

        if (!sfIsBtConnected()) {
            const ok = navigator.bluetooth
                ? await sfConnectBluetooth()
                : (navigator.serial ? await sfConnectSerial() : false);
            if (!ok) {
                sfShowPrintFeedback('Printer belum terhubung. Klik ikon gerigi (pojok kanan atas) untuk hubungkan Bluetooth atau COM/USB.', true);
                return;
            }
        }

        window.__sfBtPrinting = true;
        sfShowPrintFeedback('Sedang mencetak ke ' + sfGetPrinterName() + '...', false);

        try {
            const logoUrl = area.getAttribute('data-logo') || SF_RECEIPT_LOGO_URL;
            const eventName = area.getAttribute('data-event') || 'Snap Fun Photobooth';
            const customerName = area.getAttribute('data-nama') || '';
            const cetakQty = area.getAttribute('data-cetak') || '0';
            const queueNo = area.getAttribute('data-queue') || '';
            const albumCode = area.getAttribute('data-barcode') || '';
            const galleryUrl = area.getAttribute('data-gallery') || '';
            const photoEnabled = area.getAttribute('data-photo-enabled') === '1';
            const photoData = photoEnabled ? sfGetStoredPhoto() : '';

            // Kirim bagian atas (Logo + Foto + Antrean) dulu agar buffer BLE RPP02N tidak penuh saat mencetak QR
            const topBytes = [];
            topBytes.push(0x1B, 0x40);       // ESC @ init
            topBytes.push(0x1B, 0x61, 0x01); // Center align

            // Header Logo SnapFun Booth
            const logoRaster = await sfImageUrlToEscPosRaster(logoUrl, 288, false);
            if (logoRaster.length) {
                topBytes.push(...logoRaster);
                topBytes.push(...sfEncodeAscii('\n'));
            } else {
                topBytes.push(0x1B, 0x45, 0x01, 0x1D, 0x21, 0x01);
                topBytes.push(...sfEncodeAscii('SNAPFUN BOOTH\n'));
                topBytes.push(0x1D, 0x21, 0x00);
            }
            topBytes.push(0x1B, 0x45, 0x01);
            topBytes.push(...sfEncodeAscii(eventName + '\n'));
            topBytes.push(0x1B, 0x45, 0x00); // Bold off
            const namePrintLine = (customerName ? customerName + ' | ' : '') + cetakQty + ' Cetak';
            topBytes.push(...sfEncodeAscii(namePrintLine + '\n'));
            topBytes.push(...sfEncodeAscii('--------------------------------\n'));

            // Foto Receipt Photobooth (Floyd-Steinberg dithering 352px — aman di 58mm)
            if (photoData) {
                const photoRaster = await sfImageUrlToEscPosRaster(photoData, 352, true);
                if (photoRaster.length) {
                    topBytes.push(...photoRaster);
                    topBytes.push(...sfEncodeAscii('\nSNAP FUN PHOTOBOOTH\n'));
                    topBytes.push(...sfEncodeAscii('--------------------------------\n'));
                }
            }

            // Nomor Antrean
            topBytes.push(...sfEncodeAscii('NOMOR ANTREAN\n'));
            topBytes.push(0x1B, 0x45, 0x01, 0x1D, 0x21, 0x22); // Extra bold large
            topBytes.push(...sfEncodeAscii(queueNo + '\n'));
            topBytes.push(0x1D, 0x21, 0x00, 0x1B, 0x45, 0x00);
            topBytes.push(...sfEncodeAscii('--------------------------------\n'));

            await sfBtWriteBytes(new Uint8Array(topBytes), 40, 15);
            // Beri jeda singkat agar buffer thermal printer kosong sebelum mencetak QR Code
            await new Promise((r) => setTimeout(r, 450));

            // Bagian QR Code & Footer — reset printer state (ESC @) agar graphics mode tidak memotong QR pada RPP02N
            const qrBytes = [];
            qrBytes.push(0x1B, 0x40);       // Reset printer state (fix bug RPP02N QR terpotong setelah GS v 0)
            qrBytes.push(0x1B, 0x61, 0x01); // Center align
            qrBytes.push(0x1B, 0x45, 0x01);
            qrBytes.push(...sfEncodeAscii('Scan QR untuk Soft File\n\n'));
            qrBytes.push(0x1B, 0x45, 0x00);

            if (sfIsBtQrRaster()) {
                const qrImgEl = document.getElementById('sf-receipt-qr-img');
                const qrRaster = qrImgEl ? await sfImageUrlToEscPosRaster(qrImgEl.src, 200, false) : [];
                if (qrRaster.length) {
                    qrBytes.push(...qrRaster);
                    qrBytes.push(...sfEncodeAscii('\n'));
                } else {
                    qrBytes.push(...sfEscPosQrBytes(galleryUrl));
                }
            } else {
                qrBytes.push(...sfEscPosQrBytes(galleryUrl));
            }

            qrBytes.push(0x1B, 0x45, 0x01);
            qrBytes.push(...sfEncodeAscii('\n' + albumCode + '\n'));
            qrBytes.push(0x1B, 0x45, 0x00);
            qrBytes.push(...sfEncodeAscii('--------------------------------\n'));
            qrBytes.push(...sfEncodeAscii('Terima kasih sudah foto bareng!\n'));
            qrBytes.push(...sfEncodeAscii('@snapfunstudio\n\n\n\n'));

            await sfBtWriteBytes(new Uint8Array(qrBytes), 40, 15);
            sfShowPrintFeedback('Struk berhasil dicetak ke ' + sfGetPrinterName() + '!', false);
        } catch (err) {
            sfShowPrintFeedback('Gagal mencetak: ' + (err?.message || err), true);
        } finally {
            window.__sfBtPrinting = false;
        }
    }

    function sfInitReceiptView() {
        const area = document.getElementById('sf-receipt-print-area');
        sfUpdateBtUi();
        if (!area) {
            // Sudah kembali ke halaman form registrasi, matikan flag reset
            window.__sfResettingForm = false;
            return;
        }
        if (window.__sfResettingForm) {
            return;
        }
        // Gunakan QR lokal (100% offline-capable) untuk preview struk & halaman sukses
        const galleryUrl = area.getAttribute('data-gallery') || '';
        if (galleryUrl && window.sfOffline && typeof window.sfOffline.makeQrDataUrl === 'function') {
            const qrImg = document.getElementById('sf-receipt-qr-img');
            if (qrImg && qrImg.dataset.localQr !== galleryUrl) {
                const localData = window.sfOffline.makeQrDataUrl(galleryUrl, 240);
                if (localData) {
                    qrImg.src = localData;
                    qrImg.dataset.localQr = galleryUrl;
                }
            }
        }
        if (area.getAttribute('data-photo-enabled') === '1') {
            sfSyncPhotoPreviews();
        }
        // Auto-print ke Printer 58mm hanya SEKALI per registrasi unik (queue + barcode)
        const q = area.getAttribute('data-queue') || '';
        const b = area.getAttribute('data-barcode') || '';
        const printKey = q + '|' + b;
        if (q && sfIsBtEnabled() && sfIsBtAutoPrint() && sfIsBtConnected() && !window.__sfAutoPrintedKeys.has(printKey)) {
            window.__sfAutoPrintedKeys.add(printKey);
            setTimeout(() => {
                if (!window.__sfResettingForm && document.getElementById('sf-receipt-print-area')) {
                    sfPrintViaBluetooth();
                }
            }, 350);
        }
    }

    function sfPrintReceipt() {
        sfInitReceiptView();
        if (sfIsBtEnabled() && (sfIsBtConnected() || navigator.bluetooth || navigator.serial)) {
            sfPrintViaBluetooth();
            return;
        }
        const qrImg = document.getElementById('sf-receipt-qr-img');
        if (qrImg && !qrImg.complete) {
            qrImg.onload = () => window.print();
            qrImg.onerror = () => window.print();
            return;
        }
        window.print();
    }

    document.addEventListener('focusout', (e) => {
        const target = e.target;
        if (!target || target.tagName !== 'INPUT') return;
        const id = (target.id || '').toLowerCase();
        if (id.includes('nama')) {
            const formatted = (target.value || '')
                .trim()
                .replace(/\s+/g, ' ')
                .toLowerCase()
                .replace(/(^|\s)\S/g, (l) => l.toUpperCase());
            if (formatted && target.value !== formatted) {
                target.value = formatted;
                target.dispatchEvent(new Event('input', { bubbles: true }));
            }
        } else if (id.includes('email')) {
            const lower = (target.value || '').trim().toLowerCase();
            if (lower && target.value !== lower) {
                target.value = lower;
                target.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    });

    // =========================================================================
    // OFFLINE-FIRST REGISTRATION & SYNC HANDLERS
    // =========================================================================
    window.__sfLastOfflineRecord = null;

    function sfToggleForceOffline() {
        if (!window.sfOffline) return;
        const next = !window.sfOffline.isForcedOffline();
        window.sfOffline.setForcedOffline(next);
        sfUpdateOfflineBar();
    }

    function sfUpdateOfflineBar() {
        const bar = document.getElementById('sf-offline-bar');
        const dot = document.getElementById('sf-net-dot');
        const txt = document.getElementById('sf-net-text');
        const badge = document.getElementById('sf-pending-badge');
        const btn = document.getElementById('sf-sync-now-btn');
        const forceBtn = document.getElementById('sf-force-offline-btn');
        if (!bar || !window.sfOffline) return;

        const forced = window.sfOffline.isForcedOffline();
        const online = window.sfOffline.isEffectivelyOnline();
        const pending = window.sfOffline.getPendingCount();

        if (online) {
            bar.style.background = pending > 0 ? '#fffbeb' : '#f0fdf4';
            bar.style.borderColor = pending > 0 ? '#fcd34d' : '#bbf7d0';
            bar.style.color = pending > 0 ? '#92400e' : '#15803d';
            if (dot) dot.style.background = pending > 0 ? '#f59e0b' : '#22c55e';
            if (txt) txt.textContent = pending > 0 ? 'Online (Menunggu Upload)' : 'Online';
        } else {
            bar.style.background = '#fef2f2';
            bar.style.borderColor = '#fecaca';
            bar.style.color = '#b91c1c';
            if (dot) dot.style.background = '#dc2626';
            if (txt) txt.textContent = forced
                ? 'Mode Offline Aktif (Manual) — Data Disimpan Lokal'
                : 'Tidak Ada Internet — Data Disimpan Lokal';
        }

        if (forceBtn) {
            forceBtn.textContent = forced ? 'Kembali Online' : 'Paksa Offline';
            forceBtn.style.background = forced ? '#15803d' : '#ffffff';
            forceBtn.style.color = forced ? '#ffffff' : '#374151';
            forceBtn.style.borderColor = forced ? '#15803d' : '#d1d5db';
        }

        if (badge) {
            if (pending > 0) {
                badge.textContent = pending + ' Pending';
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }
        if (btn) {
            btn.style.display = (online && pending > 0) ? 'inline-block' : 'none';
        }
    }

    async function sfManualSyncOffline() {
        if (!window.sfOffline) return;
        const btn = document.getElementById('sf-sync-now-btn');
        if (btn) { btn.disabled = true; btn.textContent = 'Mengupload...'; }
        const res = await window.sfOffline.syncNow();
        if (btn) { btn.disabled = false; btn.textContent = 'Sync Sekarang'; }
        sfUpdateOfflineBar();
        if (res && res.synced > 0) {
            alert(res.synced + ' data offline berhasil diupload ke server!');
        }
    }

    function sfReadFormInputValue(keyword) {
        const els = document.querySelectorAll('#sf-reg-form input, #sf-reg-form select');
        for (const el of els) {
            const key = ((el.id || '') + ' ' + (el.name || '') + ' ' + (el.getAttribute('wire:model') || '') + ' ' + (el.getAttribute('wire:model.live') || '') + ' ' + (el.getAttribute('wire:model.blur') || '')).toLowerCase();
            if (key.includes(keyword)) {
                return (el.value || '').trim();
            }
        }
        return '';
    }

    function sfSaveOfflineFromForm() {
        if (!window.sfOffline) return;
        const nama = sfReadFormInputValue('nama');
        const email = sfReadFormInputValue('email');
        const telpon = sfReadFormInputValue('telpon');
        const jumlah = sfReadFormInputValue('jumlah') || '1';
        const cetak = sfReadFormInputValue('cetak') || '1';
        const txType = sfReadFormInputValue('transaction_type') || 'tunai';
        const eventIdRaw = sfReadFormInputValue('event_id');
        const eventId = eventIdRaw ? parseInt(eventIdRaw, 10) : null;

        if (!nama) {
            alert('Mohon isi Nama terlebih dahulu.');
            return;
        }

        const record = window.sfOffline.addOfflineRegistration({
            event_id: eventId,
            nama,
            email,
            telpon,
            jumlah,
            cetak,
            transaction_type: txType,
        });
        window.__sfLastOfflineRecord = record;

        const qrDataUrl = window.sfOffline.makeQrDataUrl(record.gallery_url, 240);
        const card = document.getElementById('sf-reg-form-card');
        const panel = document.getElementById('sf-offline-success-panel');
        if (card) card.style.display = 'none';
        if (panel) {
            document.getElementById('sf-off-queue').textContent = record.queue_number;
            document.getElementById('sf-off-album').textContent = record.album_id;
            document.getElementById('sf-off-link').textContent = record.gallery_url;
            const qrImg = document.getElementById('sf-off-qr-img');
            if (qrImg && qrDataUrl) qrImg.src = qrDataUrl;
            panel.style.display = 'flex';
        }
        sfUpdateOfflineBar();
        if (sfIsBtEnabled() && sfIsBtAutoPrint() && sfIsBtConnected()) {
            setTimeout(() => sfPrintOfflineReceipt(), 300);
        }
    }

    async function sfPrintOfflineReceipt() {
        const rec = window.__sfLastOfflineRecord;
        if (!rec) return;
        const photoData = sfGetStoredPhoto();

        // Buat sementara element area agar fungsi sfPrintViaBluetooth() bisa dipakai ulang
        let temp = document.getElementById('sf-receipt-print-area');
        let createdTemp = false;
        if (!temp) {
            temp = document.createElement('div');
            temp.id = 'sf-receipt-print-area';
            temp.style.display = 'none';
            document.body.appendChild(temp);
            createdTemp = true;
        }
        temp.setAttribute('data-barcode', rec.album_id);
        temp.setAttribute('data-logo', SF_RECEIPT_LOGO_URL);
        temp.setAttribute('data-event', rec.event_name || 'Snap Fun Photobooth');
        temp.setAttribute('data-nama', rec.nama || '');
        temp.setAttribute('data-cetak', String(rec.cetak || 0));
        temp.setAttribute('data-queue', rec.queue_number || '');
        temp.setAttribute('data-gallery', rec.gallery_url || '');
        temp.setAttribute('data-photo-enabled', photoData ? '1' : '0');

        if (sfIsBtEnabled() && (sfIsBtConnected() || navigator.bluetooth || navigator.serial)) {
            await sfPrintViaBluetooth();
        } else {
            alert('Hubungkan printer Bluetooth / COM terlebih dahulu lewat ikon gerigi pojok kanan atas untuk mencetak saat offline.');
        }

        if (createdTemp && temp.parentNode) {
            temp.parentNode.removeChild(temp);
        }
    }

    function sfResetAfterOffline() {
        window.__sfLastOfflineRecord = null;
        sfSetStoredPhoto('');
        const panel = document.getElementById('sf-offline-success-panel');
        const card = document.getElementById('sf-reg-form-card');
        if (panel) panel.style.display = 'none';
        if (card) card.style.display = 'block';
        document.getElementById('sf-reg-form')?.reset();
    }

    document.addEventListener('submit', (e) => {
        if (!e.target || e.target.id !== 'sf-reg-form') return;
        const online = window.sfOffline ? window.sfOffline.isEffectivelyOnline() : navigator.onLine;
        if (!online) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            sfSaveOfflineFromForm();
        } else {
            // Safeguard untuk kondisi "Wi-Fi nyala tapi tidak ada internet" (lie-fi):
            // jika dalam 4 detik halaman belum pindah ke sukses, cek server; jika unreachable, simpan lokal otomatis!
            const submitAt = Date.now();
            window.__sfLastSubmitAttempt = submitAt;
            setTimeout(async () => {
                if (window.__sfLastSubmitAttempt !== submitAt) return;
                if (document.getElementById('sf-receipt-print-area')) return;
                if (document.getElementById('sf-offline-success-panel')?.style.display === 'flex') return;
                if (window.sfOffline) {
                    const reachable = await window.sfOffline.checkConnectivity(true);
                    if (!reachable && document.getElementById('sf-reg-form-card')?.style.display !== 'none') {
                        sfSaveOfflineFromForm();
                    }
                }
            }, 3500);
        }
    }, true);

    window.addEventListener('sf-offline-updated', sfUpdateOfflineBar);
    window.addEventListener('sf-offline-synced', () => sfUpdateOfflineBar());

    document.addEventListener('livewire:initialized', () => {
        if (window.sfOffline) {
            window.sfOffline.registerServiceWorker();
            window.sfOffline.refreshBootstrap();
            if (navigator.onLine && window.sfOffline.getPendingCount() > 0) {
                window.sfOffline.syncNow();
            }
        }
        sfUpdateOfflineBar();
        sfUpdateBtUi();
        sfAutoReconnectPrinter();
        // Bersihkan foto lama jika halaman dibuka ulang pada form registrasi baru
        if (document.getElementById('sf-reg-photo-box')) {
            sfSetStoredPhoto('');
        } else {
            sfInitReceiptView();
        }

        if ("Notification" in window) {
            if (Notification.permission !== "granted" && Notification.permission !== "denied") {
                Notification.requestPermission();
            }
        }

        let notificationSent = false;
        let rafPending = false;

        const observer = new MutationObserver(() => {
            if (!rafPending) {
                rafPending = true;
                requestAnimationFrame(() => {
                    rafPending = false;
                    sfInitReceiptView();
                });
            }

            const tracker = document.querySelector('.queue-tracker');
            if (tracker) {
                const ahead = parseInt(tracker.getAttribute('data-ahead'));
                
                if (ahead === 1 && !notificationSent) {
                    if ("Notification" in window && Notification.permission === "granted") {
                        new Notification("Giliran Kamu Sebentar Lagi!", {
                            body: "Hanya sisa 1 antrean lagi. Harap bersiap menuju photobooth.",
                            icon: "{{ asset('img/Pinpin-01.png') }}"
                        });
                        notificationSent = true;
                    }
                } else if (ahead > 1) {
                    notificationSent = false;
                }
            }
        });

        const livewireComponent = document.querySelector('[wire\\:id]');
        if (livewireComponent) {
            observer.observe(livewireComponent, { childList: true, subtree: true });
        }
    });
</script>
