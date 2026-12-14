<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        h2 { font-size: 11px; margin: 12px 0 4px; color: #047857; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 3px 4px; }
        th { text-align: left; background: #f9fafb; }
        .right { text-align: right; }
        .muted { color: #6b7280; font-size: 9px; }
        .badge { padding: 2px 6px; background: #ecfdf5; color: #047857; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Laporan Keuangan Syariah</h1>
    <div class="muted">Periode {{ $data['dari'] }} s/d {{ $data['sampai'] }} — dicetak {{ now()->format('d/m/Y H:i') }}</div>

    <h2>Posisi Keuangan per {{ $data['sampai'] }}</h2>
    <table>
        <tr><th>ASET</th><th class="right">Rp</th></tr>
        @foreach ($data['posisi']['aset'] as $row)
            <tr><td>{{ $row['nama'] }}</td><td class="right">{{ number_format($row['saldo'], 0, ',', '.') }}</td></tr>
        @endforeach
        <tr><td><strong>Total Aset</strong></td><td class="right"><strong>{{ number_format($data['posisi']['total_aset'], 0, ',', '.') }}</strong></td></tr>
    </table>

    <table>
        <tr><th>KEWAJIBAN</th><th class="right">Rp</th></tr>
        <tr><td>Kewajiban</td><td class="right">{{ number_format($data['posisi']['kewajiban_lain'], 0, ',', '.') }}</td></tr>
        <tr><th>DANA SYIRKAH TEMPORER</th><th class="right">Rp</th></tr>
        <tr><td>Simpanan Mudharabah</td><td class="right">{{ number_format($data['posisi']['dana_syirkah'], 0, ',', '.') }}</td></tr>
        <tr><th>EKUITAS</th><th class="right">Rp</th></tr>
        @foreach ($data['posisi']['ekuitas'] as $row)
            <tr><td>{{ $row['nama'] }}</td><td class="right">{{ number_format($row['saldo'], 0, ',', '.') }}</td></tr>
        @endforeach
        <tr><td><strong>Total Ekuitas</strong></td><td class="right"><strong>{{ number_format($data['posisi']['total_ekuitas'], 0, ',', '.') }}</strong></td></tr>
        <tr><td>SHU belum ditutup</td><td class="right">{{ number_format($data['posisi']['shu_belum_ditutup'], 0, ',', '.') }}</td></tr>
    </table>

    @if ($data['posisi']['selisih'] !== 0)
        <p class="muted">Selisih neraca: Rp {{ number_format($data['posisi']['selisih'], 0, ',', '.') }}</p>
    @endif

    <h2>Laba Rugi {{ $data['dari'] }} s/d {{ $data['sampai'] }}</h2>
    <table>
        <tr><th>Pendapatan</th><th class="right">Rp</th></tr>
        @foreach ($data['laba_rugi']['pendapatan'] as $row)
            <tr><td>{{ $row['nama'] }}</td><td class="right">{{ number_format($row['saldo'], 0, ',', '.') }}</td></tr>
        @endforeach
        <tr><td><strong>Total Pendapatan</strong></td><td class="right"><strong>{{ number_format($data['laba_rugi']['total_pendapatan'], 0, ',', '.') }}</strong></td></tr>
        <tr><th>Beban</th><th class="right">Rp</th></tr>
        @foreach ($data['laba_rugi']['beban'] as $row)
            <tr><td>{{ $row['nama'] }}</td><td class="right">{{ number_format($row['saldo'], 0, ',', '.') }}</td></tr>
        @endforeach
        <tr><td><strong>Total Beban</strong></td><td class="right"><strong>{{ number_format($data['laba_rugi']['total_beban'], 0, ',', '.') }}</strong></td></tr>
        <tr><td><strong>SHU</strong></td><td class="right"><strong>{{ number_format($data['laba_rugi']['shu'], 0, ',', '.') }}</strong></td></tr>
    </table>

    <h2>Informasi Syariah</h2>
    <table>
        <tr><td>Margin/Ujrah diterima</td><td class="right">Rp {{ number_format($data['syariah']['margin_diterima'], 0, ',', '.') }}</td></tr>
        <tr><td>Bagi hasil dibagikan</td><td class="right">Rp {{ number_format($data['syariah']['bagi_hasil'], 0, ',', '.') }}</td></tr>
        <tr><td>Ta'zir ke dana sosial</td><td class="right">Rp {{ number_format($data['syariah']['ta_zir'], 0, ',', '.') }}</td></tr>
    </table>

    <h2>Zakat / Infaq / Sedekah</h2>
    <table>
        <tr><th>Jenis</th><th>Arah</th><th class="right">Rp</th></tr>
        @forelse ($data['syariah']['zakat'] as $row)
            <tr>
                <td>{{ ucwords(str_replace('_', ' ', $row['jenis'])) }}</td>
                <td>{{ $row['arah'] === 'masuk' ? 'Penerimaan' : 'Penyaluran' }}</td>
                <td class="right">{{ number_format($row['total'], 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">Belum ada transaksi</td></tr>
        @endforelse
    </table>

    <h2>Arus Kas</h2>
    <table>
        <tr><td>Kas masuk</td><td class="right">Rp {{ number_format($data['arus_kas']['masuk'], 0, ',', '.') }}</td></tr>
        <tr><td>Kas keluar</td><td class="right">Rp {{ number_format($data['arus_kas']['keluar'], 0, ',', '.') }}</td></tr>
        <tr><td><strong>Kas bersih</strong></td><td class="right"><strong>Rp {{ number_format($data['arus_kas']['net'], 0, ',', '.') }}</strong></td></tr>
    </table>

    <h2>CALK Syariah (Ringkas)</h2>
    <table>
        <tr><th>Dasar & Kebijakan</th></tr>
        @foreach ($data['calk']['dasar'] as $d)
            <tr><td>{{ $d }}</td></tr>
        @endforeach
        @foreach ($data['calk']['kebijakan'] as $k)
            <tr><td>{{ $k }}</td></tr>
        @endforeach
    </table>

    <h2>Dana Syirkah Temporer per Produk</h2>
    <table>
        <tr><th>Produk</th><th class="right">Rekening</th><th class="right">Saldo</th></tr>
        @forelse ($data['calk']['dana_syirkah_rincian'] as $row)
            <tr><td>{{ $row['produk'] }}</td><td class="right">{{ $row['rekening'] }}</td><td class="right">{{ number_format($row['saldo'], 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">Belum ada simpanan mudharabah</td></tr>
        @endforelse
    </table>

    <h2>Pembiayaan per Akad</h2>
    <table>
        <tr><th>Akad</th><th class="right">Jumlah</th><th class="right">Outstanding</th><th class="right">Margin</th></tr>
        @forelse ($data['calk']['pembiayaan_per_akad'] as $row)
            <tr><td>{{ ucwords($row['akad']) }}</td><td class="right">{{ $row['jumlah'] }}</td><td class="right">{{ number_format($row['outstanding'], 0, ',', '.') }}</td><td class="right">{{ number_format($row['margin'], 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">Belum ada pembiayaan</td></tr>
        @endforelse
    </table>

    <h2>Catatan</h2>
    <ul class="muted">
        @foreach ($data['catatan'] as $note)
            <li>{{ $note }}</li>
        @endforeach
    </ul>
</body>
</html>
