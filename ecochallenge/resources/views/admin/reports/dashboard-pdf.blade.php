<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi EcoChallenge</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; margin: 0; padding: 16px; }
        .header { border-bottom: 2px solid #143d29; padding-bottom: 12px; margin-bottom: 18px; }
        .header .badge { font-size: 9px; font-weight: bold; letter-spacing: 1.5px; color: #1f6e4a; text-transform: uppercase; }
        .header h1 { margin: 4px 0; font-size: 17px; color: #143d29; }
        .header p { margin: 0; font-size: 10px; color: #475569; }
        .meta-table, .summary-table, .recap-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta-table { background-color: #f8fafc; }
        .meta-table td { padding: 6px 10px; border: 1px solid #e2e8f0; font-size: 10px; }
        .meta-label { font-weight: bold; width: 24%; color: #334155; }
        .section-title { font-size: 12px; font-weight: bold; color: #143d29; margin: 16px 0 8px; text-transform: uppercase; }
        .summary-table th, .summary-table td, .recap-table th, .recap-table td { border: 1px solid #cbd5e1; padding: 7px 9px; }
        .summary-table th, .recap-table th { background-color: #143d29; color: #ffffff; font-size: 10px; text-align: left; }
        .text-right { text-align: right; }
        .recap-table tfoot td { background-color: #ecfdf5; font-weight: bold; color: #143d29; }
        .footer { margin-top: 28px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="badge">EcoChallenge &middot; Sistem Monitoring Aksi Lingkungan</div>
        <h1>Laporan Rekapitulasi Aktivitas &amp; Estimasi Emisi</h1>
        <p>Ringkasan data pengguna, challenge, klaim, serta pengurangan emisi CO2e berdasarkan kategori.</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode Laporan</td>
            <td>{{ $periodLabel }}</td>
            <td class="meta-label">Dicetak Oleh</td>
            <td>{{ $printedBy }}</td>
        </tr>
        <tr>
            <td class="meta-label">Waktu Cetak</td>
            <td>{{ $printedAt }}</td>
            <td class="meta-label">Total Emisi Periode</td>
            <td><strong>{{ $periodCo2e['value'] }} {{ $periodCo2e['unit'] }} CO2e</strong></td>
        </tr>
    </table>

    <div class="section-title">1. Ringkasan Statistik Sistem</div>
    <table class="summary-table">
        <thead>
            <tr>
                <th>Indikator</th>
                <th class="text-right">Jumlah</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Mahasiswa Aktif</td>
                <td class="text-right">{{ number_format($students) }}</td>
                <td>Dari total {{ number_format($totalUsers) }} mahasiswa terdaftar</td>
            </tr>
            <tr>
                <td>Challenge Aktif</td>
                <td class="text-right">{{ number_format($challenges) }}</td>
                <td>Dari total {{ number_format($totalChallenges) }} challenge</td>
            </tr>
            <tr>
                <td>Klaim Disetujui (Keseluruhan)</td>
                <td class="text-right">{{ number_format($approved) }}</td>
                <td>Dari total {{ number_format($totalClaims) }} klaim masuk</td>
            </tr>
            <tr>
                <td>Klaim Menunggu Tinjauan</td>
                <td class="text-right">{{ number_format($pending) }}</td>
                <td>Klaim dengan status pending</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">2. Rekap Klaim &amp; Estimasi Emisi CO2e per Kategori ({{ $periodLabel }})</div>
    <table class="recap-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 38%;">Kategori Challenge</th>
                <th class="text-right" style="width: 16%;">Challenge Aktif</th>
                <th class="text-right" style="width: 18%;">Klaim Disetujui</th>
                <th class="text-right" style="width: 22%;">Estimasi Emisi Dihindari</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categoryRecaps as $index => $recap)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $recap['name'] }}</td>
                    <td class="text-right">{{ number_format($recap['active_challenges_count']) }}</td>
                    <td class="text-right">{{ number_format($recap['approved_claims_count']) }}</td>
                    <td class="text-right">{{ $recap['co2e']['value'] }} {{ $recap['co2e']['unit'] }} CO2e</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Belum ada data kategori challenge.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">Total Periode ({{ $periodLabel }})</td>
                <td class="text-right">{{ number_format($categoryRecaps->sum('active_challenges_count')) }}</td>
                <td class="text-right">{{ number_format($periodApprovedCount) }}</td>
                <td class="text-right">{{ $periodCo2e['value'] }} {{ $periodCo2e['unit'] }} CO2e</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis oleh sistem EcoChallenge pada {{ $printedAt }}.
    </div>
</body>
</html>