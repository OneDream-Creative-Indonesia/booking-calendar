<x-filament-panels::page>
@php
    $canUpdateTicket = auth()->user()?->can('update_ticketing');
    $canDeleteTicket = auth()->user()?->can('delete_ticketing');
    $isSuperAdmin = auth()->user()?->hasRole('super_admin') ?? false;
    $albumsMap = $this->albumsMap;
    $snapLinkBase = rtrim(config('services.snaplink.url') ?: 'https://send.snapfunstudio.id', '/');
    $receiptLogoUrl = asset('img/logo/snapfun-booth-receipt.png');
@endphp

    <style>
        @media print {
            @page {
                size: 58mm auto;
                margin: 0;
            }
            body * {
                visibility: hidden !important;
            }
            #sf-admin-receipt-print-area,
            #sf-admin-receipt-print-area * {
                visibility: visible !important;
            }
            #sf-admin-receipt-print-area {
                position: fixed !important;
                left: 50% !important;
                top: 0 !important;
                transform: translateX(-50%) !important;
                width: 48mm !important;
                max-width: 48mm !important;
                padding: 1.5mm 1mm !important;
                margin: 0 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                background: #ffffff !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>

    <!-- Tombol Bulk Delete -->
    @if($canDeleteTicket && count($selectedTickets) > 0)
        <div class="p-4 bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 rounded-xl flex items-center justify-between mb-4">
            <span class="font-bold text-gray-700 dark:text-gray-200">{{ count($selectedTickets) }} Tiket Terpilih</span>
            <x-filament::button wire:click="deleteSelected" color="danger" icon="heroicon-o-trash">
                Hapus Terpilih
            </x-filament::button>
        </div>
    @endif

    <!-- LOOPING SEMUA EVENT -->
    @foreach($this->events as $event)
        @php
            $totalOrang = (int) $event->ticketings->sum('jumlah');
            $totalCetak = (int) $event->ticketings->sum('cetak');
            $totalAdditional = (int) $event->ticketings->sum('additional');
            $totalTransaksi = $event->ticketings->count();
            
            $hargaStrip = (float) ($event->strip_price ?? 0);
            $hargaAdd = $event->is_additional_active ? (float) ($event->additional_price ?? 0) : 0;
            
            $pendapatanStrip = $hargaStrip * $totalCetak;
            $pendapatanAdd = $hargaAdd * $totalAdditional;
            $totalPendapatan = $pendapatanStrip + $pendapatanAdd;

            $sharePercent = (float) ($event->revenue_share_percent ?? 0);
            $bagiHasilPanitia = $sharePercent > 0 ? round($totalPendapatan * ($sharePercent / 100)) : 0;
            $panitiaSlug = $event->slug ?: $event->id;
            $panitiaUrl = url('/panitia/' . $panitiaSlug);
            $panitiaPin = trim((string) ($event->panitia_pin ?? ''));
            $isBgActive = (bool) ($event->is_background_active ?? true);

            $modalPerCetak = (float) ($event->modal_per_cetak ?? 0);
            $totalModalCetak = $modalPerCetak * $totalCetak;
            $rawPengeluaran = $event->pengeluaran_items ?? [];
            if (is_string($rawPengeluaran)) {
                $rawPengeluaran = json_decode($rawPengeluaran, true) ?: [];
            }
            $pengeluaranItems = is_array($rawPengeluaran) ? $rawPengeluaran : [];
            $totalPengeluaran = collect($pengeluaranItems)->sum(fn ($item) => (float) ($item['nominal'] ?? 0));
            $labaBersih = $totalPendapatan - $bagiHasilPanitia - $totalModalCetak - $totalPengeluaran;
        @endphp

        <div class="bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 rounded-xl overflow-hidden mb-6">
            
            <!-- HEADER FOLDER EVENT -->
            <div class="p-4 bg-gray-50 dark:bg-white/5 border-b border-gray-200 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
                
                <div class="flex items-center gap-3">
                    <input type="checkbox" wire:click="toggleSelectAll({{ $event->id }})" class="rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-600 cursor-pointer w-4 h-4">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">
                            {{ $event->nama_event }} - {{ $event->tanggal_event ? \Carbon\Carbon::parse($event->tanggal_event)->translatedFormat('d F Y') : '-' }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Harga Strip: Rp {{ number_format($hargaStrip, 0, ',', '.') }}
                            @if($event->is_additional_active)
                                | Additional: Rp {{ number_format($hargaAdd, 0, ',', '.') }}
                            @endif
                            @if($sharePercent > 0)
                                | Bagi Hasil Panitia: {{ $sharePercent }}%
                            @endif
                            @if($panitiaPin !== '')
                                | PIN Panitia: <span class="font-semibold text-primary-600 dark:text-primary-400">{{ $panitiaPin }}</span>
                            @endif
                            @if($isSuperAdmin && $modalPerCetak > 0)
                                | Modal/Cetak: <span class="font-semibold">Rp {{ number_format($modalPerCetak, 0, ',', '.') }}</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    
@if($canUpdateTicket)
                    <!-- TOMBOL EDIT EVENT -->
                    <x-filament::button 
                        wire:click="mountAction('editEvent', { id: {{ $event->id }} })"
                        color="gray"
                        size="sm"
                        icon="heroicon-o-pencil-square"
                        outlined
                    >
                        Edit
                    </x-filament::button>
@endif

@if($isSuperAdmin)
                    <!-- TOMBOL PENGELUARAN & MODAL PER CETAK (KHUSUS SUPER ADMIN) -->
                    <x-filament::button 
                        wire:click="mountAction('manageFinance', { id: {{ $event->id }} })"
                        color="success"
                        size="sm"
                        icon="heroicon-o-banknotes"
                        outlined
                    >
                        Pengeluaran & Modal
                    </x-filament::button>
@endif

                    <!-- TOMBOL EXPORT CSV -->
                    <x-filament::button 
                        wire:click="exportCsv({{ $event->id }})"
                        color="info"
                        size="sm"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Export CSV
                    </x-filament::button>

@if($canUpdateTicket)
                    <!-- TOMBOL ACTIVE/INACTIVE -->
                    <x-filament::button 
                        wire:click="toggleEventActive({{ $event->id }})"
                        color="{{ $event->is_active ? 'success' : 'gray' }}"
                        size="sm"
                    >
                        {{ $event->is_active ? 'Active' : 'Inactive' }}
                    </x-filament::button>
@else
                    <span class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-semibold {{ $event->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300' }}">
                        {{ $event->is_active ? 'Active' : 'Inactive' }}
                    </span>
@endif

                    <!-- TOMBOL ANTREAN -->
                    <x-filament::button 
                        href="/antrian/{{ $event->slug }}" 
                        tag="a" 
                        target="_blank" 
                        color="gray" 
                        size="sm"
                        icon="heroicon-o-tv"
                        outlined
                    >
                        Antrean
                    </x-filament::button>

                    <!-- TOMBOL LIVE PREVIEW PANITIA -->
                    <x-filament::button 
                        href="{{ $panitiaUrl }}" 
                        tag="a" 
                        target="_blank" 
                        color="warning" 
                        size="sm"
                        icon="heroicon-o-presentation-chart-line"
                    >
                        Live Panitia
                    </x-filament::button>

                    <!-- TOMBOL SALIN LINK PANITIA -->
                    <x-filament::button 
                        type="button"
                        color="gray" 
                        size="sm"
                        icon="heroicon-o-link"
                        outlined
                        data-url="{{ $panitiaUrl }}"
                        data-info="{{ $panitiaUrl . ($panitiaPin ? ' (PIN: ' . $panitiaPin . ')' : '') }}"
                        x-on:click="
                            navigator.clipboard.writeText($el.dataset.url);
                            new FilamentNotification()
                                .title('Link Live Panitia berhasil disalin!')
                                .body($el.dataset.info)
                                .success()
                                .duration(3000)
                                .send();
                        "
                    >
                        Salin Link Panitia
                    </x-filament::button>

@if($canDeleteTicket)
                    <!-- TOMBOL HAPUS EVENT -->
                    <x-filament::button 
                        wire:click="deleteEvent({{ $event->id }})"
                        wire:confirm="Yakin ingin menghapus Event ini beserta seluruh tiketnya? (Folder GDrive dijamin tetap aman)"
                        color="danger"
                        size="sm"
                        icon="heroicon-o-trash"
                        outlined
                    >
                        Hapus
                    </x-filament::button>
@endif

                </div>

            </div>

            <!-- DASHBOARD RINGKASAN REALTIME PER EVENT -->
            <div class="p-4 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-white/10 grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200/70 dark:border-white/10">
                    <div class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Jumlah Pengunjung</div>
                    <div class="text-xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $totalOrang }} <span class="text-xs font-medium text-gray-500">Orang</span></div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $totalTransaksi }} Registrasi Antrean</div>
                </div>
                <div class="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200/70 dark:border-white/10">
                    <div class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Jumlah Cetak</div>
                    <div class="text-xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $totalCetak }} <span class="text-xs font-medium text-gray-500">Strip</span></div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Rp {{ number_format($pendapatanStrip, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200/70 dark:border-white/10">
                    <div class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Jumlah Additional</div>
                    <div class="text-xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $totalAdditional }} <span class="text-xs font-medium text-gray-500">Add</span></div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Rp {{ number_format($pendapatanAdd, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-primary-50/60 dark:bg-primary-950/30 border border-primary-200 dark:border-primary-800">
                    <div class="text-xs font-semibold text-primary-600 dark:text-primary-400 uppercase">Total Pendapatan</div>
                    <div class="text-xl font-extrabold text-primary-600 dark:text-primary-400 mt-1">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
                    @if($sharePercent > 0)
                        <div class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mt-0.5">
                            Bagi Hasil Panitia ({{ $sharePercent }}%): Rp {{ number_format($bagiHasilPanitia, 0, ',', '.') }}
                        </div>
                    @else
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Update Realtime Otomatis</div>
                    @endif
                </div>
            </div>

            @if($isSuperAdmin)
            <!-- RINGKASAN KEUANGAN & LABA BERSIH (KHUSUS SUPER ADMIN) -->
            <div class="p-4 bg-gray-50/70 dark:bg-white/[0.03] border-b border-gray-200 dark:border-white/10">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        Perhitungan Laba Bersih (Super Admin)
                    </span>
                    <button
                        type="button"
                        wire:click="mountAction('manageFinance', { id: {{ $event->id }} })"
                        class="text-xs font-semibold hover:underline cursor-pointer"
                        style="color: #0284c7;"
                    >
                        + Atur Modal & Pengeluaran
                    </button>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="p-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-white/10">
                        <div class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Modal Cetak</div>
                        <div class="text-lg font-extrabold text-gray-900 dark:text-white mt-1">
                            Rp {{ number_format($totalModalCetak, 0, ',', '.') }}
                        </div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ $totalCetak }} Strip × Rp {{ number_format($modalPerCetak, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-white/10">
                        <div class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Pengeluaran Event</div>
                        <div class="text-lg font-extrabold mt-1" style="color: #dc2626;">
                            Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
                        </div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            @if(count($pengeluaranItems) > 0)
                                {{ count($pengeluaranItems) }} item pengeluaran
                            @else
                                Belum ada pengeluaran
                            @endif
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-white/10">
                        <div class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Bagi Hasil Panitia</div>
                        <div class="text-lg font-extrabold text-gray-900 dark:text-white mt-1">
                            Rp {{ number_format($bagiHasilPanitia, 0, ',', '.') }}
                        </div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ $sharePercent }}% dari Omzet
                        </div>
                    </div>

                    <div
                        class="p-3 rounded-xl border"
                        style="{{ $labaBersih >= 0 ? 'background: rgba(22, 163, 74, 0.08); border-color: rgba(22, 163, 74, 0.35);' : 'background: rgba(220, 38, 38, 0.08); border-color: rgba(220, 38, 38, 0.35);' }}"
                    >
                        <div
                            class="text-xs font-bold uppercase"
                            style="color: {{ $labaBersih >= 0 ? '#15803d' : '#b91c1c' }};"
                        >
                            Laba Bersih
                        </div>
                        <div
                            class="text-xl font-extrabold mt-1"
                            style="color: {{ $labaBersih >= 0 ? '#16a34a' : '#dc2626' }};"
                        >
                            {{ $labaBersih < 0 ? '-Rp ' . number_format(abs($labaBersih), 0, ',', '.') : 'Rp ' . number_format($labaBersih, 0, ',', '.') }}
                        </div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            Omzet − Modal − Pengeluaran{{ $bagiHasilPanitia > 0 ? ' − Bagi Hasil' : '' }}
                        </div>
                    </div>
                </div>

                @if(count($pengeluaranItems) > 0)
                    <div class="mt-3 pt-2.5 border-t border-gray-200/70 dark:border-white/10 flex flex-wrap gap-2">
                        @foreach($pengeluaranItems as $pItem)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-300">
                                <span class="font-medium">{{ $pItem['keterangan'] ?? 'Pengeluaran' }}:</span>
                                <span class="font-bold" style="color: #dc2626;">Rp {{ number_format((float) ($pItem['nominal'] ?? 0), 0, ',', '.') }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
            @endif
            
            <!-- TABEL ANTREAN -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-white/10 text-gray-500 dark:text-gray-400 font-semibold">
                        <tr>
                            <th class="p-3 w-10"></th>
                            <th class="p-3">Nama</th>
                            <th class="p-3 text-center">Antrian</th>
                            <th class="p-3 text-center">Orang</th>
                            <th class="p-3 text-center">Cetak</th>
                            <th class="p-3 text-center">Add</th>
                            @if($isBgActive)
                                <th class="p-3 text-center">Background</th>
                            @endif
                            <th class="p-3 text-center">Foto</th>
                            <th class="p-3 text-center">Print</th>
                            <th class="p-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse($event->ticketings as $ticket)
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition">
                                <td class="p-3">
                                    <input type="checkbox" wire:model.live="selectedTickets" value="{{ $ticket->id }}" class="rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-600 cursor-pointer">
                                </td>
                                
                                <!-- KOLOM NAMA + TOMBOL SALIN -->
                                @php
                                    $formattedNama = \App\Livewire\TicketingForms::formatTitleCaseName($ticket->nama);
                                @endphp
                                <td class="p-3 text-gray-800 dark:text-gray-200 font-medium">
                                    <div class="inline-flex items-center gap-1.5" x-data="{ copied: false }">
                                        <span>{{ $formattedNama }}</span>
                                        <button
                                            type="button"
                                            data-nama="{{ $formattedNama }}"
                                            x-on:click="
                                                navigator.clipboard.writeText($el.dataset.nama);
                                                copied = true;
                                                new FilamentNotification()
                                                    .title('Nama disalin: ' + $el.dataset.nama)
                                                    .success()
                                                    .duration(1500)
                                                    .send();
                                                setTimeout(() => copied = false, 1500);
                                            "
                                            class="text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 transition cursor-pointer p-1 rounded-md hover:bg-gray-100 dark:hover:bg-white/10"
                                            title="Salin Nama"
                                        >
                                            <svg x-show="!copied" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                            </svg>
                                            <svg x-show="copied" x-cloak class="w-4 h-4" style="color: #16a34a;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>

                                <!-- KOLOM ANTRIAN -->
                                <td class="p-3 text-center text-gray-700 dark:text-gray-300 font-bold">
                                    {{ $ticket->queue_number }}
                                </td>
                                
                                <!-- KOLOM ORANG (+ / -) -->
                                <td class="p-3 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        @if($canUpdateTicket)
                                        <button type="button" wire:click="updateCounter({{ $ticket->id }}, 'jumlah', -1)" class="inline-flex items-center justify-center w-6 h-6 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-white/10 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 12H6"/></svg>
                                        </button>
                                        @endif
                                        <span class="w-6 text-center font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $ticket->jumlah ?? 0 }}
                                        </span>
                                        @if($canUpdateTicket)
                                        <button type="button" wire:click="updateCounter({{ $ticket->id }}, 'jumlah', 1)" class="inline-flex items-center justify-center w-6 h-6 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-white/10 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6"/></svg>
                                        </button>
                                        @endif
                                    </div>
                                </td>

                                <!-- KOLOM CETAK (+ / -) -->
                                <td class="p-3 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        @if($canUpdateTicket)
                                        <button type="button" wire:click="updateCounter({{ $ticket->id }}, 'cetak', -1)" class="inline-flex items-center justify-center w-6 h-6 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-white/10 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 12H6"/></svg>
                                        </button>
                                        @endif
                                        <span class="w-6 text-center font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $ticket->cetak ?? 0 }}
                                        </span>
                                        @if($canUpdateTicket)
                                        <button type="button" wire:click="updateCounter({{ $ticket->id }}, 'cetak', 1)" class="inline-flex items-center justify-center w-6 h-6 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-white/10 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6"/></svg>
                                        </button>
                                        @endif
                                    </div>
                                </td>

                                <!-- KOLOM ADD (+ / -) -->
                                <td class="p-3 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        @if($canUpdateTicket)
                                        <button type="button" wire:click="updateCounter({{ $ticket->id }}, 'additional', -1)" class="inline-flex items-center justify-center w-6 h-6 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-white/10 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 12H6"/></svg>
                                        </button>
                                        @endif
                                        <span class="w-6 text-center font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $ticket->additional ?? 0 }}
                                        </span>
                                        @if($canUpdateTicket)
                                        <button type="button" wire:click="updateCounter({{ $ticket->id }}, 'additional', 1)" class="inline-flex items-center justify-center w-6 h-6 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-white/10 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6"/></svg>
                                        </button>
                                        @endif
                                    </div>
                                </td>

                                <!-- KOLOM BACKGROUND (1 & 2, HANYA BISA PILIH SATU, ROLE EVENT_VIEWER BISA AKSES) -->
                                @if($isBgActive)
                                <td class="p-3 text-center">
                                    <div class="inline-flex items-center justify-center gap-3" x-data="{ bg: {{ (int) ($ticket->bg_choice ?? 0) }} }">
                                        <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                            <input
                                                type="checkbox"
                                                x-bind:checked="bg === 1"
                                                x-on:click="bg = (bg === 1 ? 0 : 1); $wire.selectBackground({{ $ticket->id }}, 1)"
                                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-600 w-4 h-4 cursor-pointer"
                                            >
                                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">1</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                            <input
                                                type="checkbox"
                                                x-bind:checked="bg === 2"
                                                x-on:click="bg = (bg === 2 ? 0 : 2); $wire.selectBackground({{ $ticket->id }}, 2)"
                                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-600 w-4 h-4 cursor-pointer"
                                            >
                                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">2</span>
                                        </label>
                                    </div>
                                </td>
                                @endif
                                
                                <td class="p-3 text-center">
                                    <input type="checkbox" wire:click="toggleStatus({{ $ticket->id }}, 'is_foto')" {{ $ticket->is_foto ? 'checked' : '' }} class="rounded border-gray-300 text-green-600 focus:ring-green-600 w-5 h-5 cursor-pointer">
                                </td>
                                <td class="p-3 text-center">
                                    <input type="checkbox" @if($canUpdateTicket) wire:click="toggleStatus({{ $ticket->id }}, 'is_print')" @else disabled @endif {{ $ticket->is_print ? 'checked' : '' }} class="rounded border-gray-300 text-purple-600 focus:ring-purple-600 w-5 h-5 {{ $canUpdateTicket ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}">
                                </td>
                                
                                <!-- KOLOM AKSI (ICON BUTTONS BERWARNA) -->
                                @php
                                    $rawEventDate = $event->getRawOriginal('tanggal_event') ?: ($event->tanggal_event ? \Carbon\Carbon::parse($event->tanggal_event)->format('Y-m-d') : '');
                                    $albumGroupKey = trim($event->nama_event . ' - ' . $rawEventDate);
                                    $qNum = (int) preg_replace('/\D+/', '', (string) ($ticket->queue_number ?? '0'));
                                    $qPad = str_pad((string) $qNum, 2, '0', STR_PAD_LEFT);
                                    $albumNameKey = mb_strtolower(trim($qPad . ' ' . $formattedNama), 'UTF-8');
                                    $albumNameRawKey = mb_strtolower(trim($qPad . ' ' . ($ticket->nama ?? '')), 'UTF-8');
                                    $ticketAlbumId = $albumsMap[$albumGroupKey . '||' . $albumNameKey]
                                        ?? $albumsMap[$albumGroupKey . '||' . $albumNameRawKey]
                                        ?? '';
                                    $ticketGalleryUrl = $ticketAlbumId !== ''
                                        ? ($snapLinkBase . '/gallery/' . $ticketAlbumId)
                                        : url('/photobooth');
                                    $ticketBarcode = $ticketAlbumId !== ''
                                        ? strtoupper($ticketAlbumId)
                                        : strtoupper((string) ($ticket->queue_number ?: 'SNAPFUN'));
                                @endphp
                                <td class="p-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- ICON PRINT STRUK -->
                                        <button
                                            type="button"
                                            title="Print Struk"
                                            style="color: #0f766e;"
                                            data-event="{{ $event->nama_event }}"
                                            data-nama="{{ $formattedNama }}"
                                            data-cetak="{{ (int) ($ticket->cetak ?? 0) }}"
                                            data-queue="{{ $ticket->queue_number }}"
                                            data-barcode="{{ $ticketBarcode }}"
                                            data-gallery="{{ $ticketGalleryUrl }}"
                                            x-on:click="window.sfOpenAdminReceipt($el.dataset)"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-gray-100 dark:hover:bg-white/10 transition cursor-pointer"
                                        >
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z"/>
                                            </svg>
                                        </button>

                                        <!-- ICON PANGGIL ANTREAN -->
                                        <div x-data="{ status: '{{ $ticket->status }}' }">
                                            <button
                                                type="button"
                                                x-show="status === 'menunggu'"
                                                title="Panggil Antrean"
                                                style="color: #0284c7;"
                                                x-on:click="
                                                    status = 'dipanggil';
                                                    $wire.panggilAntrean({{ $ticket->id }});
                                                "
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-gray-100 dark:hover:bg-white/10 transition cursor-pointer"
                                            >
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 010 12.728M16.463 8.288a5.25 5.25 0 010 7.424M6.75 8.25l4.72-4.72a.75.75 0 011.28.53v15.88a.75.75 0 01-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.01 9.01 0 012.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75z"/>
                                                </svg>
                                            </button>

                                            <span
                                                x-show="status !== 'menunggu'"
                                                x-cloak
                                                title="Sudah Dipanggil"
                                                style="color: #16a34a;"
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg"
                                            >
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </span>
                                        </div>

@if($canUpdateTicket)
                                        <!-- ICON EDIT TIAP LIST -->
                                        <a
                                            href="{{ url('/admin/ticketings/' . $ticket->id . '/edit') }}"
                                            title="Edit Data"
                                            style="color: #d97706;"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-gray-100 dark:hover:bg-white/10 transition"
                                        >
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                                            </svg>
                                        </a>
@endif

@if($canDeleteTicket)
                                        <!-- ICON HAPUS TIAP LIST -->
                                        <button
                                            type="button"
                                            title="Hapus Data"
                                            style="color: #dc2626;"
                                            wire:click="deleteTicket({{ $ticket->id }})"
                                            wire:confirm="Yakin ingin menghapus antrean {{ $ticket->nama }}?"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-gray-100 dark:hover:bg-white/10 transition cursor-pointer"
                                        >
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                            </svg>
                                        </button>
@endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isBgActive ? 10 : 9 }}" class="p-6 text-center text-gray-500">Belum ada antrean di event ini.</td>
                            </tr>
                        @endforelse
                    </tbody>

                    <!-- FOOTER TOTAL DI BAGIAN BAWAH LIST -->
                    <tfoot class="bg-gray-50 dark:bg-white/5 border-t-2 border-gray-200 dark:border-white/10 font-bold text-gray-800 dark:text-gray-200">
                        <tr>
                            <td colspan="3" class="p-3 text-right uppercase text-xs tracking-wider text-gray-500 dark:text-gray-400">
                                Total Keseluruhan:
                            </td>
                            <td class="p-3 text-center">
                                {{ $totalOrang }} Orang
                            </td>
                            <td class="p-3 text-center">
                                {{ $totalCetak }} Cetak
                            </td>
                            <td class="p-3 text-center">
                                {{ $totalAdditional }} Add
                            </td>
                            <td colspan="{{ $isBgActive ? 4 : 3 }}" class="p-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-x-4 gap-y-1">
                                    <div>
                                        <span class="text-xs font-normal text-gray-500 dark:text-gray-400 mr-1.5">
                                            Total Pendapatan:
                                        </span>
                                        <span class="text-base font-extrabold text-primary-600 dark:text-primary-400">
                                            Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    @if($isSuperAdmin)
                                        <div>
                                            <span class="text-xs font-normal text-gray-500 dark:text-gray-400 mr-1.5">
                                                Laba Bersih:
                                            </span>
                                            <span class="text-base font-extrabold" style="color: {{ $labaBersih >= 0 ? '#16a34a' : '#dc2626' }};">
                                                {{ $labaBersih < 0 ? '-Rp ' . number_format(abs($labaBersih), 0, ',', '.') : 'Rp ' . number_format($labaBersih, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endforeach

    <x-filament-actions::modals />

    <!-- MODAL PRINT STRUK DARI LIST REGISTRASI -->
    <div
        wire:ignore
        id="sf-admin-receipt-modal"
        onclick="if(event.target === this) window.sfCloseAdminReceipt()"
        style="display:none;position:fixed;inset:0;z-index:80;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;padding:16px;"
    >
        <div style="background:#ffffff;color:#111827;width:100%;max-width:360px;max-height:92vh;overflow-y:auto;border-radius:16px;padding:18px;box-shadow:0 20px 50px rgba(0,0,0,0.3);">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <div style="font-size:15px;font-weight:800;">Print Struk Antrean</div>
                <button type="button" onclick="window.sfCloseAdminReceipt()" style="border:0;background:#f3f4f6;color:#374151;width:28px;height:28px;border-radius:8px;font-weight:800;cursor:pointer;">✕</button>
            </div>

            <!-- PREVIEW STRUK 58MM -->
            <div
                id="sf-admin-receipt-print-area"
                style="font-family:'Courier New',Courier,monospace;color:#000000;background:#ffffff;width:100%;max-width:270px;margin:0 auto;padding:12px 10px;border:1px dashed #9ca3af;border-radius:10px;text-align:center;box-sizing:border-box;"
            >
                <div style="display:flex;justify-content:center;margin-bottom:4px;">
                    <img
                        id="sf-admin-r-logo"
                        src="{{ $receiptLogoUrl }}"
                        alt="SnapFun Booth"
                        style="width:155px;max-width:85%;height:auto;display:block;object-fit:contain;"
                    >
                </div>
                <div id="sf-admin-r-event" style="font-size:11px;font-weight:700;margin-top:2px;"></div>
                <div id="sf-admin-r-sub" style="font-size:11px;font-weight:700;margin-top:2px;"></div>

                <hr style="border:0;border-top:1px dashed #111111;margin:8px 0;">

                <div style="font-size:10px;font-weight:700;letter-spacing:1px;">NOMOR ANTREAN</div>
                <div id="sf-admin-r-queue" style="font-size:28px;font-weight:900;letter-spacing:2px;line-height:1.1;margin:2px 0 4px 0;"></div>

                <hr style="border:0;border-top:1px dashed #111111;margin:8px 0;">

                <div style="font-size:11px;font-weight:800;margin-bottom:4px;">Scan QR untuk Soft File</div>
                <div style="display:flex;justify-content:center;margin:4px 0;">
                    <img
                        id="sf-admin-r-qr"
                        src=""
                        alt="QR Code"
                        style="width:150px;height:150px;object-fit:contain;display:block;"
                    >
                </div>
                <div id="sf-admin-r-barcode" style="font-size:11px;font-weight:900;letter-spacing:2px;margin-top:2px;"></div>

                <hr style="border:0;border-top:1px dashed #111111;margin:8px 0;">
                <div style="font-size:10px;font-weight:700;">Terima kasih sudah foto bareng!</div>
                <div style="font-size:10px;">@snapfunstudio</div>
            </div>

            <div id="sf-admin-r-feedback" style="display:none;font-size:11px;font-weight:700;padding:7px 10px;border-radius:8px;margin-top:10px;text-align:center;"></div>

            <!-- TOMBOL AKSI PRINT -->
            <div style="display:flex;flex-direction:column;gap:8px;margin-top:12px;">
                <button
                    type="button"
                    onclick="window.sfAdminPrintBrowser()"
                    style="width:100%;background:#111827;color:#ffffff;border:0;border-radius:10px;padding:10px 14px;font-size:13px;font-weight:800;cursor:pointer;"
                >
                    Print Struk (Browser / Thermal)
                </button>
                <div style="display:flex;gap:8px;">
                    <button
                        type="button"
                        onclick="window.sfAdminPrintBt()"
                        style="flex:1;background:#1759CA;color:#ffffff;border:0;border-radius:10px;padding:9px 10px;font-size:12px;font-weight:700;cursor:pointer;"
                    >
                        Bluetooth (58mm)
                    </button>
                    <button
                        type="button"
                        id="sf-admin-serial-btn"
                        onclick="window.sfAdminPrintSerial()"
                        style="flex:1;background:#0f766e;color:#ffffff;border:0;border-radius:10px;padding:9px 10px;font-size:12px;font-weight:700;cursor:pointer;"
                    >
                        COM / USB
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const LOGO_URL = @json($receiptLogoUrl);
            const BT_SERVICES = [
                '000018f0-0000-1000-8000-00805f9b34fb',
                'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
                '0000ffe0-0000-1000-8000-00805f9b34fb',
                '49535343-fe7d-4ae5-8fa9-9fafd205e455',
                '0000ff00-0000-1000-8000-00805f9b34fb',
                '0000ae30-0000-1000-8000-00805f9b34fb',
            ];
            let currentData = null;
            let btDevice = null;
            let btChar = null;
            let serialPort = null;

            function setFeedback(msg, isError) {
                const el = document.getElementById('sf-admin-r-feedback');
                if (!el) return;
                el.textContent = msg;
                el.style.display = 'block';
                el.style.background = isError ? '#fef2f2' : '#f0fdf4';
                el.style.color = isError ? '#b91c1c' : '#15803d';
                el.style.border = isError ? '1px solid #fecaca' : '1px solid #bbf7d0';
            }

            function encodeAscii(str) {
                const clean = String(str || '').replace(/[^\x20-\x7E\n]/g, ' ');
                const arr = [];
                for (let i = 0; i < clean.length; i++) arr.push(clean.charCodeAt(i));
                return arr;
            }

            function qrBytes(dataStr) {
                const data = encodeAscii(dataStr);
                const storeLen = data.length + 3;
                return [
                    0x1B, 0x61, 0x01,
                    0x1D, 0x28, 0x6B, 0x04, 0x00, 0x31, 0x41, 0x32, 0x00,
                    0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x43, 0x05,
                    0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x45, 0x30,
                    0x1D, 0x28, 0x6B, storeLen & 0xff, (storeLen >> 8) & 0xff, 0x31, 0x50, 0x30, ...data,
                    0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x51, 0x30,
                ];
            }

            function imageToRaster(url, maxWidth) {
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
                            const data = ctx.getImageData(0, 0, width, height).data;
                            const bytesPerRow = width / 8;
                            const out = [0x1D, 0x76, 0x30, 0x00, bytesPerRow & 0xff, (bytesPerRow >> 8) & 0xff, height & 0xff, (height >> 8) & 0xff];
                            for (let y = 0; y < height; y++) {
                                for (let bx = 0; bx < bytesPerRow; bx++) {
                                    let b = 0;
                                    for (let bit = 0; bit < 8; bit++) {
                                        const idx = (y * width + bx * 8 + bit) * 4;
                                        const gray = 0.299 * data[idx] + 0.587 * data[idx + 1] + 0.114 * data[idx + 2];
                                        if (gray < 128) b |= (0x80 >> bit);
                                    }
                                    out.push(b);
                                }
                            }
                            resolve(out);
                        } catch (e) { resolve([]); }
                    };
                    img.onerror = () => resolve([]);
                    img.src = url;
                });
            }

            async function writeToPrinter(bytes, mode) {
                if (mode === 'serial') {
                    const writer = serialPort.writable.getWriter();
                    try {
                        for (let i = 0; i < bytes.length; i += 256) {
                            await writer.write(bytes.slice(i, i + 256));
                            await new Promise((r) => setTimeout(r, 8));
                        }
                    } finally { writer.releaseLock(); }
                    return;
                }
                const canAck = Boolean(btChar.properties.write);
                const chunk = canAck ? 40 : 20;
                const delay = canAck ? 12 : 30;
                for (let i = 0; i < bytes.length; i += chunk) {
                    const slice = bytes.slice(i, i + chunk);
                    if (canAck) {
                        if (typeof btChar.writeValueWithResponse === 'function') await btChar.writeValueWithResponse(slice);
                        else await btChar.writeValue(slice);
                    } else {
                        await btChar.writeValueWithoutResponse(slice);
                    }
                    await new Promise((r) => setTimeout(r, delay));
                }
            }

            async function sendEscPos(mode) {
                if (!currentData) return;
                const top = [0x1B, 0x40, 0x1B, 0x61, 0x01];
                const logo = await imageToRaster(LOGO_URL, 288);
                if (logo.length) {
                    top.push(...logo, ...encodeAscii('\n'));
                } else {
                    top.push(0x1B, 0x45, 0x01, 0x1D, 0x21, 0x01, ...encodeAscii('SNAPFUN BOOTH\n'), 0x1D, 0x21, 0x00);
                }
                top.push(0x1B, 0x45, 0x01, ...encodeAscii((currentData.event || 'Snap Fun') + '\n'), 0x1B, 0x45, 0x00);
                top.push(...encodeAscii((currentData.nama ? currentData.nama + ' | ' : '') + (currentData.cetak || '0') + ' Cetak\n'));
                top.push(...encodeAscii('--------------------------------\n'));
                top.push(...encodeAscii('NOMOR ANTREAN\n'));
                top.push(0x1B, 0x45, 0x01, 0x1D, 0x21, 0x22, ...encodeAscii((currentData.queue || '-') + '\n'));
                top.push(0x1D, 0x21, 0x00, 0x1B, 0x45, 0x00, ...encodeAscii('--------------------------------\n'));

                await writeToPrinter(new Uint8Array(top), mode);
                await new Promise((r) => setTimeout(r, 450));

                const bottom = [
                    0x1B, 0x40, 0x1B, 0x61, 0x01, 0x1B, 0x45, 0x01,
                    ...encodeAscii('Scan QR untuk Soft File\n\n'),
                    0x1B, 0x45, 0x00,
                    ...qrBytes(currentData.gallery || ''),
                    0x1B, 0x45, 0x01,
                    ...encodeAscii('\n' + (currentData.barcode || '') + '\n'),
                    0x1B, 0x45, 0x00,
                    ...encodeAscii('--------------------------------\n'),
                    ...encodeAscii('Terima kasih sudah foto bareng!\n@snapfunstudio\n\n\n\n'),
                ];
                await writeToPrinter(new Uint8Array(bottom), mode);
            }

            window.sfOpenAdminReceipt = function (dataset) {
                currentData = {
                    event: dataset.event || '',
                    nama: dataset.nama || '',
                    cetak: dataset.cetak || '0',
                    queue: dataset.queue || '-',
                    barcode: dataset.barcode || '',
                    gallery: dataset.gallery || '',
                };
                document.getElementById('sf-admin-r-event').textContent = currentData.event;
                document.getElementById('sf-admin-r-sub').textContent = (currentData.nama ? currentData.nama + ' • ' : '') + currentData.cetak + ' Cetak';
                document.getElementById('sf-admin-r-queue').textContent = currentData.queue;
                document.getElementById('sf-admin-r-barcode').textContent = currentData.barcode;
                document.getElementById('sf-admin-r-qr').src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=6&data=' + encodeURIComponent(currentData.gallery);
                const fb = document.getElementById('sf-admin-r-feedback');
                if (fb) fb.style.display = 'none';
                const serialBtn = document.getElementById('sf-admin-serial-btn');
                if (serialBtn) serialBtn.style.display = navigator.serial ? 'inline-block' : 'none';
                document.getElementById('sf-admin-receipt-modal').style.display = 'flex';
            };

            window.sfCloseAdminReceipt = function () {
                document.getElementById('sf-admin-receipt-modal').style.display = 'none';
            };

            window.sfAdminPrintBrowser = function () {
                const qr = document.getElementById('sf-admin-r-qr');
                if (qr && !qr.complete) {
                    qr.onload = () => window.print();
                    qr.onerror = () => window.print();
                    return;
                }
                window.print();
            };

            window.sfAdminPrintBt = async function () {
                if (!navigator.bluetooth) {
                    setFeedback('Browser tidak mendukung Web Bluetooth. Gunakan Chrome/Edge atau tombol Print Struk.', true);
                    return;
                }
                try {
                    if (!btDevice || !btDevice.gatt || !btDevice.gatt.connected || !btChar) {
                        setFeedback('Memilih printer Bluetooth...', false);
                        btDevice = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: BT_SERVICES });
                        const server = await btDevice.gatt.connect();
                        const services = await server.getPrimaryServices();
                        btChar = null;
                        for (const svc of services) {
                            try {
                                const chars = await svc.getCharacteristics();
                                for (const ch of chars) {
                                    if (ch.properties.write || ch.properties.writeWithoutResponse) { btChar = ch; break; }
                                }
                                if (btChar) break;
                            } catch (e) {}
                        }
                        if (!btChar) { setFeedback('Karakteristik printer BLE tidak ditemukan.', true); return; }
                    }
                    setFeedback('Mencetak ke ' + (btDevice.name || 'Printer Bluetooth') + '...', false);
                    await sendEscPos('bt');
                    setFeedback('Struk berhasil dicetak via Bluetooth!', false);
                } catch (err) {
                    setFeedback('Gagal Bluetooth: ' + (err?.message || err), true);
                }
            };

            window.sfAdminPrintSerial = async function () {
                if (!navigator.serial) {
                    setFeedback('Web Serial hanya tersedia di Chrome/Edge desktop.', true);
                    return;
                }
                try {
                    if (!serialPort || !serialPort.writable) {
                        setFeedback('Memilih port COM / USB...', false);
                        serialPort = await navigator.serial.requestPort();
                        await serialPort.open({ baudRate: 9600 });
                    }
                    setFeedback('Mencetak ke port COM / USB...', false);
                    await sendEscPos('serial');
                    setFeedback('Struk berhasil dicetak via COM / USB!', false);
                } catch (err) {
                    setFeedback('Gagal COM / USB: ' + (err?.message || err), true);
                }
            };
        })();
    </script>
</x-filament-panels::page>