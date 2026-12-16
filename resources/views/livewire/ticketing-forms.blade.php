<div class="flex flex-col items-center p-4 text-gray-900 dark:bg-gray-900 dark:text-white">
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
                width: 58mm !important;
                max-width: 58mm !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                margin: 0 auto !important;
                padding: 2mm 2.5mm !important;
            }
        }
    </style>

    @if (!$isSuccess)
        <!-- HALAMAN FORM INPUT -->
        <div class="w-full max-w-3xl p-8 bg-white rounded-lg shadow dark:bg-gray-800 sf-no-print">
            <h2 class="mb-4 font-bold text-center text-xl sm:text-2xl md:text-3xl">
                Silahkan Masukan Data Kamu
            </h2>

            <form wire:submit.prevent="submit" class="space-y-6">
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

                            <label
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 cursor-pointer hover:bg-gray-100"
                            >
                                <span>Upload / Kamera HP</span>
                                <input type="file" accept="image/*" capture="user" class="hidden" onchange="sfHandlePhotoUpload(event)">
                            </label>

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
                            onclick="sfPrintReceipt()"
                            style="background-color: #111827; color: #ffffff; border: 0; font-weight: 800; font-size: 0.95rem; padding: 0.85rem 1.25rem; border-radius: 12px; width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(17, 24, 39, 0.2); cursor: pointer;"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" style="width: 19px; height: 19px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                            </svg>
                            <span>Print Receipt (Struk & Barcode)</span>
                        </button>

                        @if($this->isReceiptPhotoActive)
                            <div class="flex gap-2">
                                <label
                                    style="flex: 1; background-color: #ffffff; color: #111827; border: 1.5px solid #d1d5db; font-weight: 700; font-size: 0.8rem; padding: 0.6rem 0.75rem; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer;"
                                >
                                    <span>Ambil / Ganti Foto Receipt</span>
                                    <input type="file" accept="image/*" capture="user" class="hidden" onchange="sfHandlePhotoUpload(event)">
                                </label>
                                <button
                                    type="button"
                                    onclick="sfToggleReceiptPreview()"
                                    style="background-color: #f3f4f6; color: #374151; border: 1px solid #d1d5db; font-weight: 700; font-size: 0.8rem; padding: 0.6rem 0.85rem; border-radius: 10px; cursor: pointer;"
                                >
                                    Preview
                                </button>
                            </div>
                        @else
                            <button
                                type="button"
                                onclick="sfToggleReceiptPreview()"
                                style="background-color: #f3f4f6; color: #374151; border: 1px solid #d1d5db; font-weight: 700; font-size: 0.8rem; padding: 0.6rem 0.85rem; border-radius: 10px; cursor: pointer;"
                            >
                                Preview Struk Receipt
                            </button>
                        @endif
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
                    <div id="sf-receipt-print-area" data-barcode="{{ $barcodeValue }}" data-photo-enabled="{{ $this->isReceiptPhotoActive ? '1' : '0' }}">
                        <div style="font-size: 15px; font-weight: 900; letter-spacing: 1px;">SNAP FUN STUDIO</div>
                        <div style="font-size: 11px; font-weight: 700; margin-top: 2px;">{{ $this->event_name }}</div>
                        <div style="font-size: 10px; margin-top: 2px;">{{ $this->registered_at ?: now()->format('d/m/Y H:i') }}</div>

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

                        <!-- DETAIL TRANSAKSI -->
                        <div class="sf-receipt-row">
                            <span>Nama</span>
                            <strong style="text-align: right;">{{ $this->nama }}</strong>
                        </div>
                        <div class="sf-receipt-row">
                            <span>Orang / Cetak</span>
                            <strong>{{ (int) $this->jumlah }} Org / {{ (int) $this->cetak }} Strip</strong>
                        </div>
                        <div class="sf-receipt-row">
                            <span>Pembayaran</span>
                            <strong>{{ strtoupper((string) ($this->transaction_type ?? '-')) }}</strong>
                        </div>

                        <hr class="sf-receipt-divider">

                        <!-- QR CODE & BARCODE LINK HASIL FOTO -->
                        <div style="font-size: 10px; font-weight: 800; margin-bottom: 4px;">SCAN QR UNTUK HASIL FOTO</div>
                        <div style="display: flex; justify-content: center; margin: 4px 0;">
                            <img
                                id="sf-receipt-qr-img"
                                src="{{ $qrImageUrl }}"
                                alt="QR Code {{ $barcodeValue }}"
                                style="width: 145px; height: 145px; object-fit: contain; display: block;"
                            >
                        </div>

                        <!-- 1D BARCODE (CODE-39 SVG) -->
                        <div id="sf-receipt-barcode-svg" style="margin: 6px auto 2px auto; display: flex; justify-content: center;"></div>
                        <div style="font-size: 12px; font-weight: 900; letter-spacing: 2px;">{{ $barcodeValue }}</div>
                        <div style="font-size: 9px; word-break: break-all; margin-top: 2px;">{{ $galleryUrl }}</div>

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
                errEl.textContent = 'Browser tidak mendukung kamera langsung. Silakan gunakan tombol "Upload / Kamera HP".';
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
                errEl.textContent = 'Tidak dapat membuka kamera (' + (err.message || 'izin ditolak') + '). Gunakan tombol "Upload / Kamera HP".';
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

    function sfHandlePhotoUpload(event) {
        const file = event.target?.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                const dataUrl = sfProcessImageToThermal(img, img.width, img.height, false);
                sfSetStoredPhoto(dataUrl);
                sfStopCamera();
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
        event.target.value = '';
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
        if (regWrap && regImg) {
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
        if (receiptSlot && receiptImg) {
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

        const clean = '*' + String(text || 'SNAPFUN').toUpperCase().replace(/[^0-9A-Z\-\.\s]/g, '') + '*';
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

    function sfInitReceiptView() {
        const area = document.getElementById('sf-receipt-print-area');
        if (!area) return;
        const code = area.getAttribute('data-barcode') || 'SNAPFUN';
        sfRenderCode39Barcode('sf-receipt-barcode-svg', code);
        if (area.getAttribute('data-photo-enabled') === '1') {
            sfSyncPhotoPreviews();
        }
    }

    function sfPrintReceipt() {
        sfInitReceiptView();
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

    document.addEventListener('livewire:initialized', () => {
        sfSyncPhotoPreviews();
        sfInitReceiptView();

        if ("Notification" in window) {
            if (Notification.permission !== "granted" && Notification.permission !== "denied") {
                Notification.requestPermission();
            }
        }

        let notificationSent = false;

        const observer = new MutationObserver(() => {
            sfInitReceiptView();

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
