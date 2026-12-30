<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; background: #f3f4f6; margin: 0; padding: 20px; line-height: 1.5; }
        .card { max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 14px rgba(0,0,0,0.06); }
        .header { background: #1759CA; color: #ffffff; padding: 20px 24px; }
        .header h2 { margin: 0; font-size: 19px; }
        .header p { margin: 4px 0 0 0; font-size: 13px; opacity: 0.9; }
        .content { padding: 20px 24px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 8px 0; border-bottom: 1px dashed #e5e7eb; vertical-align: top; }
        td.label { color: #6b7280; width: 40%; }
        td.val { font-weight: bold; text-align: right; color: #111827; }
        .btn { display: inline-block; margin-top: 18px; background: #1759CA; color: #ffffff !important; text-decoration: none; padding: 11px 22px; border-radius: 8px; font-weight: bold; font-size: 14px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .footer { background: #f9fafb; padding: 14px 24px; font-size: 12px; color: #6b7280; text-align: center; border-top: 1px solid #e5e7eb; }
    </style>
</head>
<body>
    @php
        $booking->loadMissing(['package', 'background', 'voucher']);
        $dateLabel = $booking->date ? \Carbon\Carbon::parse($booking->date)->translatedFormat('d F Y') : '-';
        $timeLabel = substr((string) ($booking->time ?? '-'), 0, 5) . ' WIB';
        $roomLabel = \App\Models\Package::normalizeRoom($booking->package?->room ?? null);
        $waDigits = preg_replace('/\D+/', '', (string) ($booking->whatsapp ?? ''));
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62' . substr($waDigits, 1);
        }
        $dp = (float) ($booking->package?->downpayment ?? 0);
    @endphp
    <div class="card">
        <div class="header">
            <h2>{{ $isTest ? '[TEST] ' : '' }}Booking Studio Baru Masuk!</h2>
            <p>{{ $dateLabel }} • {{ $timeLabel }} • {{ $roomLabel }}</p>
        </div>

        <div class="content">
            <table>
                <tr>
                    <td class="label">Nama Pemesan</td>
                    <td class="val">{{ $booking->name ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="label">WhatsApp</td>
                    <td class="val">
                        @if($waDigits)
                            <a href="https://wa.me/{{ $waDigits }}" style="color:#1759CA;text-decoration:none;">{{ $booking->whatsapp }}</a>
                        @else
                            {{ $booking->whatsapp ?: '-' }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="label">Email</td>
                    <td class="val">{{ $booking->email ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Paket</td>
                    <td class="val">{{ $booking->package?->title ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Ruangan Studio</td>
                    <td class="val">
                        <span class="badge" style="background:{{ $roomLabel === 'Lt 2' ? '#fef3c7' : '#dbeafe' }};color:{{ $roomLabel === 'Lt 2' ? '#92400e' : '#1e40af' }};">
                            {{ $roomLabel }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="label">Background</td>
                    <td class="val">{{ $booking->background?->name ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Jumlah Orang</td>
                    <td class="val">{{ (int) ($booking->people_count ?? 1) }} Orang</td>
                </tr>
                <tr>
                    <td class="label">Tanggal &amp; Jam</td>
                    <td class="val">{{ $dateLabel }}, {{ $timeLabel }}</td>
                </tr>
                <tr>
                    <td class="label">Kode Voucher</td>
                    <td class="val">{{ $booking->voucher?->code_voucher ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Total Harga</td>
                    <td class="val" style="color:#1759CA;">Rp {{ number_format((float) ($booking->price ?? 0), 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="label">DP Paket</td>
                    <td class="val">Rp {{ number_format($dp, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="label">Izin Konten</td>
                    <td class="val">
                        @if($booking->confirmation)
                            <span class="badge" style="background:#dcfce7;color:#15803d;">Diizinkan</span>
                        @else
                            <span class="badge" style="background:#f3f4f6;color:#4b5563;">Tidak Diizinkan</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="label">Status</td>
                    <td class="val">{{ ucfirst((string) ($booking->status ?? 'pending')) }}</td>
                </tr>
            </table>

            <div style="text-align:center;">
                <a href="{{ url('/admin/bookings') }}" class="btn">Buka List Booking</a>
            </div>
        </div>

        <div class="footer">
            Notifikasi otomatis booking studio (bukan registrasi photobooth).<br>
            &copy; {{ date('Y') }} Snap Fun Studio
        </div>
    </div>
</body>
</html>
