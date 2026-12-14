@extends('documents.layout')
@section('title', 'Akad / Kontrak '.$p->nomor_akad)
@section('content')
    @php
        $produk = $p->produk;
        $akad = $produk->akad_type ?? 'konvensional';
        $isSyariah = $produk?->isSyariah() ?? false;
        $angsuran = $p->jadwal->first()->total_angsuran
            ?? ($p->tenor > 0 ? (int) round($p->total_bayar / $p->tenor) : 0);
        $dendaPersen = (float) ($produk->denda_persen_per_hari ?? 0);
        $dendaFlat = (int) ($produk->denda_flat_per_hari ?? 0);
        $tanggalAkad = $p->tanggal_akad ?? $p->tanggal_pengajuan;
    @endphp

    <div class="doc-title">
        {{ $isSyariah ? 'AKAD PEMBIAYAAN SYARIAH' : 'PERJANJIAN PINJAMAN' }}
    </div>

    <p style="font-size:11px;line-height:1.6;text-align:justify;">
        Pada hari ini, <strong>{{ \Carbon\Carbon::parse($tanggalAkad)->translatedFormat('l, d F Y') }}</strong>,
        bertempat di kantor <strong>{{ $tenant->nama ?? 'KoperasiApp' }}</strong>, telah dibuat dan disepakati
        Akad <strong>{{ strtoupper(str_replace('_', ' ', $akad)) }}</strong>
        antara para pihak sebagai berikut:
    </p>

    <table class="data" style="margin-top:8px;">
        <tr>
            <td style="width:30%;background:#f9fafb;font-weight:700;">PIHAK PERTAMA<br><span style="font-weight:400;font-size:10px;">({{ $isSyariah ? 'Mudharib/Muajjir/Murabih' : 'Pemberi Pinjaman' }})</span></td>
            <td>{{ $tenant->nama ?? 'KoperasiApp' }}<br>
                <span style="font-size:10px;color:#6b7280;">{{ $tenant->alamat ?? '' }}</span></td>
        </tr>
        <tr>
            <td style="background:#f9fafb;font-weight:700;">PIHAK KEDUA<br><span style="font-weight:400;font-size:10px;">(Anggota / {{ $isSyariah ? 'Musta\'jir/Musytari' : 'Penerima Pinjaman' }})</span></td>
            <td><strong>{{ $p->anggota->nama ?? '-' }}</strong> &middot; No. Anggota: {{ $p->anggota->nomor_anggota ?? $p->anggota->kode ?? '-' }}<br>
                <span style="font-size:10px;color:#6b7280;">{{ $p->anggota->alamat ?? '' }} &middot; NIK: {{ $p->anggota->nik ?? '-' }}</span></td>
        </tr>
    </table>

    <h3 style="font-size:12px;margin-top:14px;color:#047857;">Pasal 1 &mdash; Pokok Perjanjian</h3>
    <table class="data">
        <tr><td style="width:40%;">Nomor Akad</td><td><strong>{{ $p->nomor_akad }}</strong></td></tr>
        <tr><td>Jenis Akad</td><td>{{ $isSyariah ? ucwords(str_replace('_', ' ', $akad)) : 'Konvensional' }}</td></tr>
        <tr><td>Produk Pembiayaan</td><td>{{ $produk->nama ?? '-' }}</td></tr>
        <tr><td>{{ $isSyariah ? 'Harga Pokok / Modal' : 'Plafon Pinjaman' }}</td><td class="nominal">Rp {{ number_format($p->plafon, 0, ',', '.') }}</td></tr>
        @if ($isSyariah)
            @if (in_array($akad, ['mudharabah', 'musyarakah']))
                <tr><td>Nisbah Bagi Hasil</td><td>Anggota {{ (float) $p->nisbah_anggota }}% : Koperasi {{ (float) $p->nisbah_koperasi }}%</td></tr>
            @else
                <tr><td>Margin / Ujrah</td><td>{{ (float) $p->margin_persen }}% per tahun</td></tr>
            @endif
        @else
            <tr><td>Bunga</td><td>{{ (float) $p->bunga_persen }}% per tahun</td></tr>
        @endif
        <tr><td>Tenor</td><td>{{ $p->tenor }} bulan</td></tr>
        @if ($akad === 'istishna')
            <tr><td>Uang Muka</td><td>{{ (float) (($p->meta['akad_opts']['uang_muka_persen'] ?? 20)) }}% dari harga jual</td></tr>
        @endif
        <tr><td>Angsuran per Bulan</td><td class="nominal">Rp {{ number_format($angsuran, 0, ',', '.') }}</td></tr>
        <tr><td>Total Pengembalian</td><td><strong>Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</strong></td></tr>
        @if ($isSyariah && $p->dps_at)
            <tr><td>Persetujuan DPS</td><td>{{ $p->dpsUser?->name ?? 'DPS' }} &middot; {{ \Carbon\Carbon::parse($p->dps_at)->translatedFormat('d F Y') }}</td></tr>
        @endif
    </table>

    <div class="terbilang">
        <strong>{{ $isSyariah ? 'Harga pokok' : 'Plafon' }} terbilang:</strong> {{ ucwords(\App\Helpers\Terbilang::make($p->plafon)) }} rupiah
    </div>

    <h3 style="font-size:12px;color:#047857;">Pasal 2 &mdash; Kewajiban Pihak Kedua</h3>
    <ol style="font-size:11px;line-height:1.6;padding-left:18px;">
        <li>Membayar angsuran tepat waktu sebesar <strong>Rp {{ number_format($angsuran, 0, ',', '.') }}</strong> setiap bulan.</li>
        <li>Memberitahukan kepada Pihak Pertama apabila terjadi perubahan alamat atau kontak.</li>
        <li>Menyerahkan jaminan sesuai dengan ketentuan yang disepakati (jika ada).</li>
        @if ($isSyariah)
            <li>Menggunakan dana pembiayaan hanya untuk kegiatan halal dan sesuai akad; tidak untuk kegiatan yang melanggar hukum atau bertentangan dengan prinsip syariah.</li>
        @endif
    </ol>

    <h3 style="font-size:12px;color:#047857;">Pasal 3 &mdash; {{ $isSyariah ? "Ta'zir Keterlambatan" : 'Sanksi Keterlambatan' }}</h3>
    <p style="font-size:11px;line-height:1.6;">
        Apabila Pihak Kedua terlambat membayar angsuran, dikenakan
        {{ $isSyariah ? "ta'zir" : 'denda' }} sebesar
        <strong>{{ $dendaPersen }}% per hari</strong>{{ $dendaFlat > 0 ? ' ditambah Rp '.number_format($dendaFlat, 0, ',', '.').' per hari' : '' }}
        dari {{ $isSyariah ? 'pokok yang terutang' : 'total angsuran yang terlambat' }}.
        @if ($isSyariah)
            Seluruh dana ta'zir <strong>tidak menjadi pendapatan koperasi</strong> dan disalurkan ke dana sosial/kebajikan.
        @endif
        Keterlambatan lebih dari 90 hari akan menyebabkan pembiayaan masuk kategori <em>macet</em> dan ditindaklanjuti sesuai prosedur kolektibilitas.
    </p>

    @if ($isSyariah)
        <h3 style="font-size:12px;color:#047857;">Pasal 4 &mdash; Ketentuan Syariah</h3>
        <ol style="font-size:11px;line-height:1.6;padding-left:18px;">
            <li>Akad ini tunduk pada prinsip syariah dan fatwa DSN-MUI yang berlaku.</li>
            <li>Tidak ada bunga (riba), ketidakjelasan (gharar), maupun perjudian (maysir) dalam akad ini.</li>
            <li>Bagi hasil (jika ada) dihitung berdasarkan pendapatan riil dan nisbah yang disepakati, bukan bunga tetap.</li>
            <li>Perselisihan diselesaikan secara musyawarah, dan bila perlu melalui Badan Arbitrase Syariah Nasional (BASYARNAS).</li>
        </ol>
    @endif

    <p style="font-size:11px;margin-top:12px;text-align:justify;">
        Demikian Akad ini dibuat dan ditandatangani oleh kedua belah pihak dalam keadaan sehat jasmani dan rohani,
        tanpa paksaan dari pihak manapun, untuk dipergunakan sebagaimana mestinya.
    </p>

    <div class="signature">
        <div class="col">
            <div class="label">PIHAK KEDUA</div>
            <div class="name-line">{{ $p->anggota->nama ?? '' }}</div>
        </div>
        <div class="col">
            <div class="label">SAKSI</div>
            <div class="name-line">_________________</div>
        </div>
        <div class="col">
            <div class="label">PIHAK PERTAMA</div>
            <div class="name-line">{{ $tenant->nama ?? 'KoperasiApp' }}</div>
        </div>
    </div>
@endsection
