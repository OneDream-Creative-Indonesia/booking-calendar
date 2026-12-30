<x-filament-panels::page>
    @php $s = $this->summary; @endphp

    <div class="mb-4 flex flex-wrap items-end gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Tanggal Mulai</label>
            <input type="date" wire:model.live="startDate" class="rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Tanggal Selesai</label>
            <input type="date" wire:model.live="endDate" class="rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
        </div>
        <div class="text-xs text-gray-500 dark:text-gray-400">
            Khusus <strong>Super Admin</strong> — Data keuangan ini tidak ditampilkan ke role lain.
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-filament::section>
            <div class="text-xs font-medium text-gray-500">Pendapatan Booking Studio</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">Rp {{ number_format($s['booking_revenue'], 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-gray-500">{{ $s['booking_count'] }} booking aktif</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-medium text-gray-500">Estimasi Pendapatan Event ERP</div>
            <div class="mt-1 text-2xl font-bold text-blue-600">Rp {{ number_format($s['erp_event_revenue'], 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-gray-500">{{ $s['erp_event_count'] }} event</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-medium text-gray-500">Pengeluaran Procurement (PO)</div>
            <div class="mt-1 text-2xl font-bold text-rose-600">Rp {{ number_format($s['procurement_expense'], 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-gray-500">{{ $s['procurement_count'] }} PO disetujui / diterima</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs font-medium text-gray-500">Laba Bersih Estimasi</div>
            <div class="mt-1 text-2xl font-bold {{ $s['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                Rp {{ number_format($s['net_profit'], 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-gray-500">Total masuk − PO</div>
        </x-filament::section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
        <x-filament::section>
            <x-slot name="heading">Nilai Aset & Inventori</x-slot>
            <div class="space-y-3 text-sm">
                <div class="flex items-center justify-between border-b border-gray-100 pb-2 dark:border-gray-800">
                    <span class="text-gray-600 dark:text-gray-400">Total Nilai Aset Aktif</span>
                    <span class="font-semibold">Rp {{ number_format($s['total_asset_value'], 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-gray-600 dark:text-gray-400">Total Nilai Stok Inventori</span>
                    <span class="font-semibold">Rp {{ number_format($s['total_inventory_value'], 0, ',', '.') }}</span>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Event ERP Terdekat</x-slot>
            @forelse ($s['upcoming_events'] as $ev)
                <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-gray-800">
                    <div>
                        <div class="font-semibold">{{ $ev->name }}</div>
                        <div class="text-xs text-gray-500">{{ $ev->start_date?->format('d M Y') }} – {{ $ev->end_date?->format('d M Y') }} • {{ $ev->location ?: '-' }}</div>
                    </div>
                    <div class="text-xs font-semibold text-blue-600">
                        Rp {{ number_format((float) $ev->expected_revenue, 0, ',', '.') }}
                    </div>
                </div>
            @empty
                <div class="text-sm text-gray-500">Belum ada event ERP mendatang.</div>
            @endforelse
        </x-filament::section>
    </div>

    <div class="mt-4">
        <x-filament::section>
            <x-slot name="heading">Peringatan Stok Menipis</x-slot>
            @if ($s['low_stock_items']->isEmpty())
                <div class="text-sm text-emerald-600">Semua stok inventori aman di atas batas minimum.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 dark:border-gray-700">
                                <th class="py-2">Kode</th>
                                <th class="py-2">Nama Barang</th>
                                <th class="py-2">Stok</th>
                                <th class="py-2">Min Stok</th>
                                <th class="py-2 text-right">Harga Satuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($s['low_stock_items'] as $item)
                                <tr class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                                    <td class="py-2 font-mono text-xs">{{ $item->code }}</td>
                                    <td class="py-2 font-medium">{{ $item->name }}</td>
                                    <td class="py-2 font-semibold text-rose-600">{{ $item->stock }} {{ $item->uom?->name }}</td>
                                    <td class="py-2">{{ $item->min_stock }}</td>
                                    <td class="py-2 text-right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
