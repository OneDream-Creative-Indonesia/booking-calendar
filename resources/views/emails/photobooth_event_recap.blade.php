<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; background-color: #f3f4f6; margin: 0; padding: 20px; line-height: 1.5; }
        .card { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        .header { background: #1759CA; color: #ffffff; padding: 22px 24px; }
        .header h2 { margin: 0; font-size: 20px; }
        .header p { margin: 4px 0 0 0; font-size: 13px; opacity: 0.9; }
        .content { padding: 22px 24px; }
        .section-title { font-size: 13px; font-weight: bold; text-transform: uppercase; color: #4b5563; margin: 18px 0 8px 0; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 7px 0; border-bottom: 1px dashed #e5e7eb; }
        td.val { text-align: right; font-weight: bold; }
        .profit-box { margin-top: 16px; padding: 14px 16px; border-radius: 10px; border: 1px solid #86efac; background: #f0fdf4; }
        .loss-box { margin-top: 16px; padding: 14px 16px; border-radius: 10px; border: 1px solid #fca5a5; background: #fef2f2; }
        .footer { background: #f9fafb; padding: 14px 24px; font-size: 12px; color: #6b7280; text-align: center; border-top: 1px solid #e5e7eb; }
    </style>
</head>
<body>
    @php
        $fmt = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $laba = (float) ($summary['laba_bersih'] ?? 0);
    @endphp
    <div class="card">
        <div class="header">
            <h2>Rekap Otomatis Event Photobooth</h2>
            <p>{{ $summary['nama_event'] ?? '-' }} • {{ $summary['tanggal_event'] ?? '-' }}</p>
        </div>

        <div class="content">
            <p style="margin-top:0;font-size:14px;">
                Berikut rekap otomatis registrasi, rincian pendapatan, pengeluaran, dan <strong>laba bersih</strong> event. File CSV lengkap terlampir pada email ini.
            </p>

            <div class="section-title">Ringkasan Operasional</div>
            <table>
                <tr>
                    <td>Total Registrasi / Grup</td>
                    <td class="val">{{ (int) ($summary['total_transaksi'] ?? 0) }} Grup</td>
                </tr>
                <tr>
                    <td>Total Pengunjung</td>
                    <td class="val">{{ (int) ($summary['total_orang'] ?? 0) }} Orang</td>
                </tr>
                <tr>
                    <td>Total Cetak (Strip)</td>
                    <td class="val">{{ (int) ($summary['total_cetak'] ?? 0) }} Strip</td>
                </tr>
                <tr>
                    <td>Total Additional</td>
                    <td class="val">{{ (int) ($summary['total_additional'] ?? 0) }} Item</td>
                </tr>
                <tr>
                    <td>Pembayaran Tunai / QRIS</td>
                    <td class="val">{{ (int) ($summary['count_tunai'] ?? 0) }} Tunai / {{ (int) ($summary['count_qris'] ?? 0) }} QRIS</td>
                </tr>
            </table>

            <div class="section-title">Laporan Keuangan & Laba Bersih</div>
            <table>
                <tr>
                    <td>Omzet Cetak ({{ (int) ($summary['total_cetak'] ?? 0) }} × {{ $fmt($summary['strip_price'] ?? 0) }})</td>
                    <td class="val">{{ $fmt($summary['pendapatan_strip'] ?? 0) }}</td>
                </tr>
                <tr>
                    <td>Omzet Additional ({{ (int) ($summary['total_additional'] ?? 0) }} × {{ $fmt($summary['additional_price'] ?? 0) }})</td>
                    <td class="val">{{ $fmt($summary['pendapatan_add'] ?? 0) }}</td>
                </tr>
                <tr>
                    <td><strong>Total Pendapatan (Omzet)</strong></td>
                    <td class="val" style="color:#1759CA;">{{ $fmt($summary['total_pendapatan'] ?? 0) }}</td>
                </tr>
                <tr>
                    <td>Modal Cetak ({{ (int) ($summary['total_cetak'] ?? 0) }} × {{ $fmt($summary['modal_per_cetak'] ?? 0) }})</td>
                    <td class="val" style="color:#dc2626;">-{{ $fmt($summary['total_modal_cetak'] ?? 0) }}</td>
                </tr>
                <tr>
                    <td>Total Pengeluaran Event</td>
                    <td class="val" style="color:#dc2626;">-{{ $fmt($summary['total_pengeluaran'] ?? 0) }}</td>
                </tr>
                <tr>
                    <td>Bagi Hasil Panitia ({{ $summary['share_percent'] ?? 0 }}%)</td>
                    <td class="val" style="color:#dc2626;">-{{ $fmt($summary['bagi_hasil_panitia'] ?? 0) }}</td>
                </tr>
            </table>

            @if(!empty($summary['pengeluaran_items']))
                <div class="section-title">Rincian Pengeluaran</div>
                <table>
                    @foreach($summary['pengeluaran_items'] as $pItem)
                        <tr>
                            <td>{{ $pItem['keterangan'] ?? 'Pengeluaran' }}</td>
                            <td class="val" style="color:#dc2626;">{{ $fmt($pItem['nominal'] ?? 0) }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <div class="{{ $laba >= 0 ? 'profit-box' : 'loss-box' }}">
                <table style="border:0;">
                    <tr>
                        <td style="border:0;font-size:15px;font-weight:bold;color:{{ $laba >= 0 ? '#15803d' : '#b91c1c' }};">
                            LABA BERSIH
                        </td>
                        <td class="val" style="border:0;font-size:20px;color:{{ $laba >= 0 ? '#16a34a' : '#dc2626' }};">
                            {{ $laba < 0 ? '-' . $fmt(abs($laba)) : $fmt($laba) }}
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="footer">
            Dikirim otomatis pukul 02:00 WIB setelah event selesai.<br>
            &copy; {{ date('Y') }} Snap Fun Studio — One Dream Creative Indonesia
        </div>
    </div>
</body>
</html>
