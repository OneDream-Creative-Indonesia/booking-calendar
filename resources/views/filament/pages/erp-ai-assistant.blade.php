<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap gap-2">
            @foreach ([
                'Ringkasan semua data',
                'Pendapatan & laba bulan ini?',
                'Booking hari ini & paket terpopuler?',
                'Stok apa yang menipis?',
                'Jadwal event terdekat?',
                'Total PO bulan ini?',
                'Status aset & peralatan?',
            ] as $prompt)
                <button
                    type="button"
                    wire:click="askQuick(@js($prompt))"
                    class="rounded-full border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                >
                    {{ $prompt }}
                </button>
            @endforeach
            <button
                type="button"
                wire:click="clearChat"
                class="ml-auto rounded-full border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300"
            >
                Reset Chat
            </button>
        </div>

        <x-filament::section>
            <div class="max-h-[480px] space-y-3 overflow-y-auto pr-1">
                @foreach ($messages as $msg)
                    <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[85%] rounded-2xl px-4 py-3 text-sm leading-relaxed whitespace-pre-line {{ $msg['role'] === 'user' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100' }}">
                            {!! nl2br(preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', e($msg['text']))) !!}
                            <div class="mt-1 text-[10px] opacity-65">{{ $msg['time'] ?? '' }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <form wire:submit.prevent="send" class="mt-4 flex gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                <input
                    type="text"
                    wire:model="question"
                    placeholder="Tanyakan sesuatu tentang data Studio, Photobooth, Event, Aset, Stok, atau Keuangan..."
                    class="w-full rounded-xl border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />
                <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                    Kirim
                </x-filament::button>
            </form>
        </x-filament::section>

        <div class="text-xs text-gray-500">
            Khusus <strong>Super Admin</strong>. Berjalan otomatis dengan data real-time database (dan otomatis menggunakan Gemini AI jika <code>GEMINI_API_KEY</code> diisi di <code>.env</code>).
        </div>
    </div>
</x-filament-panels::page>
