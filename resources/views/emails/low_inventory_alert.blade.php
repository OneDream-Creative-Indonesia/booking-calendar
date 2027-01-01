<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peringatan Stok Menipis</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background:#f4f6fb; margin:0; padding:24px; color:#1f2937;">
    <div style="max-width:580px; margin:0 auto; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #fecaca;">
        <div style="background:#dc2626; color:#ffffff; padding:20px 24px;">
            <h1 style="margin:0; font-size:20px;">Peringatan Stok Menipis</h1>
            <p style="margin:6px 0 0; font-size:13px; opacity:0.92;">Snap Fun Studio — Inventori &amp; Stok</p>
        </div>

        <div style="padding:24px;">
            <p style="margin:0 0 16px; font-size:14px;">
                Item inventori berikut telah mencapai atau berada di bawah <strong>batas stok minimum</strong>:
            </p>

            <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:20px;">
                <tr>
                    <td style="padding:8px 0; color:#6b7280; width:160px;">Kode Barang</td>
                    <td style="padding:8px 0; font-family:monospace; font-weight:600;">{{ $inventory->code }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Nama Barang</td>
                    <td style="padding:8px 0; font-weight:700;">{{ $inventory->name }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Stok Saat Ini</td>
                    <td style="padding:8px 0; font-weight:700; color:#dc2626;">{{ $inventory->stock }} (sebelumnya {{ $previousStock }})</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Batas Minimum</td>
                    <td style="padding:8px 0; font-weight:600;">{{ $inventory->min_stock }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Catatan / Kategori</td>
                    <td style="padding:8px 0;">{{ $inventory->notes ?: '-' }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0; color:#6b7280;">Sumber Perubahan</td>
                    <td style="padding:8px 0;">{{ ucfirst($source) }}</td>
                </tr>
            </table>

            <p style="margin:0 0 18px; font-size:13px; color:#4b5563;">
                Silakan segera lakukan pengadaan (PO) atau restock agar operasional studio &amp; event tetap berjalan lancar.
            </p>

            <a href="{{ url('/admin/erp-inventories') }}" style="display:inline-block; background:#1759CA; color:#ffffff; text-decoration:none; padding:10px 18px; border-radius:8px; font-size:14px; font-weight:600;">
                Buka Inventori &amp; Stok
            </a>
        </div>
    </div>
</body>
</html>
