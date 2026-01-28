<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pembayaran Listrik</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        h2 { text-align: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #333; padding: 8px; text-align: left; font-size: 12px; }
        th { background-color: #f2f2f2; }
        .footer { text-align: right; margin-top: 50px; }
        
        /* Hilangkan tombol saat diprint */
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="no-print" style="margin-bottom: 20px; padding: 10px 20px; background: green; color: white; border: none; cursor: pointer;">
        Cetak Laporan
    </button>

    <h2>LAPORAN REKAPITULASI PEMBAYARAN LISTRIK</h2>
    <p>Dicetak Tanggal: {{ date('d F Y') }}</p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Bayar</th>
                <th>Nama Pelanggan</th>
                <th>Bulan/Tahun Tagihan</th>
                <th>Biaya Admin</th>
                <th>Total Bayar</th>
                <th>Petugas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pembayarans as $pembayaran)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ \Carbon\Carbon::parse($pembayaran->tanggal_pembayaran)->format('d/m/Y') }}</td>
                <td>{{ $pembayaran->pelanggan->nama_pelanggan }}</td>
                <td>{{ $pembayaran->tagihan->bulan }} {{ $pembayaran->tagihan->tahun }}</td>
                <td>Rp {{ number_format($pembayaran->biaya_admin, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($pembayaran->total_bayar, 0, ',', '.') }}</td>
                <td>{{ $pembayaran->user->nama_user }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>Mengetahui,</p>
        <br><br><br>
        <p><strong>Admin PPOB</strong></p>
    </div>

    <script>
        // Otomatis print saat halaman dibuka
        window.print();
    </script>
</body>
</html>