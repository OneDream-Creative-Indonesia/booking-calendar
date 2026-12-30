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

    {{-- Infografis Visual (Chart.js dengan ukuran eksplisit agar tidak collapse) --}}
    @if($showInfographic)
        @php
            $info = $this->getInfographic();
            $chartData = $this->getChartData();
        @endphp
        <x-filament::section heading="Infografis {{ $this->getPeriodLabel() }}" collapsible>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;">
                @foreach([
                    ['Total Pengunjung', number_format($info['visitors'], 0, ',', '.') . ' orang', '#1759CA'],
                    ['Jumlah Booking', number_format($info['bookings'], 0, ',', '.'), '#4F46E5'],
                    ['Total Pendapatan', \App\Services\BookingReportService::rupiah($info['revenue']), '#059669'],
                    ['Dibatalkan', number_format($info['cancelled'], 0, ',', '.'), '#E11D48'],
                ] as [$label, $value, $colorHex])
                    <div style="padding:16px;border-radius:12px;border:1px solid rgba(128,128,128,0.2);">
                        <div style="font-size:12px;color:#6b7280;">{{ $label }}</div>
                        <div style="margin-top:4px;font-size:20px;font-weight:700;color:{{ $colorHex }};">{{ $value }}</div>
                    </div>
                @endforeach
            </div>

            <div
                wire:ignore
                x-data="eStatementCharts(@js($chartData))"
                x-init="init()"
                x-on:e-statement-charts-updated.window="update($event.detail.data)"
                style="margin-top:20px;display:flex;flex-direction:column;gap:20px;"
            >
                <div style="padding:16px;border-radius:12px;border:1px solid rgba(128,128,128,0.22);">
                    <div style="margin-bottom:10px;font-size:14px;font-weight:600;">Tren Pendapatan &amp; Jumlah Booking Harian</div>
                    <div style="position:relative;width:100%;height:280px;">
                        <canvas x-ref="trendCanvas" style="width:100%;height:280px;display:block;"></canvas>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;">
                    <div style="padding:16px;border-radius:12px;border:1px solid rgba(128,128,128,0.22);">
                        <div style="margin-bottom:10px;font-size:14px;font-weight:600;">Proporsi Paket Dipilih</div>
                        <div style="position:relative;width:100%;height:270px;">
                            <canvas x-ref="pkgCanvas" style="width:100%;height:270px;display:block;"></canvas>
                        </div>
                    </div>

                    <div style="padding:16px;border-radius:12px;border:1px solid rgba(128,128,128,0.22);">
                        <div style="margin-bottom:10px;font-size:14px;font-weight:600;">Background Terfavorit</div>
                        <div style="position:relative;width:100%;height:270px;">
                            <canvas x-ref="bgCanvas" style="width:100%;height:270px;display:block;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>

        @once
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
            <script>
                function eStatementCharts(initialData) {
                    return {
                        data: initialData || {},
                        trendChart: null,
                        pkgChart: null,
                        bgChart: null,
                        palette: ['#1759CA', '#10B981', '#F59E0B', '#EC4899', '#8B5CF6', '#06B6D4', '#EF4444', '#64748B'],
                        init() {
                            const tryRender = () => {
                                if (typeof Chart === 'undefined') {
                                    setTimeout(tryRender, 120);
                                    return;
                                }
                                requestAnimationFrame(() => this.render());
                            };
                            tryRender();
                        },
                        render() {
                            if (this.trendChart) { this.trendChart.destroy(); this.trendChart = null; }
                            if (this.pkgChart) { this.pkgChart.destroy(); this.pkgChart = null; }
                            if (this.bgChart) { this.bgChart.destroy(); this.bgChart = null; }

                            const trendLabels = Array.isArray(this.data.trendLabels) ? this.data.trendLabels : [];
                            const trendRevenue = (this.data.trendRevenue || []).map(Number);
                            const trendCount = (this.data.trendCount || []).map(Number);
                            const pkgLabels = Array.isArray(this.data.pkgLabels) ? this.data.pkgLabels : [];
                            const pkgValues = (this.data.pkgValues || []).map(Number);
                            const bgLabels = Array.isArray(this.data.bgLabels) ? this.data.bgLabels : [];
                            const bgValues = (this.data.bgValues || []).map(Number);

                            if (this.$refs.trendCanvas) {
                                this.trendChart = new Chart(this.$refs.trendCanvas.getContext('2d'), {
                                    type: 'bar',
                                    data: {
                                        labels: trendLabels,
                                        datasets: [
                                            {
                                                label: 'Pendapatan (Rp)',
                                                data: trendRevenue,
                                                backgroundColor: 'rgba(16, 185, 129, 0.85)',
                                                borderColor: '#059669',
                                                borderWidth: 1,
                                                borderRadius: 6,
                                                minBarLength: 4,
                                                yAxisID: 'y',
                                                order: 2,
                                            },
                                            {
                                                label: 'Jumlah Booking',
                                                data: trendCount,
                                                type: 'line',
                                                borderColor: '#1759CA',
                                                backgroundColor: '#1759CA',
                                                borderWidth: 2.5,
                                                pointRadius: 4,
                                                pointHoverRadius: 6,
                                                tension: 0.3,
                                                fill: false,
                                                yAxisID: 'y1',
                                                order: 1,
                                            },
                                        ],
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        animation: { duration: 350 },
                                        interaction: { mode: 'index', intersect: false },
                                        scales: {
                                            y: {
                                                type: 'linear',
                                                position: 'left',
                                                beginAtZero: true,
                                                ticks: {
                                                    callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID'),
                                                },
                                            },
                                            y1: {
                                                type: 'linear',
                                                position: 'right',
                                                beginAtZero: true,
                                                ticks: { precision: 0 },
                                                grid: { drawOnChartArea: false },
                                            },
                                        },
                                    },
                                });
                            }

                            if (this.$refs.pkgCanvas) {
                                this.pkgChart = new Chart(this.$refs.pkgCanvas.getContext('2d'), {
                                    type: 'doughnut',
                                    data: {
                                        labels: pkgLabels.length ? pkgLabels : ['Belum ada data'],
                                        datasets: [{
                                            data: pkgValues.length ? pkgValues : [1],
                                            backgroundColor: pkgValues.length ? this.palette : ['#d1d5db'],
                                            borderWidth: 2,
                                        }],
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        animation: { duration: 350 },
                                        plugins: {
                                            legend: { position: 'bottom' },
                                        },
                                    },
                                });
                            }

                            if (this.$refs.bgCanvas) {
                                this.bgChart = new Chart(this.$refs.bgCanvas.getContext('2d'), {
                                    type: 'bar',
                                    data: {
                                        labels: bgLabels.length ? bgLabels : ['Belum ada data'],
                                        datasets: [{
                                            label: 'Dipilih (booking)',
                                            data: bgValues.length ? bgValues : [0],
                                            backgroundColor: 'rgba(245, 158, 11, 0.85)',
                                            borderColor: '#D97706',
                                            borderWidth: 1,
                                            borderRadius: 6,
                                            minBarLength: 4,
                                        }],
                                    },
                                    options: {
                                        indexAxis: 'y',
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        animation: { duration: 350 },
                                        plugins: { legend: { display: false } },
                                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
                                    },
                                });
                            }
                        },
                        update(newData) {
                            this.data = newData || this.data;
                            requestAnimationFrame(() => this.render());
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
