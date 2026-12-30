<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penugasan Event</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background:#f4f6fb; margin:0; padding:24px; color:#1f2937;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e5e7eb;">
        <div style="background:#1759CA; color:#ffffff; padding:20px 24px;">
            <h1 style="margin:0; font-size:20px;">Penugasan Event Photobooth</h1>
            <p style="margin:6px 0 0; font-size:13px; opacity:0.9;">Snap Fun Studio — Jadwal Event</p>
        </div>

        <div style="padding:24px;">
            <p style="margin:0 0 14px; font-size:14px;">Halo <strong>{{ $assigneeName }}</strong>,</p>
            <p style="margin:0 0 18px; font-size:14px;">Kamu telah ditugaskan untuk membantu jalannya event berikut:</p>

            <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:20px;">
                <tr>
                    <td style="padding:8px 0; color:#6b7280; width:150px;">Nama Event</td>
                    <td style="padding:8px 0; font-weight:600;">{{ $event->name }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Tanggal</td>
                    <td style="padding:8px 0; font-weight:600;">
                        {{ $event->start_date?->format('d M Y') ?? '-' }}
                        @if($event->end_date && $event->start_date && !$event->end_date->isSameDay($event->start_date))
                            – {{ $event->end_date->format('d M Y') }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Lokasi</td>
                    <td style="padding:8px 0;">{{ $event->location ?: '-' }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Klien / Panitia</td>
                    <td style="padding:8px 0;">{{ $event->customer_name ?: '-' }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Setup Booth</td>
                    <td style="padding:8px 0;">{{ $event->booth_setup ?: '-' }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Status</td>
                    <td style="padding:8px 0;">{{ strtoupper(str_replace('_', ' ', $event->status)) }}</td>
                </tr>
                @if(!empty($event->notes))
                <tr>
                    <td style="padding:8px 0; color:#6b7280; vertical-align:top;">Catatan</td>
                    <td style="padding:8px 0;">{{ $event->notes }}</td>
                </tr>
                @endif
            </table>

            <p style="margin:0 0 18px; font-size:13px; color:#4b5563;">
                List register photobooth untuk event ini sudah disinkronkan otomatis di halaman admin.
            </p>

            <a href="{{ url('/admin/ticketings') }}" style="display:inline-block; background:#1759CA; color:#ffffff; text-decoration:none; padding:10px 18px; border-radius:8px; font-size:14px; font-weight:600;">
                Buka List Register Photobooth
            </a>
        </div>
    </div>
</body>
</html>
