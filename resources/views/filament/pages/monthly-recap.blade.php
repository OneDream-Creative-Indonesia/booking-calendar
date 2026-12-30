<x-filament-panels::page>
    {{-- Pilih periode (Bulan/Tahun atau Rentang Tanggal) --}}
    <x-filament::section>
        <div class="flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="block mb-1 font-medium">Bulan</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="selectedMonth">
                        @foreach($this->getMonthOptions() as $num => $label)
                            <option value="{{ $num }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <label class="text-sm">
                <span class="block mb-1 font-medium">Tahun</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="selectedYear">
                        @foreach($this->getYearOptions() as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <x-filament::button wire:click="pullData" icon="heroicon-m-cloud-arrow-down">Tarik Data</x-filament::button>

            <div class="mx-1 hidden h-9 w-px bg-gray-200 dark:bg-gray-700 md:block"></div>

            <label class="text-sm">
                <span class="block mb-1 font-medium">Dari Tanggal</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model="startDate" />
                </x-filament::input.wrapper>
            </label>
            <label class="text-sm">
                <span class="block mb-1 font-medium">Sampai Tanggal</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model="endDate" />
                </x-filament::input.wrapper>
            </label>
            <x-filament::button wire:click="applyDateRange" color="warning" icon="heroicon-m-funnel">Terapkan Rentang</x-filament::button>

            <x-filament::button wire:click="toggleInfographic" color="gray" icon="heroicon-m-chart-bar">
                {{ $showInfographic ? 'Sembunyikan Infografis' : 'Lihat Infografis' }}
            </x-filament::button>

            <span class="ml-auto text-sm text-gray-500">Periode: <strong>{{ $this->getPeriodLabel() }}</strong></span>
        </div>
    </x-filament::section>

    {{-- Infografis Visual (Chart.js) --}}
    @if($showInfographic)
        @php
            $info = $this->getInfographic();
            $chartData = $this->getChartData();
        @endphp
        <x-filament::section heading="Infografis {{ $this->getPeriodLabel() }}" collapsible>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach([
                    ['Total Pengunjung', number_format($info['visitors'], 0, ',', '.') . ' orang', 'text-blue-600'],
                    ['Jumlah Booking', number_format($info['bookings'], 0, ',', '.'), 'text-indigo-600'],
                    ['Total Pendapatan', \App\Services\BookingReportService::rupiah($info['revenue']), 'text-emerald-600'],
                    ['Dibatalkan', number_format($info['cancelled'], 0, ',', '.'), 'text-rose-600'],
                ] as [$label, $value, $colorClass])
                    <div class="p-4 rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                        <div class="text-xs text-gray-500">{{ $label }}</div>
                        <div class="mt-1 text-xl font-bold {{ $colorClass }}">{{ $value }}</div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2" wire:ignore x-data="eStatementCharts(@js($chartData))" x-init="init()" x-on:e-statement-charts-updated.window="update($event.detail.data)">
                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700 lg:col-span-2">
                    <h4 class="mb-3 text-sm font-semibold">Tren Pendapatan & Jumlah Booking Harian</h4>
                    <div class="relative h-64">
                        <canvas x-ref="trendCanvas"></canvas>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <h4 class="mb-3 text-sm font-semibold">Proporsi Paket Dipilih</h4>
                    <div class="relative h-64">
                        <canvas x-ref="pkgCanvas"></canvas>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <h4 class="mb-3 text-sm font-semibold">Background Terfavorit</h4>
                    <div class="relative h-64">
                        <canvas x-ref="bgCanvas"></canvas>
                    </div>
                </div>
            </div>
        </x-filament::section>

        @once
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
            <script>
                function eStatementCharts(initialData) {
                    return {
                        data: initialData,
                        trendChart: null,
                        pkgChart: null,
                        bgChart: null,
                        init() {
                            const wait = () => {
                                if (typeof Chart === 'undefined') {
                                    setTimeout(wait, 100);
                                    return;
                                }
                                this.render();
                            };
                            wait();
                        },
                        palette: ['#1759CA', '#10B981', '#F59E0B', '#EC4899', '#8B5CF6', '#06B6D4', '#EF4444', '#64748B'],
                        render() {
                            if (this.trendChart) this.trendChart.destroy();
                            if (this.pkgChart) this.pkgChart.destroy();
                            if (this.bgChart) this.bgChart.destroy();

                            if (this.$refs.trendCanvas) {
                                this.trendChart = new Chart(this.$refs.trendCanvas, {
                                    type: 'bar',
                                    data: {
                                        labels: this.data.trendLabels || [],
                                        datasets: [
                                            {
                                                label: 'Pendapatan (Rp)',
                                                data: this.data.trendRevenue || [],
                                                backgroundColor: 'rgba(16, 185, 129, 0.75)',
                                                borderRadius: 6,
                                                yAxisID: 'y',
                                            },
                                            {
                                                label: 'Jumlah Booking',
                                                data: this.data.trendCount || [],
                                                type: 'line',
                                                borderColor: '#1759CA',
                                                backgroundColor: '#1759CA',
                                                tension: 0.3,
                                                yAxisID: 'y1',
                                            },
                                        ],
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        interaction: { mode: 'index', intersect: false },
                                        scales: {
                                            y: { type: 'linear', position: 'left', beginAtZero: true },
                                            y1: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false } },
                                        },
                                    },
                                });
                            }

                            if (this.$refs.pkgCanvas) {
                                this.pkgChart = new Chart(this.$refs.pkgCanvas, {
                                    type: 'doughnut',
                                    data: {
                                        labels: this.data.pkgLabels || [],
                                        datasets: [{
                                            data: this.data.pkgValues || [],
                                            backgroundColor: this.palette,
                                        }],
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: { legend: { position: 'bottom' } },
                                    },
                                });
                            }

                            if (this.$refs.bgCanvas) {
                                this.bgChart = new Chart(this.$refs.bgCanvas, {
                                    type: 'bar',
                                    data: {
                                        labels: this.data.bgLabels || [],
                                        datasets: [{
                                            label: 'Dipilih (booking)',
                                            data: this.data.bgValues || [],
                                            backgroundColor: 'rgba(245, 158, 11, 0.85)',
                                            borderRadius: 6,
                                        }],
                                    },
                                    options: {
                                        indexAxis: 'y',
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: { legend: { display: false } },
                                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
                                    },
                                });
                            }
                        },
                        update(newData) {
                            this.data = newData || this.data;
                            this.render();
                        },
                    };
                }
            </script>
        @endonce
    @endif

    {{-- Tabel booking --}}
    {{ $this->table }}

    {{-- Arsip XML bulanan --}}
    @php $recaps = $this->getRecapFiles(); @endphp
    @if(count($recaps))
        <x-filament::section heading="Arsip Rekap XML" collapsible collapsed>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                @foreach($recaps as $recap)
                    <div class="flex items-center justify-between p-3 rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                        <div>
                            <div class="font-medium">{{ $recap['title'] }}</div>
                            <div class="text-xs text-gray-500">{{ $recap['size'] }}</div>
                        </div>
                        <x-filament::button size="sm" wire:click="downloadRecap('{{ $recap['path'] }}')" icon="heroicon-m-arrow-down-tray">XML</x-filament::button>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
