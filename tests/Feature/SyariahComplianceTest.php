<?php

namespace Tests\Feature;

use App\Domain\Akuntansi\LaporanSyariahService;
use App\Domain\Pinjaman\PinjamanService;
use App\Domain\Pinjaman\PpapService;
use App\Domain\Simpanan\BungaSimpananService;
use App\Domain\Simpanan\SimpananService;
use App\Domain\Syariah\BagiHasilService;
use App\Domain\Syariah\InvestasiTerikatService;
use App\Domain\Syariah\IstishnaProgressService;
use App\Domain\Syariah\WadiahBonusService;
use App\Domain\Syariah\ZakatService;
use App\Models\Anggota;
use App\Models\Coa;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Models\Kas;
use App\Models\Pinjaman;
use App\Models\PinjamanAkadDokumen;
use App\Models\PinjamanJadwal;
use App\Models\PinjamanJaminan;
use App\Models\ProdukPinjaman;
use App\Models\ProdukSimpanan;
use App\Models\Setting;
use App\Models\Simpanan;
use App\Models\SimpananTransaksi;
use App\Models\Tenant;
use App\Models\User;
use App\Models\ZakatTransaksi;
use App\Support\Tenant\CurrentTenant;
use Carbon\Carbon;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\KasDefaultSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SyariahComplianceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $user;

    private Anggota $anggota;

    private Kas $kas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'nama' => 'KSP Syariah Test',
            'operation_mode' => 'dual',
            'status' => 'aktif',
        ]);

        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Petugas',
            'email' => 'petugas@test.local',
            'password' => bcrypt('secret123'),
        ]);

        $this->actingAs($this->user);
        CurrentTenant::set($this->tenant->id);

        $this->seed(ChartOfAccountsSeeder::class);
        $this->seed(KasDefaultSeeder::class);

        CurrentTenant::set($this->tenant->id);

        $this->anggota = Anggota::create([
            'tenant_id' => $this->tenant->id,
            'nomor_anggota' => 'AGT-001',
            'nama' => 'Anggota Uji',
            'status' => 'aktif',
            'tanggal_masuk' => '2026-01-01',
        ]);

        $this->kas = Kas::where('kode', 'KAS-BESAR')->firstOrFail();

        $this->anggota->update(['user_id' => $this->user->id]);
    }

    private function coa(string $kode): Coa
    {
        return Coa::where('kode', $kode)->firstOrFail();
    }

    private function produkSimpanan(string $akad, float $bunga = 0, float $nisbah = 70): ProdukSimpanan
    {
        $coaKode = match ($akad) {
            'mudharabah' => '2.2.1.06',
            'wadiah' => '2.2.1.05',
            default => '2.2.1.02',
        };

        return ProdukSimpanan::create([
            'tenant_id' => $this->tenant->id,
            'kode' => 'SP-'.strtoupper($akad).'-'.uniqid(),
            'nama' => 'Simpanan '.ucfirst($akad),
            'jenis' => 'sukarela',
            'akad_type' => $akad,
            'bunga_persen_tahun' => $bunga,
            'metode_bunga' => 'saldo_akhir',
            'nisbah_anggota' => $nisbah,
            'nisbah_koperasi' => 100 - $nisbah,
            'coa_simpanan_id' => $this->coa($coaKode)->id,
            'coa_bunga_id' => $this->coa('5.1.2')->id,
            'boleh_tarik' => true,
            'aktif' => true,
        ]);
    }

    private function produkPinjaman(string $akad, string $metode, array $overrides = []): ProdukPinjaman
    {
        $coaPokok = match ($akad) {
            'murabahah', 'salam', 'istishna' => '1.1.3.02',
            'mudharabah' => '1.1.3.03',
            'musyarakah' => '1.1.3.04',
            'ijarah', 'ijarah_mb' => '1.1.3.05',
            default => '1.1.3.01',
        };

        return ProdukPinjaman::create(array_merge([
            'tenant_id' => $this->tenant->id,
            'kode' => 'PJ-'.strtoupper($akad).'-'.uniqid(),
            'nama' => 'Pembiayaan '.ucfirst($akad),
            'jenis' => 'produktif',
            'akad_type' => $akad,
            'metode_perhitungan' => $metode,
            'plafon_minimum' => 100_000,
            'plafon_maksimum' => 100_000_000,
            'tenor_minimum' => 1,
            'tenor_maksimum' => 60,
            'bunga_persen' => $akad === 'konvensional' ? 12 : 0,
            'margin_persen' => in_array($akad, ['murabahah', 'salam', 'istishna'], true) ? 12 : 0,
            'nisbah_anggota' => in_array($akad, ['mudharabah', 'musyarakah'], true) ? 70 : 0,
            'nisbah_koperasi' => in_array($akad, ['mudharabah', 'musyarakah'], true) ? 30 : 0,
            'denda_persen_per_hari' => 0.05,
            'coa_pokok_id' => $this->coa($coaPokok)->id,
            'coa_bunga_id' => $this->coa($akad === 'konvensional' ? '4.1.1.01' : '4.1.1.02')->id,
            'coa_denda_id' => $this->coa('4.2.1.03')->id,
            'aktif' => true,
        ], $overrides));
    }

    private function simpanan(ProdukSimpanan $produk, int $saldo, string $buka = '2026-01-01'): Simpanan
    {
        return Simpanan::create([
            'tenant_id' => $this->tenant->id,
            'anggota_id' => $this->anggota->id,
            'produk_id' => $produk->id,
            'nomor_rekening' => 'REK-'.uniqid(),
            'saldo' => $saldo,
            'tanggal_buka' => $buka,
            'status' => 'aktif',
        ]);
    }

    public function test_bunga_hanya_untuk_konvensional_dan_selalu_berjurnal(): void
    {
        $konv = $this->produkSimpanan('konvensional', 12);
        $syariah = $this->produkSimpanan('mudharabah', 0);

        $sKonv = $this->simpanan($konv, 30_000_000);
        $sSyariah = $this->simpanan($syariah, 30_000_000);

        $hasil = BungaSimpananService::post('bulanan', Carbon::parse('2026-01-15'));

        $this->assertSame(1, $hasil['posted']);
        $this->assertSame(0, $hasil['skipped']);
        $this->assertGreaterThan(0, $hasil['pph']);

        $this->assertDatabaseHas('simpanan_transaksi', [
            'simpanan_id' => $sKonv->id,
            'jenis' => 'bunga',
        ]);

        $this->assertDatabaseMissing('simpanan_transaksi', [
            'simpanan_id' => $sSyariah->id,
            'jenis' => 'bunga',
        ]);

        $bunga = SimpananTransaksi::where('simpanan_id', $sKonv->id)->where('jenis', 'bunga')->firstOrFail();
        $this->assertNotNull($bunga->jurnal_id);

        $pajak = SimpananTransaksi::where('simpanan_id', $sKonv->id)->where('jenis', 'pajak')->first();
        $this->assertNotNull($pajak, 'PPh final harus dipotong pada posting bulanan besar.');

        $kreditPajak = JurnalDetail::where('jurnal_id', $bunga->jurnal_id)
            ->where('coa_id', $this->coa('2.1.1.02')->id)
            ->sum('kredit');
        $this->assertSame((int) $pajak->jumlah, (int) $kreditPajak);

        // Idempotent: run kedua tidak menggandakan transaksi.
        $ulang = BungaSimpananService::post('bulanan', Carbon::parse('2026-01-15'));
        $this->assertSame(0, $ulang['posted']);
        $this->assertSame(1, SimpananTransaksi::where('simpanan_id', $sKonv->id)->where('jenis', 'bunga')->count());
    }

    public function test_bagi_hasil_mudharabah_terdistribusi_dan_idempotent(): void
    {
        $produk = $this->produkSimpanan('mudharabah', 0, 70);
        $simpanan = $this->simpanan($produk, 1_200_000);

        $hasil = BagiHasilService::distribusikan(120_000, '2026-01');

        $this->assertSame(84_000, $hasil['total_anggota']);
        $this->assertSame(36_000, $hasil['total_koperasi']);
        $this->assertSame(1, $hasil['dibayar']);

        $trx = SimpananTransaksi::where('simpanan_id', $simpanan->id)
            ->where('jenis', 'bagi_hasil')->firstOrFail();
        $this->assertSame(84_000, (int) $trx->jumlah);
        $this->assertNotNull($trx->jurnal_id);

        $kredit = JurnalDetail::where('jurnal_id', $trx->jurnal_id)
            ->where('coa_id', $this->coa('2.2.1.06')->id)->sum('kredit');
        $this->assertSame(84_000, (int) $kredit);

        $this->assertSame(1_284_000, (int) $simpanan->fresh()->saldo);

        $ulang = BagiHasilService::distribusikan(120_000, '2026-01');
        $this->assertSame(0, $ulang['dibayar']);
        $this->assertSame(1, SimpananTransaksi::where('simpanan_id', $simpanan->id)->where('jenis', 'bagi_hasil')->count());
    }

    public function test_denda_syariah_masuk_dana_sosial(): void
    {
        $produk = $this->produkPinjaman('murabahah', 'murabahah');
        $pinjaman = $this->buatPinjaman($produk, [
            'saldo_pokok' => 100_000,
            'saldo_margin' => 10_000,
        ]);

        PinjamanJadwal::create([
            'tenant_id' => $this->tenant->id,
            'pinjaman_id' => $pinjaman->id,
            'angsuran_ke' => 1,
            'tanggal_jatuh_tempo' => '2026-01-05',
            'pokok' => 100_000,
            'margin' => 10_000,
            'total_angsuran' => 110_000,
            'saldo_pokok' => 0,
            'denda' => 10_000,
            'status' => 'telat',
        ]);

        $bayar = PinjamanService::bayar($pinjaman, 120_000, $this->kas->id, Carbon::parse('2026-01-10'));
        PinjamanService::verifikasiPembayaran($bayar, true);

        $kreditSosial = JurnalDetail::where('jurnal_id', $bayar->fresh()->jurnal_id)
            ->where('coa_id', $this->coa('3.6')->id)
            ->sum('kredit');

        $this->assertSame(10_000, (int) $kreditSosial);
        $this->assertSame(0, (int) JurnalDetail::where('jurnal_id', $bayar->fresh()->jurnal_id)
            ->where('coa_id', $this->coa('4.2.1.03')->id)->sum('kredit'));
    }

    public function test_mudharabah_memakai_ekspektasi_pendapatan_dan_tidak_nol(): void
    {
        $produk = $this->produkPinjaman('mudharabah', 'mudharabah');

        $pinjaman = PinjamanService::ajukan([
            'anggota_id' => $this->anggota->id,
            'produk_id' => $produk->id,
            'plafon' => 12_000_000,
            'tenor' => 12,
            'opts' => ['ekspektasi_pendapatan_bulanan' => 1_000_000],
        ]);

        $this->assertSame(3_600_000, (int) $pinjaman->margin_total);

        $pinjaman->update(['dps_status' => 'approved']);
        PinjamanService::cairkan($pinjaman, $this->kas->id, Carbon::parse('2026-01-01'));

        $jadwal = $pinjaman->fresh()->jadwal()->firstOrFail();
        $this->assertSame(300_000, (int) $jadwal->margin);
    }

    public function test_ijarah_murni_tidak_membuat_piutang_menggantung(): void
    {
        $produk = $this->produkPinjaman('ijarah', 'ijarah');

        $pinjaman = PinjamanService::ajukan([
            'anggota_id' => $this->anggota->id,
            'produk_id' => $produk->id,
            'plafon' => 1_200_000,
            'tenor' => 12,
            'opts' => ['ujrah_per_bulan' => 100_000],
        ]);

        $pinjaman->update(['dps_status' => 'approved']);
        PinjamanService::cairkan($pinjaman, $this->kas->id, Carbon::parse('2026-01-01'));

        $pinjaman->refresh();
        $this->assertSame(0, (int) $pinjaman->saldo_pokok);

        $jurnal = Jurnal::where('referensi_type', Pinjaman::class)
            ->where('referensi_id', $pinjaman->id)->firstOrFail();

        $debitAset = JurnalDetail::where('jurnal_id', $jurnal->id)
            ->where('coa_id', $this->coa('1.2.8')->id)->sum('debit');
        $this->assertSame(1_200_000, (int) $debitAset);
    }

    public function test_mode_syariah_menolak_produk_konvensional(): void
    {
        $this->tenant->update(['operation_mode' => 'syariah']);
        $produk = $this->produkPinjaman('konvensional', 'flat');

        $this->expectException(\InvalidArgumentException::class);

        PinjamanService::ajukan([
            'anggota_id' => $this->anggota->id,
            'produk_id' => $produk->id,
            'plafon' => 1_000_000,
            'tenor' => 12,
        ]);
    }

    public function test_ppap_membentuk_cadangan_dan_berjurnal(): void
    {
        $produk = $this->produkPinjaman('konvensional', 'flat');
        $this->buatPinjaman($produk, [
            'saldo_pokok' => 1_000_000,
            'kolektabilitas' => 'macet',
        ]);

        $hasil = PpapService::hitung('2026-01');

        $this->assertSame(1_000_000, $hasil['target']);
        $this->assertSame(1_000_000, $hasil['provisi']);

        $kredit = JurnalDetail::where('coa_id', $this->coa('1.1.6')->id)->sum('kredit');
        $this->assertSame(1_000_000, (int) $kredit);
    }

    public function test_hapus_buku_mengeluarkan_piutang_dan_menjurnal(): void
    {
        $produk = $this->produkPinjaman('konvensional', 'flat');
        $pinjaman = $this->buatPinjaman($produk, ['saldo_pokok' => 750_000]);

        PinjamanService::hapusBuku($pinjaman, 'Tidak tertagih', $this->user->id);

        $pinjaman->refresh();
        $this->assertSame('hapus_buku', $pinjaman->status);
        $this->assertSame(0, (int) $pinjaman->saldo_pokok);

        $kreditPiutang = JurnalDetail::where('coa_id', $this->coa('1.1.3.01')->id)->sum('kredit');
        $this->assertSame(750_000, (int) $kreditPiutang);
    }

    public function test_kontrak_syariah_menampilkan_nomor_akad_dan_nisbah(): void
    {
        $produk = $this->produkPinjaman('mudharabah', 'mudharabah');
        $pinjaman = $this->buatPinjaman($produk, [
            'nomor_akad' => 'AKAD-TEST-001',
            'nisbah_anggota' => 70,
            'nisbah_koperasi' => 30,
            'saldo_margin' => 0,
        ]);

        $html = view('documents.kontrak-pinjaman', [
            'p' => $pinjaman->load('anggota', 'produk', 'jadwal'),
            'tenant' => $this->tenant,
        ])->render();

        $this->assertStringContainsString('AKAD PEMBIAYAAN SYARIAH', $html);
        $this->assertStringContainsString('AKAD-TEST-001', $html);
        $this->assertStringContainsString('70', $html);
        $this->assertStringContainsString('30', $html);
    }

    public function test_rahn_ltv_dan_eksekusi_jaminan(): void
    {
        $produk = $this->produkPinjaman('rahn', 'rahn');
        $pinjaman = $this->buatPinjaman($produk, [
            'plafon' => 1_000_000,
            'pokok' => 1_000_000,
            'saldo_pokok' => 1_000_000,
            'saldo_margin' => 100_000,
            'dps_status' => 'approved',
        ]);

        $jaminan = PinjamanJaminan::create([
            'tenant_id' => $this->tenant->id,
            'pinjaman_id' => $pinjaman->id,
            'jenis' => 'emas',
            'nama' => 'Emas 10 gram',
            'nilai_taksiran' => 1_000_000,
            'ltv' => 80,
            'status' => 'ditahan',
        ]);

        try {
            PinjamanService::cairkan($pinjaman, $this->kas->id);
            $this->fail('Rahn dengan LTV kurang harus ditolak.');
        } catch (\InvalidArgumentException) {
            // expected
        }

        $jaminan->update(['nilai_taksiran' => 2_000_000]);
        PinjamanService::cairkan($pinjaman->fresh(), $this->kas->id);

        $pinjaman = PinjamanService::eksekusiJaminan(
            $pinjaman->fresh(),
            $jaminan->fresh(),
            1_200_000,
            $this->kas->id,
        );

        $this->assertSame('lunas', $pinjaman->status);
        $this->assertSame('dieksekusi', $jaminan->fresh()->status);

        $jurnal = Jurnal::where('referensi_type', PinjamanJaminan::class)
            ->where('referensi_id', $jaminan->id)->firstOrFail();

        $this->assertSame(100_000, (int) JurnalDetail::where('jurnal_id', $jurnal->id)
            ->where('coa_id', $this->coa('2.1.2.01')->id)->sum('kredit'));
    }

    public function test_signature_provider_http_psre(): void
    {
        Setting::set('signature_provider', 'http', 'signature');
        Setting::set('signature_endpoint', 'https://pse.test/sign', 'signature');
        Setting::set('signature_api_key', 'secret', 'signature');

        Http::fake([
            'https://pse.test/sign' => Http::response(['signature' => 'ext-signature', 'reference' => 'PSRE-001'], 200),
            'https://pse.test/sign/verify' => Http::response(['valid' => true], 200),
        ]);

        Storage::fake('local');
        Storage::disk('local')->put('pinjaman/akad/akad.pdf', 'isi-akad');

        $produk = $this->produkPinjaman('murabahah', 'murabahah');
        $pinjaman = $this->buatPinjaman($produk);

        $dok = PinjamanAkadDokumen::create([
            'tenant_id' => $this->tenant->id,
            'pinjaman_id' => $pinjaman->id,
            'versi' => 1,
            'file_path' => 'pinjaman/akad/akad.pdf',
            'signed_by_name' => 'Ketua',
        ]);

        $dok->tandaTangani($this->user);

        $this->assertSame('ext-signature', $dok->fresh()->signature_hash);
        $this->assertSame('http', $dok->fresh()->signature_provider);
        $this->assertSame('PSRE-001', $dok->fresh()->signature_ref);
        $this->assertTrue($dok->fresh()->signatureValid());
    }

    public function test_portal_syariah_anggota(): void
    {
        $produk = $this->produkSimpanan('mudharabah', 0, 70);
        $this->simpanan($produk, 750_000);

        $this->actingAs($this->user)
            ->get('/portal/syariah')
            ->assertOk()
            ->assertSee('Portofolio Syariah')
            ->assertSee('750.000');
    }

    public function test_api_syariah_anggota(): void
    {
        $produk = $this->produkSimpanan('mudharabah', 0, 70);
        $simpanan = $this->simpanan($produk, 500_000);

        SimpananTransaksi::create([
            'tenant_id' => $this->tenant->id,
            'simpanan_id' => $simpanan->id,
            'nomor' => 'STR-API-001',
            'tanggal' => now()->toDateString(),
            'jenis' => 'bagi_hasil',
            'jumlah' => 25_000,
            'saldo_sebelum' => 500_000,
            'saldo_sesudah' => 525_000,
            'keterangan' => 'Bagi hasil uji',
        ]);

        Sanctum::actingAs($this->user);

        $ringkasan = $this->getJson('/api/v1/syariah/ringkasan');
        $ringkasan->assertOk()->assertJsonPath('data.total_simpanan_syariah', 500_000)
            ->assertJsonPath('data.total_bagi_hasil', 25_000);

        $this->getJson('/api/v1/syariah/akad')->assertOk();
        $this->getJson('/api/v1/syariah/bagi-hasil')->assertOk()->assertJsonPath('total', 25_000);
    }

    public function test_istishna_progres_mengaktifkan_termin(): void
    {
        $produk = $this->produkPinjaman('istishna', 'istishna');
        $pinjaman = PinjamanService::ajukan([
            'anggota_id' => $this->anggota->id,
            'produk_id' => $produk->id,
            'plafon' => 1_000_000,
            'tenor' => 6,
            'opts' => [
                'termin_persen' => [30, 40, 30],
                'termin_bulan' => [1, 3, 6],
            ],
        ]);

        $pinjaman->update(['dps_status' => 'approved']);
        PinjamanService::cairkan($pinjaman->fresh(), $this->kas->id, Carbon::parse('2026-01-01'));

        $this->assertSame(3, $pinjaman->fresh()->jadwal()->count());

        IstishnaProgressService::catat($pinjaman->fresh(), 35, Carbon::parse('2026-02-01'));
        $this->assertSame('jatuh_tempo', $pinjaman->fresh()->jadwal()->orderBy('angsuran_ke')->first()->status);

        IstishnaProgressService::catat($pinjaman->fresh(), 75, Carbon::parse('2026-03-01'));
        $this->assertSame(2, $pinjaman->fresh()->istishnaProgres()->count());
        $this->assertSame('jatuh_tempo', $pinjaman->fresh()->jadwal()->orderBy('angsuran_ke')->skip(1)->first()->status);

        $this->expectException(\InvalidArgumentException::class);
        IstishnaProgressService::catat($pinjaman->fresh(), 50);
    }

    public function test_investasi_terikat_penyertaan_bagi_hasil_dan_pengembalian(): void
    {
        $inv = InvestasiTerikatService::catat([
            'nama_investor' => 'Bapak Investor',
            'jenis' => 'mudharabah_muqayyadah',
            'nilai_penyertaan' => 10_000_000,
            'nisbah_investor' => 60,
            'nisbah_koperasi' => 40,
            'kas_id' => $this->kas->id,
            'tanggal_mulai' => '2026-01-01',
        ]);

        $this->assertSame('aktif', $inv->status);
        $this->assertSame(10_000_000, (int) JurnalDetail::where('jurnal_id', $inv->jurnal_id)
            ->where('coa_id', $this->coa('2.4.1')->id)->sum('kredit'));

        $bh = InvestasiTerikatService::distribusikan($inv, 1_000_000, '2026-01', Carbon::parse('2026-01-31'));

        $this->assertSame(600_000, (int) $bh->porsi_investor);
        $this->assertSame(400_000, (int) $bh->porsi_koperasi);
        $this->assertSame(600_000, (int) JurnalDetail::where('jurnal_id', $bh->jurnal_id)
            ->where('coa_id', $this->coa('5.1.12')->id)->sum('debit'));

        // Idempotent per periode.
        $ulang = InvestasiTerikatService::distribusikan($inv, 999_999, '2026-01');
        $this->assertSame($bh->id, $ulang->id);

        InvestasiTerikatService::kembalikan($inv, $this->kas->id, Carbon::parse('2026-02-01'));

        $this->assertSame('selesai', $inv->fresh()->status);
    }

    public function test_zakat_dan_infaq_masuk_dana_khusus(): void
    {
        $trx = ZakatService::catat([
            'jenis' => 'zakat_maal',
            'arah' => 'masuk',
            'jumlah' => 100_000,
            'kas_id' => $this->kas->id,
            'muzakki_nama' => 'Bapak Uji',
        ]);

        $this->assertInstanceOf(ZakatTransaksi::class, $trx);
        $this->assertNotNull($trx->jurnal_id);

        $kreditDana = JurnalDetail::where('jurnal_id', $trx->jurnal_id)
            ->where('coa_id', $this->coa('2.3.1')->id)->sum('kredit');
        $this->assertSame(100_000, (int) $kreditDana);

        $dana = ZakatService::laporanDana(now()->startOfMonth()->toDateString(), now()->toDateString());
        $zakat = collect($dana)->firstWhere('fund', 'Dana Zakat');
        $this->assertSame(100_000, (int) ($zakat['penerimaan'] ?? 0));
        $this->assertSame(100_000, (int) ($zakat['saldo_akhir'] ?? 0));
    }

    public function test_repair_jurnal_detail_mengisi_jurnal_tanpa_detail(): void
    {
        $jurnal = Jurnal::create([
            'tenant_id' => $this->tenant->id,
            'nomor' => 'JU-TEST-0001',
            'tanggal' => now()->toDateString(),
            'tipe' => 'simpanan',
            'keterangan' => 'Setoran demo tanpa detail',
            'total_debit' => 250_000,
            'total_kredit' => 250_000,
            'is_posted' => true,
            'posted_at' => now(),
        ]);

        $this->artisan('koperasi:repair-jurnal-detail', ['--tenant' => $this->tenant->id])->assertSuccessful();

        $details = JurnalDetail::where('jurnal_id', $jurnal->id)->get();
        $this->assertCount(2, $details);
        $this->assertSame(250_000, (int) $details->sum('debit'));
        $this->assertSame(250_000, (int) $details->sum('kredit'));

        // Idempotent: run ulang tidak menambah baris.
        $this->artisan('koperasi:repair-jurnal-detail', ['--tenant' => $this->tenant->id])->assertSuccessful();
        $this->assertSame(2, JurnalDetail::where('jurnal_id', $jurnal->id)->count());
    }

    public function test_murabahah_beli_aset_dan_margin_ditangguhkan(): void
    {
        $produk = $this->produkPinjaman('murabahah', 'murabahah', ['margin_persen' => 20]);
        $pinjaman = $this->buatPinjaman($produk, [
            'status' => 'pengajuan',
            'total_bayar' => 1_200_000,
            'margin_total' => 200_000,
            'saldo_margin' => 200_000,
            'dps_status' => 'approved',
        ]);

        PinjamanService::beliAsetMurabahah($pinjaman, 1_000_000, $this->kas->id, 'Laptop', 'Toko IT');

        $pinjaman->update(['status' => 'aktif']);
        PinjamanService::cairkan($pinjaman->fresh(), $this->kas->id, Carbon::parse('2026-01-01'));

        $jual = Jurnal::where('referensi_type', Pinjaman::class)
            ->where('referensi_id', $pinjaman->id)
            ->where('keterangan', 'like', 'Penjualan murabahah%')
            ->firstOrFail();

        $this->assertSame(1_200_000, (int) JurnalDetail::where('jurnal_id', $jual->id)
            ->where('coa_id', $this->coa('1.1.3.02')->id)->sum('debit'));
        $this->assertSame(1_000_000, (int) JurnalDetail::where('jurnal_id', $jual->id)
            ->where('coa_id', $this->coa('1.1.4')->id)->sum('kredit'));
        $this->assertSame(200_000, (int) JurnalDetail::where('jurnal_id', $jual->id)
            ->where('coa_id', $this->coa('2.1.4')->id)->sum('kredit'));

        $bayar = PinjamanService::bayar($pinjaman->fresh(), 1_200_000, $this->kas->id, Carbon::parse('2026-02-01'));
        PinjamanService::verifikasiPembayaran($bayar, true);

        $this->assertSame('lunas', $pinjaman->fresh()->status);
        $this->assertSame(200_000, (int) JurnalDetail::where('jurnal_id', $bayar->fresh()->jurnal_id)
            ->where('coa_id', $this->coa('2.1.4')->id)->sum('debit'));
    }

    public function test_salam_diselesaikan_dengan_serah_terima_barang(): void
    {
        $produk = $this->produkPinjaman('salam', 'salam');
        $pinjaman = $this->buatPinjaman($produk, [
            'saldo_pokok' => 1_000_000,
            'dps_status' => 'approved',
        ]);

        $pinjaman = PinjamanService::serahTerimaSalam($pinjaman, 1_000_000);

        $this->assertSame('lunas', $pinjaman->status);
        $this->assertSame(0, (int) $pinjaman->saldo_pokok);

        $jurnal = Jurnal::where('referensi_type', Pinjaman::class)
            ->where('referensi_id', $pinjaman->id)->firstOrFail();

        $this->assertSame(1_000_000, (int) JurnalDetail::where('jurnal_id', $jurnal->id)
            ->where('coa_id', $this->coa('1.1.4')->id)->sum('debit'));
        $this->assertSame(1_000_000, (int) JurnalDetail::where('jurnal_id', $jurnal->id)
            ->where('coa_id', $this->coa('1.1.3.07')->id)->sum('kredit'));
    }

    public function test_kalkulator_zakat_maal_dan_fitrah(): void
    {
        $maal = ZakatService::hitungZakatMaal(100_000_000, 10_000_000, 85_000_000);
        $this->assertTrue($maal['wajib']);
        $this->assertSame(90_000_000, $maal['dasar']);
        $this->assertSame(2_250_000, $maal['zakat']);

        $belum = ZakatService::hitungZakatMaal(50_000_000, 0, 85_000_000);
        $this->assertFalse($belum['wajib']);
        $this->assertSame(0, $belum['zakat']);

        $this->assertSame(75_000, ZakatService::hitungZakatFitrah(2, 15_000));
    }

    public function test_dokumen_akad_menyimpan_hash_sha256(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('pinjaman/akad/akad.pdf', 'isi-akad-syariah');

        $produk = $this->produkPinjaman('murabahah', 'murabahah');
        $pinjaman = $this->buatPinjaman($produk);

        $dok = PinjamanAkadDokumen::create([
            'tenant_id' => $this->tenant->id,
            'pinjaman_id' => $pinjaman->id,
            'versi' => 1,
            'file_path' => 'pinjaman/akad/akad.pdf',
            'signed_at' => now()->toDateString(),
            'signed_by_name' => 'Ketua',
        ]);

        $this->assertSame(hash('sha256', 'isi-akad-syariah'), $dok->file_hash);
        $this->assertSame(1, $dok->versi);

        $this->assertNull($dok->signature_hash);
        $dok->tandaTangani($this->user);
        $this->assertNotNull($dok->signature_hash);
        $this->assertTrue($dok->signatureValid());
    }

    public function test_laporan_syariah_memisahkan_dana_syirkah_temporer(): void
    {
        $produk = $this->produkSimpanan('mudharabah', 0, 70);

        SimpananService::bukaRekening($this->anggota->id, $produk->id, 1_000_000, $this->kas->id);

        $laporan = LaporanSyariahService::laporan(now()->startOfMonth()->toDateString(), now()->toDateString());

        $this->assertSame(1_000_000, (int) $laporan['posisi']['dana_syirkah']);
        $this->assertSame(0, (int) $laporan['posisi']['kewajiban_lain']);
        $this->assertSame(0, (int) $laporan['posisi']['selisih']);
        $this->assertArrayHasKey('zakat', $laporan['syariah']);
    }

    public function test_bonus_wadiah_sukarela_dan_berjurnal(): void
    {
        $produk = $this->produkSimpanan('wadiah', 0);
        $simpanan = $this->simpanan($produk, 1_000_000);

        $trx = WadiahBonusService::post($simpanan, 50_000);

        $this->assertSame(1_050_000, (int) $simpanan->fresh()->saldo);
        $this->assertNotNull($trx->jurnal_id);

        $kredit = JurnalDetail::where('jurnal_id', $trx->jurnal_id)
            ->where('coa_id', $this->coa('2.2.1.05')->id)->sum('kredit');
        $this->assertSame(50_000, (int) $kredit);
    }

    public function test_mode_syariah_menolak_rekening_simpanan_konvensional(): void
    {
        $this->tenant->update(['operation_mode' => 'syariah']);
        $produk = $this->produkSimpanan('konvensional', 3);

        $this->expectException(\InvalidArgumentException::class);

        SimpananService::bukaRekening($this->anggota->id, $produk->id);
    }

    public function test_dps_wajib_sebelum_pencairan_syariah(): void
    {
        $produk = $this->produkPinjaman('murabahah', 'murabahah');
        $pinjaman = PinjamanService::ajukan([
            'anggota_id' => $this->anggota->id,
            'produk_id' => $produk->id,
            'plafon' => 1_000_000,
            'tenor' => 12,
        ]);

        $this->assertSame('pending', $pinjaman->dps_status);

        try {
            PinjamanService::cairkan($pinjaman, $this->kas->id);
            $this->fail('Pencairan syariah seharusnya ditolak sebelum DPS.');
        } catch (\InvalidArgumentException) {
            // expected
        }

        $role = Role::firstOrCreate(['name' => 'dps', 'guard_name' => 'web']);
        $this->user->assignRole($role);

        PinjamanService::reviewDps($pinjaman, true, 'Sesuai akad', $this->user->id);

        $this->assertSame('approved', $pinjaman->fresh()->dps_status);
        PinjamanService::cairkan($pinjaman->fresh(), $this->kas->id);
        $this->assertNotNull($pinjaman->fresh()->tanggal_pencairan);
    }

    private function buatPinjaman(ProdukPinjaman $produk, array $overrides = []): Pinjaman
    {
        return Pinjaman::create(array_merge([
            'tenant_id' => $this->tenant->id,
            'anggota_id' => $this->anggota->id,
            'produk_id' => $produk->id,
            'nomor_akad' => 'AKAD-'.uniqid(),
            'tanggal_pengajuan' => '2026-01-01',
            'tanggal_akad' => '2026-01-01',
            'plafon' => 1_000_000,
            'pokok' => 1_000_000,
            'margin_total' => 0,
            'total_bayar' => 1_000_000,
            'tenor' => 12,
            'bunga_persen' => $produk->bunga_persen,
            'margin_persen' => $produk->margin_persen,
            'saldo_pokok' => 1_000_000,
            'saldo_margin' => 0,
            'total_biaya' => 0,
            'pencairan_bersih' => 1_000_000,
            'status' => 'aktif',
            'kolektabilitas' => 'lancar',
        ], $overrides));
    }
}
