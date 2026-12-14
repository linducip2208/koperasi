<?php

namespace App\Domain\Akuntansi;

use App\Models\Coa;
use App\Models\Pinjaman;
use App\Models\PinjamanPembayaran;
use App\Models\Simpanan;
use App\Models\SimpananTransaksi;
use App\Models\ZakatTransaksi;

/**
 * LaporanSyariahService — ringkasan laporan keuangan koperasi syariah.
 *
 * Menyajikan ulang ledger yang sama dengan SAK EP, tetapi memisahkan
 * Dana Syirkah Temporer (simpanan mudharabah) dari kewajiban, serta
 * menambahkan informasi bagi hasil, ta'zir (dana sosial), dan zakat/infaq.
 */
class LaporanSyariahService
{
    public static function laporan(string $dari, string $sampai, ?int $cabangId = null): array
    {
        $neraca = LaporanKeuanganService::neraca($sampai, $cabangId);
        $lr = LaporanKeuanganService::labaRugi($dari, $sampai, $cabangId);
        $ekuitas = LaporanKeuanganService::perubahanEkuitas($dari, $sampai, $cabangId);
        $kas = LaporanKeuanganService::arusKas($dari, $sampai, $cabangId);

        $totalAset = (int) collect($neraca['aset'])->sum('saldo');
        $totalKewajiban = (int) collect($neraca['kewajiban'])->sum('saldo');
        $totalEkuitas = (int) collect($neraca['ekuitas'])->sum('saldo');

        $coaMudharabah = Coa::where('kode', '2.2.1.06')->first();
        $danaSyirkah = $coaMudharabah
            ? (int) LaporanKeuanganService::saldoAkun($coaMudharabah, null, $sampai, $cabangId)
            : 0;
        $kewajibanLain = $totalKewajiban - $danaSyirkah;

        // SHU kumulatif (belum ditutup) ikut menjelaskan keseimbangan neraca.
        $lrKumulatif = LaporanKeuanganService::labaRugi('1970-01-01', $sampai, $cabangId);
        $shuKumulatif = (int) $lrKumulatif['shu'];

        $marginSyariah = (int) PinjamanPembayaran::query()
            ->where('status', 'disetujui')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->whereHas('pinjaman.produk', fn ($q) => $q->whereIn('akad_type', [
                'murabahah', 'mudharabah', 'musyarakah', 'ijarah', 'ijarah_mb',
                'qardh', 'rahn', 'salam', 'istishna', 'wakalah', 'kafalah', 'hawalah',
            ]))
            ->sum('alokasi_margin');

        $taZir = (int) PinjamanPembayaran::query()
            ->where('status', 'disetujui')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->whereHas('pinjaman.produk', fn ($q) => $q->whereIn('akad_type', [
                'murabahah', 'mudharabah', 'musyarakah', 'ijarah', 'ijarah_mb',
                'qardh', 'rahn', 'salam', 'istishna', 'wakalah', 'kafalah', 'hawalah',
            ]))
            ->sum('alokasi_denda');

        $bagiHasil = (int) SimpananTransaksi::query()
            ->where('jenis', 'bagi_hasil')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->sum('jumlah');

        $zakat = ZakatTransaksi::query()
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->selectRaw('arah, jenis, SUM(jumlah) as total')
            ->groupBy('arah', 'jenis')
            ->orderBy('jenis')
            ->get()
            ->map(fn ($r) => [
                'arah' => $r->arah,
                'jenis' => $r->jenis,
                'total' => (int) $r->total,
            ])->all();

        $danaSyirkahRincian = Simpanan::query()
            ->where('status', 'aktif')
            ->whereHas('produk', fn ($q) => $q->where('akad_type', 'mudharabah'))
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->with('produk')
            ->get()
            ->groupBy(fn (Simpanan $s) => $s->produk?->nama ?? 'Mudharabah')
            ->map(fn ($g, $nama) => [
                'produk' => $nama,
                'rekening' => $g->count(),
                'saldo' => (int) $g->sum('saldo'),
            ])->values()->all();

        $pembiayaanPerAkad = Pinjaman::query()
            ->whereIn('status', ['aktif', 'macet'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->with('produk')
            ->get()
            ->groupBy(fn (Pinjaman $p) => $p->produk?->akad_type ?? 'lainnya')
            ->map(fn ($g, $akad) => [
                'akad' => str_replace('_', ' ', (string) $akad),
                'jumlah' => $g->count(),
                'outstanding' => (int) $g->sum('saldo_pokok'),
                'margin' => (int) $g->sum('saldo_margin'),
            ])->values()->all();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'cabang_id' => $cabangId,
            'posisi' => [
                'aset' => $neraca['aset'],
                'kewajiban_lain' => $kewajibanLain,
                'dana_syirkah' => $danaSyirkah,
                'ekuitas' => $neraca['ekuitas'],
                'total_aset' => $totalAset,
                'total_kewajiban' => $totalKewajiban,
                'total_ekuitas' => $totalEkuitas,
                'shu_belum_ditutup' => $shuKumulatif,
                'selisih' => $totalAset - ($kewajibanLain + $danaSyirkah + $totalEkuitas + $shuKumulatif),
            ],
            'laba_rugi' => $lr,
            'ekuitas' => $ekuitas,
            'arus_kas' => $kas,
            'syariah' => [
                'margin_diterima' => $marginSyariah,
                'ta_zir' => $taZir,
                'bagi_hasil' => $bagiHasil,
                'zakat' => $zakat,
            ],
            'calk' => [
                'dasar' => [
                    'Laporan disusun berdasarkan prinsip syariah (PSAK 101/102/105/106) dan SAK EP untuk pos umum koperasi.',
                    'Basis akrual, kecuali laporan arus kas (basis kas). Mata uang Rupiah penuh.',
                    'Dana syirkah temporer (simpanan mudharabah) disajikan terpisah dari kewajiban dan ekuitas.',
                ],
                'kebijakan' => [
                    'Simpanan wadiah diakui sebagai titipan (kewajiban); bonus wadiah diakui saat dibayar dan bersifat sukarela.',
                    'Simpanan mudharabah diakui sebagai dana syirkah temporer; bagi hasil dibagi sesuai nisbah yang disepakati.',
                    'Pendapatan murabahah/istishna diakui sesuai jadwal angsuran; margin ditangguhkan (jika ada) diamortisasi seiring pembayaran.',
                    'Ijarah diakui sebagai pendapatan ujrah; aset ijarah tetap milik koperasi dan tidak menjadi piutang anggota.',
                    "Ta'zir keterlambatan tidak diakui sebagai pendapatan koperasi dan disalurkan ke dana sosial.",
                    'Zakat/infaq/sedekah/wakaf dicatat sebagai dana titipan (2.3.x) dan disalurkan sesuai peruntukan.',
                    'Penyisihan PPAP dibentuk berdasarkan kolektabilitas dan di-review berkala oleh DPS/manajemen.',
                ],
                'dana_syirkah_rincian' => $danaSyirkahRincian,
                'pembiayaan_per_akad' => $pembiayaanPerAkad,
                'zakat_rincian' => $zakat,
            ],
            'catatan' => [
                'Dana syirkah temporer adalah simpanan mudharabah yang dikelola koperasi dengan nisbah bagi hasil.',
                'Ta\'zir keterlambatan tidak diakui sebagai pendapatan; disalurkan ke dana sosial.',
                'Zakat/infaq dicatat sebagai dana titipan (2.3.1/2.3.2), bukan pendapatan koperasi.',
                'Angka disusun dari jurnal posted; periode tutup buku tetap berlaku.',
            ],
        ];
    }
}
