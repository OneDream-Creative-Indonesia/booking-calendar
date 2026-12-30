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

    {{-- Infografis Visual Native SVG (100% instan, tanpa CDN / Alpine race condition) --}}
    @if($showInfographic)
        @php
            $info = $this->getInfographic();
            $chartData = $this->getChartData();
            $palette = ['#1759CA', '#10B981', '#F59E0B', '#EC4899', '#8B5CF6', '#06B6D4', '#EF4444', '#64748B'];

            $trendLabels = $chartData['trendLabels'] ?? [];
            $trendRev = $chartData['trendRevenue'] ?? [];
            $trendCnt = $chartData['trendCount'] ?? [];
            $nTrend = count($trendLabels);
            $maxRev = max(1, !empty($trendRev) ? max($trendRev) : 1);
            $maxCnt = max(1, !empty($trendCnt) ? max($trendCnt) : 1);

            $pkgLabels = $chartData['pkgLabels'] ?? [];
            $pkgVals = $chartData['pkgValues'] ?? [];
            $pkgTotal = max(1, array_sum($pkgVals));

            $bgLabels = $chartData['bgLabels'] ?? [];
            $bgVals = $chartData['bgValues'] ?? [];
            $maxBg = max(1, !empty($bgVals) ? max($bgVals) : 1);
        @endphp

        <x-filament::section heading="Infografis {{ $this->getPeriodLabel() }}" collapsible>
            {{-- KPI Cards --}}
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

            <div style="margin-top:20px;display:flex;flex-direction:column;gap:20px;">
                {{-- 1. Grafik Tren Pendapatan & Jumlah Booking Harian (SVG Bar + Line Chart) --}}
                <div style="padding:16px;border-radius:12px;border:1px solid rgba(128,128,128,0.22);">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;">
                        <div style="font-size:14px;font-weight:700;">Tren Pendapatan &amp; Jumlah Booking Harian</div>
                        <div style="display:flex;gap:14px;font-size:12px;color:#6b7280;">
                            <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:12px;height:12px;border-radius:3px;background:#10B981;display:inline-block;"></span>Pendapatan (Rp)</span>
                            <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:12px;height:3px;background:#1759CA;display:inline-block;"></span>Jumlah Booking</span>
                        </div>
                    </div>

                    @if($nTrend === 0)
                        <div style="padding:28px;text-align:center;font-size:13px;color:#6b7280;">Belum ada data booking pada periode ini.</div>
                    @else
                        @php
                            $svgW = max(760, $nTrend * 58);
                            $svgH = 260;
                            $padL = 78;
                            $padR = 40;
                            $padT = 22;
                            $padB = 46;
                            $plotW = $svgW - $padL - $padR;
                            $plotH = $svgH - $padT - $padB;
                            $step = $plotW / max(1, $nTrend);
                            $barW = min(30, max(12, $step * 0.56));
                            $linePts = [];
                        @endphp
                        <div style="width:100%;overflow-x:auto;">
                            <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" style="width:100%;min-width:680px;height:260px;display:block;">
                                {{-- Grid horizontal --}}
                                @for($g = 0; $g <= 4; $g++)
                                    @php
                                        $gy = $padT + ($plotH * ($g / 4));
                                        $revTick = $maxRev * (1 - $g / 4);
                                        $cntTick = round($maxCnt * (1 - $g / 4));
                                    @endphp
                                    <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" stroke="rgba(128,128,128,0.2)" stroke-width="1" />
                                    <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#6b7280">{{ number_format($revTick / 1000, 0, ',', '.') }}k</text>
                                    <text x="{{ $svgW - $padR + 8 }}" y="{{ $gy + 4 }}" text-anchor="start" font-size="11" fill="#1759CA">{{ $cntTick }}</text>
                                @endfor

                                {{-- Batang Pendapatan --}}
                                @foreach($trendLabels as $idx => $lbl)
                                    @php
                                        $rev = (float) ($trendRev[$idx] ?? 0);
                                        $cnt = (int) ($trendCnt[$idx] ?? 0);
                                        $cx = $padL + ($idx + 0.5) * $step;
                                        $bh = $rev > 0 ? max(4, ($rev / $maxRev) * $plotH) : 0;
                                        $by = $padT + $plotH - $bh;
                                        $ly = $padT + $plotH - (($cnt / $maxCnt) * $plotH);
                                        $linePts[] = round($cx, 1) . ',' . round($ly, 1);
                                    @endphp
                                    <rect x="{{ round($cx - $barW / 2, 1) }}" y="{{ round($by, 1) }}" width="{{ round($barW, 1) }}" height="{{ round($bh, 1) }}" rx="4" fill="#10B981" opacity="0.88">
                                        <title>{{ $lbl }}: Rp {{ number_format($rev, 0, ',', '.') }} ({{ $cnt }} booking)</title>
                                    </rect>
                                    <text x="{{ round($cx, 1) }}" y="{{ $svgH - 22 }}" text-anchor="middle" font-size="10.5" fill="#6b7280">{{ $lbl }}</text>
                                @endforeach

                                {{-- Garis Jumlah Booking --}}
                                @if(count($linePts) > 1)
                                    <polyline fill="none" stroke="#1759CA" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" points="{{ implode(' ', $linePts) }}" />
                                @endif

                                {{-- Titik Jumlah Booking --}}
                                @foreach($trendLabels as $idx => $lbl)
                                    @php
                                        $rev = (float) ($trendRev[$idx] ?? 0);
                                        $cnt = (int) ($trendCnt[$idx] ?? 0);
                                        $cx = $padL + ($idx + 0.5) * $step;
                                        $ly = $padT + $plotH - (($cnt / $maxCnt) * $plotH);
                                    @endphp
                                    <circle cx="{{ round($cx, 1) }}" cy="{{ round($ly, 1) }}" r="4.5" fill="#1759CA" stroke="#ffffff" stroke-width="1.5">
                                        <title>{{ $lbl }}: {{ $cnt }} booking (Rp {{ number_format($rev, 0, ',', '.') }})</title>
                                    </circle>
                                @endforeach
                            </svg>
                        </div>
                    @endif
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;">
                    {{-- 2. Proporsi Paket Dipilih (SVG Donut Chart) --}}
                    <div style="padding:16px;border-radius:12px;border:1px solid rgba(128,128,128,0.22);">
                        <div style="margin-bottom:14px;font-size:14px;font-weight:700;">Proporsi Paket Dipilih</div>
                        @if(empty($pkgLabels))
                            <div style="padding:24px;text-align:center;font-size:13px;color:#6b7280;">Belum ada data paket.</div>
                        @else
                            @php
                                $r = 68;
                                $circ = 2 * M_PI * $r;
                                $offset = 0;
                            @endphp
                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:20px;">
                                <svg viewBox="0 0 180 180" style="width:170px;height:170px;flex-shrink:0;">
                                    <circle cx="90" cy="90" r="{{ $r }}" fill="none" stroke="rgba(128,128,128,0.15)" stroke-width="26" />
                                    @foreach($pkgLabels as $i => $pName)
                                        @php
                                            $val = (int) ($pkgVals[$i] ?? 0);
                                            $len = ($val / $pkgTotal) * $circ;
                                            $color = $palette[$i % count($palette)];
                                        @endphp
                                        <circle
                                            cx="90" cy="90" r="{{ $r }}"
                                            fill="none"
                                            stroke="{{ $color }}"
                                            stroke-width="26"
                                            stroke-dasharray="{{ round($len, 2) }} {{ round($circ, 2) }}"
                                            stroke-dashoffset="{{ round(-$offset, 2) }}"
                                            transform="rotate(-90 90 90)"
                                        >
                                            <title>{{ $pName }}: {{ $val }} booking ({{ round($val / $pkgTotal * 100, 1) }}%)</title>
                                        </circle>
                                        @php $offset += $len; @endphp
                                    @endforeach
                                    <text x="90" y="86" text-anchor="middle" font-size="22" font-weight="700" fill="currentColor">{{ array_sum($pkgVals) }}</text>
                                    <text x="90" y="105" text-anchor="middle" font-size="11" fill="#6b7280">booking</text>
                                </svg>
                                <div style="flex:1;min-width:160px;display:flex;flex-direction:column;gap:8px;">
                                    @foreach($pkgLabels as $i => $pName)
                                        @php
                                            $val = (int) ($pkgVals[$i] ?? 0);
                                            $pct = round($val / $pkgTotal * 100, 1);
                                            $color = $palette[$i % count($palette)];
                                        @endphp
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12.5px;">
                                            <span style="display:inline-flex;align-items:center;gap:8px;">
                                                <span style="width:10px;height:10px;border-radius:99px;background:{{ $color }};flex-shrink:0;"></span>
                                                <span>{{ $pName }}</span>
                                            </span>
                                            <strong>{{ $val }} ({{ $pct }}%)</strong>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- 3. Background Terfavorit (Horizontal Bar Chart) --}}
                    <div style="padding:16px;border-radius:12px;border:1px solid rgba(128,128,128,0.22);">
                        <div style="margin-bottom:14px;font-size:14px;font-weight:700;">Background Terfavorit</div>
                        @if(empty($bgLabels))
                            <div style="padding:24px;text-align:center;font-size:13px;color:#6b7280;">Belum ada data background.</div>
                        @else
                            <div style="display:flex;flex-direction:column;gap:12px;">
                                @foreach($bgLabels as $i => $bName)
                                    @php
                                        $val = (int) ($bgVals[$i] ?? 0);
                                        $wPct = max(4, round($val / $maxBg * 100));
                                        $barColor = $palette[$i % count($palette)];
                                    @endphp
                                    <div>
                                        <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
                                            <span style="font-weight:500;">{{ $bName }}</span>
                                            <strong>{{ $val }} booking</strong>
                                        </div>
                                        <div style="width:100%;height:12px;border-radius:99px;background:rgba(128,128,128,0.16);overflow:hidden;">
                                            <div style="width:{{ $wPct }}%;height:12px;border-radius:99px;background:{{ $barColor }};"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </x-filament::section>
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
