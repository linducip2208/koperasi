<?php

namespace App\Domain\Pinjaman;

use App\Domain\Akuntansi\JurnalService;
use App\Domain\Calculation\CalculatorFactory;
use App\Domain\Numbering\NumberingService;
use App\Domain\Simpanan\SimpananService;
use App\Models\Anggota;
use App\Models\Coa;
use App\Models\Kas;
use App\Models\Pinjaman;
use App\Models\PinjamanApproval;
use App\Models\PinjamanJadwal;
use App\Models\PinjamanJaminan;
use App\Models\PinjamanPembayaran;
use App\Models\PinjamanRestrukturisasi;
use App\Models\ProdukPinjaman;
use App\Models\User;
use App\Support\CooperativeContext;
use App\Support\Tenant\CurrentTenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PinjamanService
{
    public const APPROVAL_LEVELS = [
        1 => ['jabatan' => 'AO', 'role' => 'ao'],
        2 => ['jabatan' => 'Manajer', 'role' => 'manajer'],
        3 => ['jabatan' => 'Ketua/Admin', 'role' => 'admin'],
    ];

    public const DENDA_PERSEN_PER_HARI = 0.1; // fallback 0.1% per hari bila produk belum diatur

    /** Akad yang wajib punya parameter ekspektasi/ujrah agar tidak menghasilkan margin nol. */
    public const AKAD_BAGI_HASIL = ['mudharabah', 'musyarakah'];

    public const AKAD_UJRAH = ['ijarah', 'ijarah_mb', 'rahn', 'wakalah', 'kafalah', 'hawalah'];

    /** Relasi akad → metode kalkulator yang sah (salam/istishna memakai pola murabahah). */
    public const AKAD_METODE = [
        'murabahah' => ['murabahah'],
        'salam' => ['salam'],
        'istishna' => ['istishna'],
        'mudharabah' => ['mudharabah'],
        'musyarakah' => ['musyarakah'],
        'ijarah' => ['ijarah'],
        'ijarah_mb' => ['ijarah_mb'],
        'qardh' => ['qardh'],
        'rahn' => ['rahn'],
        'wakalah' => ['wakalah'],
        'kafalah' => ['kafalah'],
        'hawalah' => ['hawalah'],
    ];

    public static function cekKemampuanBayar(int $anggotaId, int $cicilanBaru): array
    {
        $anggota = Anggota::findOrFail($anggotaId);
        $totalCicilan = $anggota->totalCicilanPerBulan();
        $maksCicilan = $anggota->maxCicilanBulanan();
        $totalSetelah = $totalCicilan + $cicilanBaru;
        $rasioSetelah = $maksCicilan > 0 ? round(($totalSetelah / $anggota->penghasilan_bulanan) * 100, 2) : 100;

        return [
            'anggota_id' => $anggotaId,
            'penghasilan_bulanan' => $anggota->penghasilan_bulanan,
            'total_hutang' => $anggota->totalHutang(),
            'cicilan_saat_ini' => $totalCicilan,
            'cicilan_baru' => $cicilanBaru,
            'total_cicilan_setelah' => $totalSetelah,
            'maks_cicilan_40pct' => $maksCicilan,
            'rasio_saat_ini' => $anggota->rasioHutang(),
            'rasio_setelah' => $rasioSetelah,
            'layak' => $totalSetelah <= $maksCicilan || $maksCicilan === 0,
        ];
    }

    public static function ajukan(array $data): Pinjaman
    {
        $produk = ProdukPinjaman::findOrFail($data['produk_id']);

        self::validasiAkad($produk);

        if ($data['plafon'] < $produk->plafon_minimum || $data['plafon'] > $produk->plafon_maksimum) {
            throw new InvalidArgumentException('Plafon di luar batas produk.');
        }
        if ($data['tenor'] < $produk->tenor_minimum || $data['tenor'] > $produk->tenor_maksimum) {
            throw new InvalidArgumentException('Tenor di luar batas produk.');
        }

        $opts = $data['opts'] ?? [];
        $opts = self::lengkapiOpts($produk, $opts);
        self::validasiParameterAkad($produk, $opts);

        $rate = $produk->isSyariah() ? (float) $produk->margin_persen : (float) $produk->bunga_persen;
        $calc = CalculatorFactory::for($produk->metode_perhitungan);
        $hasil = $calc->generate((int) $data['plafon'], $rate, (int) $data['tenor'], $opts);

        $biayaAdmin = (int) ($produk->biaya_admin_flat + $data['plafon'] * $produk->biaya_admin_persen / 100);
        $biayaProvisi = (int) ($data['plafon'] * $produk->biaya_provisi_persen / 100);
        $biayaAsuransi = (int) ($data['plafon'] * $produk->biaya_asuransi_persen / 100);
        $biayaMaterai = (int) $produk->biaya_materai;
        $totalBiaya = $biayaAdmin + $biayaProvisi + $biayaAsuransi + $biayaMaterai;
        $cair = (int) $data['plafon'] - $totalBiaya;

        return DB::transaction(function () use ($data, $produk, $rate, $hasil, $opts, $biayaAdmin, $biayaProvisi, $biayaAsuransi, $biayaMaterai, $totalBiaya, $cair) {
            $pinjaman = Pinjaman::create([
                'tenant_id' => CurrentTenant::id(),
                'cabang_id' => $data['cabang_id'] ?? auth()->user()?->cabang_id,
                'anggota_id' => $data['anggota_id'],
                'produk_id' => $produk->id,
                'nomor_akad' => NumberingService::next('pinjaman', 'PJM-', '{prefix}{ymd}-{seq:5}'),
                'tanggal_pengajuan' => $data['tanggal_pengajuan'] ?? now()->toDateString(),
                'plafon' => $data['plafon'],
                'pokok' => $data['plafon'],
                'margin_total' => $hasil['total_margin'],
                'total_bayar' => $hasil['total_bayar'],
                'tenor' => $data['tenor'],
                'bunga_persen' => $produk->isSyariah() ? 0 : $rate,
                'margin_persen' => $produk->isSyariah() ? $rate : 0,
                'nisbah_anggota' => $produk->nisbah_anggota,
                'nisbah_koperasi' => $produk->nisbah_koperasi,
                'biaya_admin' => $biayaAdmin,
                'biaya_provisi' => $biayaProvisi,
                'biaya_asuransi' => $biayaAsuransi,
                'biaya_materai' => $biayaMaterai,
                'total_biaya' => $totalBiaya,
                'pencairan_bersih' => $cair,
                'saldo_pokok' => $data['plafon'],
                'saldo_margin' => $hasil['total_margin'],
                'tujuan' => $data['tujuan'] ?? null,
                'status' => 'pengajuan',
                'kolektabilitas' => 'lancar',
                'dps_status' => $produk->isSyariah() ? 'pending' : 'not_required',
                'ao_id' => $data['ao_id'] ?? auth()->id(),
                'meta' => array_merge($data['meta'] ?? [], ['akad_opts' => $opts]),
            ]);

            self::generateApprovalLevels($pinjaman);

            return $pinjaman;
        });
    }

    // ─── Multi-Level Approval ───────────────────────────────────────

    public static function generateApprovalLevels(Pinjaman $pinjaman): void
    {
        foreach (self::APPROVAL_LEVELS as $level => $config) {
            PinjamanApproval::create([
                'tenant_id' => $pinjaman->tenant_id,
                'pinjaman_id' => $pinjaman->id,
                'level' => $level,
                'jabatan' => $config['jabatan'],
                'keputusan' => 'pending',
            ]);
        }
    }

    public static function approve(Pinjaman $pinjaman, int $userId): Pinjaman
    {
        $user = User::findOrFail($userId);

        $nextPending = $pinjaman->approval()
            ->where('keputusan', 'pending')
            ->orderBy('level')
            ->first();

        if (! $nextPending) {
            throw new InvalidArgumentException('Semua level sudah memberikan keputusan.');
        }

        // Penegakan wewenang: hanya role level berjalan (atau super-admin) yang sah.
        $requiredRole = self::APPROVAL_LEVELS[$nextPending->level]['role'] ?? null;
        $userRoles = $user->roles->pluck('name')->all();
        $boleh = $requiredRole
            && (in_array($requiredRole, $userRoles, true) || in_array('super-admin', $userRoles, true));
        if (! $boleh) {
            throw new InvalidArgumentException("Level {$nextPending->level} ({$nextPending->jabatan}) hanya boleh disetujui role '{$requiredRole}'.");
        }
        $nextPending->update([
            'user_id' => $userId,
            'keputusan' => 'setuju',
            'decided_at' => now(),
        ]);

        $allApproved = $pinjaman->approval()
            ->where('keputusan', '!=', 'setuju')
            ->doesntExist();

        if ($allApproved) {
            $pinjaman->update([
                'status' => 'aktif',
                'approved_by' => $userId,
                'approved_at' => now(),
                'tanggal_akad' => $pinjaman->tanggal_akad ?? now()->toDateString(),
            ]);
        }

        return $pinjaman->refresh();
    }

    public static function tolak(Pinjaman $pinjaman, int $userId, string $alasan): Pinjaman
    {
        DB::transaction(function () use ($pinjaman, $userId, $alasan) {
            $pinjaman->approval()->where('keputusan', 'pending')->update([
                'user_id' => $userId,
                'keputusan' => 'tolak',
                'catatan' => $alasan,
                'decided_at' => now(),
            ]);

            $pinjaman->update([
                'status' => 'ditolak',
                'rejected_by' => $userId,
                'rejected_at' => now(),
                'alasan_tolak' => $alasan,
            ]);
        });

        return $pinjaman->refresh();
    }

    // ─── Jadwal ─────────────────────────────────────────────────────

    public static function generateJadwal(Pinjaman $pinjaman, ?Carbon $tanggalMulai = null): void
    {
        $produk = $pinjaman->produk;
        $rate = self::ratePinjaman($pinjaman);
        $calc = CalculatorFactory::for($produk->metode_perhitungan);
        $opts = self::lengkapiOpts($produk, $pinjaman->meta['akad_opts'] ?? []);
        $hasil = $calc->generate($pinjaman->pokok, $rate, $pinjaman->tenor, $opts);

        $tanggalMulai ??= Carbon::parse($pinjaman->tanggal_pencairan ?? now())->startOfDay();
        $pinjaman->jadwal()->delete();

        foreach ($hasil['schedule'] as $row) {
            PinjamanJadwal::create([
                'tenant_id' => $pinjaman->tenant_id,
                'pinjaman_id' => $pinjaman->id,
                'angsuran_ke' => $row['angsuran_ke'],
                'tanggal_jatuh_tempo' => $tanggalMulai->copy()->addMonths((int) ($row['bulan'] ?? $row['angsuran_ke'])),
                'pokok' => $row['pokok'],
                'margin' => $row['margin'],
                'total_angsuran' => $row['total'],
                'saldo_pokok' => $row['saldo_pokok'],
                'status' => 'belum_jatuh_tempo',
            ]);
        }
    }

    // ─── Denda Keterlambatan ────────────────────────────────────────

    public static function hitungDendaHarian(Pinjaman $pinjaman): void
    {
        $hariIni = now()->startOfDay();
        $produk = $pinjaman->produk;
        $isSyariah = (bool) $produk?->isSyariah();
        $isNonPrincipal = in_array($produk?->akad_type, ['ijarah', 'kafalah'], true);
        $dendaPersen = (float) ($produk->denda_persen_per_hari ?? ($isSyariah ? 0.05 : self::DENDA_PERSEN_PER_HARI));
        $dendaFlat = (int) ($produk->denda_flat_per_hari ?? 0);

        $jadwalTelat = $pinjaman->jadwal()
            ->whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo', 'telat'])
            ->where('tanggal_jatuh_tempo', '<', $hariIni)
            ->where(function ($q) {
                $q->where('terbayar_pokok', '<', \DB::raw('pokok'))
                    ->orWhere('terbayar_margin', '<', \DB::raw('margin'));
            })
            ->get();

        foreach ($jadwalTelat as $j) {
            if ($j->status === 'belum_jatuh_tempo') {
                $j->status = 'jatuh_tempo';
            }

            $telatHari = (int) $j->tanggal_jatuh_tempo->diffInDays($hariIni);
            if ($telatHari < 1) {
                continue;
            }

            // Syariah: ta'zir dihitung dari pokok terutang (bukan margin),
            // dan dibatasi maksimal sebesar satu angsuran agar tidak memberatkan.
            $dasar = ($isSyariah && ! $isNonPrincipal)
                ? max(0, (int) $j->pokok - (int) $j->terbayar_pokok)
                : (int) $j->total_angsuran;

            $dendaBaru = (int) round($dasar * ($dendaPersen / 100) * $telatHari)
                + ($dendaFlat * $telatHari);

            if ($isSyariah) {
                $dendaBaru = min($dendaBaru, (int) $j->total_angsuran);
            }

            $j->denda = max($j->denda, $dendaBaru);

            if ($j->status !== 'telat' && $telatHari > 1) {
                $j->status = 'telat';
            }

            $j->save();
        }

        // Update kolektabilitas — hitung di PHP (driver-safe, tanpa DATEDIFF mentah).
        $maxTelat = $pinjaman->jadwal()
            ->where('status', 'telat')
            ->pluck('tanggal_jatuh_tempo')
            ->map(fn ($t) => (int) Carbon::parse($t)->diffInDays($hariIni))
            ->max();

        $kolektabilitas = 'lancar';
        if ($maxTelat >= 1 && $maxTelat <= 30) {
            $kolektabilitas = 'dpk';
        }
        if ($maxTelat >= 31 && $maxTelat <= 60) {
            $kolektabilitas = 'kurang_lancar';
        }
        if ($maxTelat >= 61 && $maxTelat <= 90) {
            $kolektabilitas = 'diragukan';
        }
        if ($maxTelat >= 91) {
            $kolektabilitas = 'macet';
        }

        if ($maxTelat !== null) {
            $pinjaman->update([
                'kolektabilitas' => $kolektabilitas,
                'tunggakan_hari' => $maxTelat,
                'tunggakan_pokok' => $jadwalTelat->sum(fn ($j) => max(0, $j->pokok - $j->terbayar_pokok)),
                'tunggakan_margin' => $jadwalTelat->sum(fn ($j) => max(0, $j->margin - $j->terbayar_margin)),
                'tunggakan_denda' => $jadwalTelat->sum(fn ($j) => max(0, $j->denda - $j->terbayar_denda)),
            ]);

            if ($kolektabilitas === 'macet') {
                $pinjaman->update(['status' => 'macet']);
            }
        }
    }

    // ─── Pencairan ──────────────────────────────────────────────────

    public static function cairkan(Pinjaman $pinjaman, int $kasId, ?Carbon $tanggal = null, ?string $buktiPencairan = null): Pinjaman
    {
        $tanggal ??= now();

        return DB::transaction(function () use ($pinjaman, $kasId, $tanggal, $buktiPencairan) {
            $produk = $pinjaman->produk;
            $isIjarahMurni = in_array($produk?->akad_type, ['ijarah', 'kafalah'], true);

            if ($produk?->isSyariah() && ! in_array($pinjaman->dps_status, ['approved', 'not_required'], true)) {
                throw new InvalidArgumentException('Pembiayaan syariah belum disetujui DPS — pencairan ditolak.');
            }

            if ($produk?->akad_type === 'rahn') {
                $jaminan = $pinjaman->jaminan()->whereIn('status', ['aktif', 'ditahan'])->get();
                if ($jaminan->isEmpty()) {
                    throw new InvalidArgumentException('Rahn wajib memiliki jaminan gadai sebelum dicairkan.');
                }

                $nilaiLtv = (int) $jaminan->sum(fn (PinjamanJaminan $j) => (int) round(
                    (int) $j->nilai_taksiran * (((float) ($j->ltv ?: 80)) / 100)
                ));

                if ($nilaiLtv < (int) $pinjaman->plafon) {
                    throw new InvalidArgumentException('Nilai taksiran jaminan × LTV tidak menutup plafon rahn.');
                }
            }

            $pinjaman->update([
                'tanggal_pencairan' => $tanggal,
                'tanggal_jatuh_tempo' => $tanggal->copy()->addMonths($pinjaman->tenor),
                'status' => 'aktif',
                'bukti_pencairan' => $buktiPencairan,
                // Ijarah murni/kafalah: aset/penjaminan bukan piutang anggota.
                // Saldo pokok tidak boleh menggantung sehingga pinjaman bisa lunas.
                'saldo_pokok' => $isIjarahMurni ? 0 : $pinjaman->saldo_pokok,
            ]);

            self::generateJadwal($pinjaman, $tanggal);

            $asetMurabahah = $produk?->akad_type === 'murabahah'
                ? ($pinjaman->meta['murabahah_aset'] ?? null)
                : null;

            if ($asetMurabahah) {
                $hargaBeli = (int) ($asetMurabahah['harga_beli'] ?? $pinjaman->pokok);
                $marginDitangguhkan = (int) $pinjaman->total_bayar - $hargaBeli;

                if ($marginDitangguhkan < 0) {
                    throw new InvalidArgumentException('Harga beli melebihi harga jual murabahah.');
                }

                $coaPiutang = $produk?->coa_pokok_id
                    ? Coa::find($produk->coa_pokok_id)
                    : self::coa('1.1.3.02');
                $coaPersediaan = Coa::where('kode', '1.1.4')->first() ?? self::coa('1.1.3.99');
                $coaMargin = Coa::where('kode', '2.1.4')->first() ?? self::coa('2.1.1.01');

                $lines = [
                    ['coa_id' => $coaPiutang->id, 'debit' => (int) $pinjaman->total_bayar, 'kredit' => 0, 'keterangan' => 'Piutang murabahah (harga jual)'],
                    ['coa_id' => $coaPersediaan->id, 'debit' => 0, 'kredit' => $hargaBeli, 'keterangan' => 'Aset murabahah diserahkan'],
                ];

                if ($marginDitangguhkan > 0) {
                    $lines[] = ['coa_id' => $coaMargin->id, 'debit' => 0, 'kredit' => $marginDitangguhkan, 'keterangan' => 'Margin murabahah ditangguhkan'];
                }

                JurnalService::create(
                    "Penjualan murabahah {$pinjaman->nomor_akad}",
                    $lines,
                    [
                        'referensi_type' => Pinjaman::class,
                        'referensi_id' => $pinjaman->id,
                        'tanggal' => $tanggal->toDateString(),
                    ]
                );

                $pinjaman->update(['pencairan_bersih' => 0]);

                return $pinjaman->refresh();
            }

            $coaPokok = $isIjarahMurni
                ? (Coa::where('kode', '1.2.8')->first() ?? self::coa('1.2.4'))
                : (in_array($produk?->akad_type, ['salam'], true)
                    ? (Coa::where('kode', '1.1.3.07')->first() ?? ($produk?->coa_pokok_id ? Coa::find($produk->coa_pokok_id) : self::coa('1.1.3.01')))
                    : ($produk?->coa_pokok_id ? Coa::find($produk->coa_pokok_id) : self::coa('1.1.3.01')));
            $coaKas = self::coaKasFromKas($kasId);
            $coaAdmin = self::coa('4.2.1.01');
            $coaProvisi = self::coa('4.2.1.02');
            $coaAsuransi = self::coa('2.1.1.01');

            $details = [
                ['coa_id' => $coaPokok->id, 'debit' => $pinjaman->pokok, 'kredit' => 0, 'keterangan' => "Pencairan {$pinjaman->nomor_akad}"],
                ['coa_id' => $coaKas->id,   'debit' => 0, 'kredit' => $pinjaman->pencairan_bersih, 'keterangan' => 'Pencairan ke anggota'],
            ];

            if ($pinjaman->biaya_admin > 0) {
                $details[] = ['coa_id' => $coaAdmin->id,    'debit' => 0, 'kredit' => $pinjaman->biaya_admin, 'keterangan' => 'Biaya admin'];
            }
            if ($pinjaman->biaya_provisi > 0) {
                $details[] = ['coa_id' => $coaProvisi->id,  'debit' => 0, 'kredit' => $pinjaman->biaya_provisi, 'keterangan' => 'Provisi'];
            }
            if ($pinjaman->biaya_asuransi > 0) {
                $details[] = ['coa_id' => $coaAsuransi->id, 'debit' => 0, 'kredit' => $pinjaman->biaya_asuransi, 'keterangan' => 'Premi asuransi'];
            }

            JurnalService::create(
                "Pencairan pinjaman {$pinjaman->nomor_akad}",
                $details,
                ['referensi_type' => Pinjaman::class, 'referensi_id' => $pinjaman->id, 'tanggal' => $tanggal->toDateString()]
            );

            return $pinjaman->refresh();
        });
    }

    // ─── Pembayaran ─────────────────────────────────────────────────

    public static function bayar(Pinjaman $pinjaman, int $jumlah, int $kasId, ?Carbon $tanggal = null, string $metode = 'cash', ?string $buktiBayar = null, ?string $idempotencyKey = null, ?string $deviceId = null): PinjamanPembayaran
    {
        $tanggal ??= now();

        return DB::transaction(function () use ($pinjaman, $jumlah, $kasId, $tanggal, $metode, $buktiBayar, $idempotencyKey, $deviceId) {
            // Idempotency offline-ready: retry dengan key sama → kembalikan pembayaran awal.
            if ($idempotencyKey) {
                $ada = PinjamanPembayaran::where('idempotency_key', $idempotencyKey)->first();
                if ($ada) {
                    return $ada;
                }
            }
            $sisa = $jumlah;
            $alokasiPokok = 0;
            $alokasiMargin = 0;
            $alokasiDenda = 0;

            $jadwalBelumLunas = $pinjaman->jadwal()
                ->whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo', 'telat'])
                ->orderBy('angsuran_ke')
                ->get();

            foreach ($jadwalBelumLunas as $j) {
                if ($sisa <= 0) {
                    break;
                }

                $sisaDenda = $j->denda - $j->terbayar_denda;
                if ($sisaDenda > 0 && $sisa > 0) {
                    $bayarDenda = min($sisa, $sisaDenda);
                    $alokasiDenda += $bayarDenda;
                    $sisa -= $bayarDenda;
                }

                $sisaMargin = $j->margin - $j->terbayar_margin;
                if ($sisaMargin > 0 && $sisa > 0) {
                    $bayarMargin = min($sisa, $sisaMargin);
                    $alokasiMargin += $bayarMargin;
                    $sisa -= $bayarMargin;
                }

                $sisaPokok = $j->pokok - $j->terbayar_pokok;
                if ($sisaPokok > 0 && $sisa > 0) {
                    $bayarPokok = min($sisa, $sisaPokok);
                    $alokasiPokok += $bayarPokok;
                    $sisa -= $bayarPokok;
                }
            }

            $titipan = $sisa;

            $pembayaran = PinjamanPembayaran::create([
                'tenant_id' => $pinjaman->tenant_id,
                'pinjaman_id' => $pinjaman->id,
                'nomor' => NumberingService::next('pinjaman_bayar', 'PB-', '{prefix}{ymd}-{seq:5}'),
                'idempotency_key' => $idempotencyKey,
                'device_id' => $deviceId,
                'tanggal' => $tanggal,
                'jenis' => 'angsuran',
                'total_bayar' => $jumlah,
                'alokasi_pokok' => $alokasiPokok,
                'alokasi_margin' => $alokasiMargin,
                'alokasi_denda' => $alokasiDenda,
                'alokasi_titipan' => $titipan,
                'kas_id' => $kasId,
                'metode_bayar' => $metode,
                'status' => 'pending',
                'bukti_bayar' => $buktiBayar,
                'user_id' => auth()->id(),
            ]);

            return $pembayaran;
        });
    }

    public static function verifikasiPembayaran(PinjamanPembayaran $pembayaran, bool $disetujui, ?string $catatan = null): PinjamanPembayaran
    {
        if ($pembayaran->status !== 'pending') {
            throw new InvalidArgumentException('Pembayaran sudah diverifikasi sebelumnya.');
        }

        return DB::transaction(function () use ($pembayaran, $disetujui, $catatan) {
            $pembayaran->update([
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'catatan_verifikasi' => $catatan,
                'status' => $disetujui ? 'disetujui' : 'ditolak',
            ]);

            if (! $disetujui) {
                return $pembayaran;
            }

            $pinjaman = $pembayaran->pinjaman;
            $tanggal = $pembayaran->tanggal;

            $sisa = $pembayaran->total_bayar;
            $jadwalBelumLunas = $pinjaman->jadwal()
                ->whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo', 'telat'])
                ->orderBy('angsuran_ke')
                ->get();

            foreach ($jadwalBelumLunas as $j) {
                if ($sisa <= 0) {
                    break;
                }

                $sisaDenda = $j->denda - $j->terbayar_denda;
                if ($sisaDenda > 0 && $sisa > 0) {
                    $bayarDenda = min($sisa, $sisaDenda);
                    $j->terbayar_denda += $bayarDenda;
                    $sisa -= $bayarDenda;
                }

                $sisaMargin = $j->margin - $j->terbayar_margin;
                if ($sisaMargin > 0 && $sisa > 0) {
                    $bayarMargin = min($sisa, $sisaMargin);
                    $j->terbayar_margin += $bayarMargin;
                    $sisa -= $bayarMargin;
                }

                $sisaPokok = $j->pokok - $j->terbayar_pokok;
                if ($sisaPokok > 0 && $sisa > 0) {
                    $bayarPokok = min($sisa, $sisaPokok);
                    $j->terbayar_pokok += $bayarPokok;
                    $sisa -= $bayarPokok;
                }

                if ($j->terbayar_pokok >= $j->pokok && $j->terbayar_margin >= $j->margin) {
                    $j->status = 'lunas';
                    $j->tanggal_bayar = $tanggal;
                }
                $j->save();
            }

            $pinjaman->saldo_pokok = max(0, $pinjaman->saldo_pokok - $pembayaran->alokasi_pokok);
            $pinjaman->saldo_margin = max(0, $pinjaman->saldo_margin - $pembayaran->alokasi_margin);
            if ($pinjaman->saldo_pokok === 0 && $pinjaman->saldo_margin === 0) {
                $pinjaman->status = 'lunas';
            }
            $pinjaman->save();

            $coaKas = self::coaKasFromKas($pembayaran->kas_id);
            $coaPokok = $pinjaman->produk?->coa_pokok_id
                ? Coa::find($pinjaman->produk->coa_pokok_id)
                : self::coa('1.1.3.01');
            $coaPendBunga = $pinjaman->produk->isSyariah() ? self::coa('4.1.1.02') : self::coa('4.1.1.01');
            // Ta'zir syariah bukan pendapatan koperasi: wajib ke Dana Sosial (3.6).
            $coaPendDenda = $pinjaman->produk->isSyariah()
                ? (Coa::where('kode', '3.6')->first() ?? self::coa('4.2.1.03'))
                : (Coa::find($pinjaman->produk->coa_denda_id) ?? self::coa('4.2.1.03'));

            $asetMurabahah = $pinjaman->produk?->akad_type === 'murabahah'
                ? ($pinjaman->meta['murabahah_aset'] ?? null)
                : null;

            if ($asetMurabahah) {
                $marginDitangguhkan = (int) $pinjaman->total_bayar - (int) ($asetMurabahah['harga_beli'] ?? $pinjaman->pokok);
                $coaMargin = Coa::where('kode', '2.1.4')->first() ?? self::coa('2.1.1.01');

                $details = [
                    ['coa_id' => $coaKas->id, 'debit' => $pembayaran->total_bayar, 'kredit' => 0, 'keterangan' => "Penerimaan angsuran {$pinjaman->nomor_akad}"],
                    ['coa_id' => $coaPokok->id, 'debit' => 0, 'kredit' => $pembayaran->alokasi_pokok + $pembayaran->alokasi_margin, 'keterangan' => 'Pelunasan piutang murabahah'],
                ];

                if ($pembayaran->alokasi_margin > 0 && $marginDitangguhkan > 0) {
                    $details[] = ['coa_id' => $coaMargin->id, 'debit' => $pembayaran->alokasi_margin, 'kredit' => 0, 'keterangan' => 'Realisasi margin ditangguhkan'];
                    $details[] = ['coa_id' => $coaPendBunga->id, 'debit' => 0, 'kredit' => $pembayaran->alokasi_margin, 'keterangan' => 'Pendapatan margin'];
                }
            } else {
                $details = [
                    ['coa_id' => $coaKas->id, 'debit' => $pembayaran->total_bayar, 'kredit' => 0, 'keterangan' => "Penerimaan angsuran {$pinjaman->nomor_akad}"],
                ];
                if ($pembayaran->alokasi_pokok > 0) {
                    $details[] = ['coa_id' => $coaPokok->id,     'debit' => 0, 'kredit' => $pembayaran->alokasi_pokok,  'keterangan' => 'Pelunasan pokok'];
                }
                if ($pembayaran->alokasi_margin > 0) {
                    $details[] = ['coa_id' => $coaPendBunga->id, 'debit' => 0, 'kredit' => $pembayaran->alokasi_margin, 'keterangan' => 'Pendapatan '.($pinjaman->produk->isSyariah() ? 'margin' : 'bunga')];
                }
            }

            if ($pembayaran->alokasi_denda > 0) {
                $details[] = ['coa_id' => $coaPendDenda->id, 'debit' => 0, 'kredit' => $pembayaran->alokasi_denda, 'keterangan' => $pinjaman->produk->isSyariah() ? "Ta'zir ke dana sosial" : 'Pendapatan denda'];
            }
            if ($pembayaran->alokasi_titipan > 0) {
                $coaTitipan = self::coa('2.1.2.01');
                $details[] = ['coa_id' => $coaTitipan->id, 'debit' => 0, 'kredit' => $pembayaran->alokasi_titipan, 'keterangan' => 'Titipan kelebihan'];
            }

            $jurnal = JurnalService::create(
                "Pembayaran angsuran {$pinjaman->nomor_akad}",
                $details,
                ['referensi_type' => Pinjaman::class, 'referensi_id' => $pinjaman->id, 'tanggal' => $tanggal->toDateString()]
            );

            $pembayaran->update(['jurnal_id' => $jurnal->id]);

            return $pembayaran;
        });
    }

    // ─── Auto-Debet Simpanan ────────────────────────────────────────

    public static function autoDebetAngsuran(Pinjaman $pinjaman): ?PinjamanPembayaran
    {
        $jadwalJatuhTempo = $pinjaman->jadwal()
            ->whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo', 'telat'])
            ->where('tanggal_jatuh_tempo', '<=', now()->toDateString())
            ->orderBy('angsuran_ke')
            ->first();

        if (! $jadwalJatuhTempo) {
            return null;
        }

        $sisaPokok = max(0, $jadwalJatuhTempo->pokok - $jadwalJatuhTempo->terbayar_pokok);
        $sisaMargin = max(0, $jadwalJatuhTempo->margin - $jadwalJatuhTempo->terbayar_margin);
        $sisaDenda = max(0, $jadwalJatuhTempo->denda - $jadwalJatuhTempo->terbayar_denda);
        $totalTagihan = $sisaPokok + $sisaMargin + $sisaDenda;

        $simpananSukarela = $pinjaman->anggota->simpanan()
            ->where('status', 'aktif')
            ->whereHas('produk', fn ($q) => $q->whereIn('akad_type', ['konvensional', 'wadiah', 'mudharabah']))
            ->first();

        if (! $simpananSukarela || $simpananSukarela->saldo < $totalTagihan) {
            return null;
        }

        $kasDefault = Kas::where('aktif', true)->first();
        if (! $kasDefault) {
            return null;
        }

        return DB::transaction(function () use ($pinjaman, $simpananSukarela, $totalTagihan, $kasDefault) {
            SimpananService::tarik($simpananSukarela, $totalTagihan, $kasDefault->id, now(), 'auto_debet', 'Auto-debet angsuran '.$pinjaman->nomor_akad);

            // Bayar angsuran (auto-verifikasi)
            $pembayaran = self::bayar($pinjaman, $totalTagihan, $kasDefault->id, now(), 'auto_debet', null);

            return self::verifikasiPembayaran($pembayaran, true, 'Auto-debet dari simpanan');
        });
    }

    // ─── Restrukturisasi ────────────────────────────────────────────

    public static function restrukturisasi(Pinjaman $pinjaman, string $jenis, array $dataBaru, string $alasan): Pinjaman
    {
        $snapshot = [
            'plafon' => $pinjaman->plafon,
            'pokok' => $pinjaman->pokok,
            'saldo_pokok' => $pinjaman->saldo_pokok,
            'saldo_margin' => $pinjaman->saldo_margin,
            'margin_total' => $pinjaman->margin_total,
            'total_bayar' => $pinjaman->total_bayar,
            'tenor' => $pinjaman->tenor,
            'bunga_persen' => $pinjaman->bunga_persen,
            'margin_persen' => $pinjaman->margin_persen,
            'tanggal_jatuh_tempo' => $pinjaman->tanggal_jatuh_tempo,
        ];

        return DB::transaction(function () use ($pinjaman, $jenis, $dataBaru, $alasan, $snapshot) {
            match ($jenis) {
                'perpanjangan' => self::restrukturisasiPerpanjangan($pinjaman, $dataBaru),
                'reschedule' => self::restrukturisasiReschedule($pinjaman, $dataBaru),
                'reconditioning' => self::restrukturisasiReconditioning($pinjaman, $dataBaru),
                default => throw new InvalidArgumentException("Jenis restrukturisasi '{$jenis}' tidak dikenal."),
            };

            PinjamanRestrukturisasi::create([
                'tenant_id' => $pinjaman->tenant_id,
                'pinjaman_id' => $pinjaman->id,
                'tanggal' => now()->toDateString(),
                'jenis' => $jenis,
                'sebelum' => $snapshot,
                'sesudah' => [
                    'saldo_pokok' => $pinjaman->saldo_pokok,
                    'saldo_margin' => $pinjaman->saldo_margin,
                    'tenor' => $pinjaman->tenor,
                    'tanggal_jatuh_tempo' => $pinjaman->tanggal_jatuh_tempo,
                ],
                'alasan' => $alasan,
                'user_id' => auth()->id(),
            ]);

            if ($pinjaman->status === 'macet') {
                $pinjaman->update(['status' => 'aktif', 'kolektabilitas' => 'lancar']);
            }

            return $pinjaman->refresh();
        });
    }

    private static function restrukturisasiPerpanjangan(Pinjaman $pinjaman, array $data): void
    {
        $tambahanTenor = (int) ($data['tambahan_tenor'] ?? 0);
        if ($tambahanTenor <= 0) {
            throw new InvalidArgumentException('Tambahan tenor harus > 0.');
        }

        $pinjaman->update([
            'tenor' => $pinjaman->tenor + $tambahanTenor,
            'tanggal_jatuh_tempo' => Carbon::parse($pinjaman->tanggal_jatuh_tempo)->addMonths($tambahanTenor),
        ]);

        // Regenerate jadwal untuk sisa
        $produk = $pinjaman->produk;
        $rate = self::ratePinjaman($pinjaman);
        $calc = CalculatorFactory::for($produk->metode_perhitungan);
        $opts = self::lengkapiOpts($produk, $pinjaman->meta['akad_opts'] ?? []);
        $hasil = $calc->generate($pinjaman->saldo_pokok, $rate, $tambahanTenor, $opts);

        $lastAngsuran = $pinjaman->jadwal()->max('angsuran_ke') ?? 0;
        $tanggalMulai = Carbon::parse($pinjaman->tanggal_jatuh_tempo)->subMonths($tambahanTenor);

        // Hapus jadwal yang belum lunas
        $pinjaman->jadwal()->whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo', 'telat'])->delete();

        foreach ($hasil['schedule'] as $row) {
            $lastAngsuran++;
            PinjamanJadwal::create([
                'tenant_id' => $pinjaman->tenant_id,
                'pinjaman_id' => $pinjaman->id,
                'angsuran_ke' => $lastAngsuran,
                'tanggal_jatuh_tempo' => $tanggalMulai->copy()->addMonths($lastAngsuran),
                'pokok' => $row['pokok'],
                'margin' => $row['margin'],
                'total_angsuran' => $row['total'],
                'saldo_pokok' => $row['saldo_pokok'],
                'status' => 'belum_jatuh_tempo',
            ]);
        }
    }

    private static function restrukturisasiReschedule(Pinjaman $pinjaman, array $data): void
    {
        $tanggalMulaiBaru = Carbon::parse($data['tanggal_mulai_baru'] ?? now());

        $jadwalBelumLunas = $pinjaman->jadwal()
            ->whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo', 'telat'])
            ->orderBy('angsuran_ke')
            ->get();

        $bulanOffset = 0;
        foreach ($jadwalBelumLunas as $j) {
            $bulanOffset++;
            $j->update([
                'tanggal_jatuh_tempo' => $tanggalMulaiBaru->copy()->addMonths($bulanOffset),
                'status' => 'belum_jatuh_tempo',
                'denda' => 0,
                'terbayar_denda' => 0,
            ]);
        }
    }

    private static function restrukturisasiReconditioning(Pinjaman $pinjaman, array $data): void
    {
        if (isset($data['bunga_persen'])) {
            $pinjaman->update(['bunga_persen' => (float) $data['bunga_persen']]);
        }
        if (isset($data['margin_persen'])) {
            $pinjaman->update(['margin_persen' => (float) $data['margin_persen']]);
        }
        if (isset($data['hapus_denda']) && $data['hapus_denda']) {
            $pinjaman->jadwal()->update(['denda' => 0, 'terbayar_denda' => 0]);
        }
        if (isset($data['diskon_pokok'])) {
            $pinjaman->saldo_pokok = max(0, $pinjaman->saldo_pokok - (int) $data['diskon_pokok']);
            $pinjaman->save();
        }
    }

    // ─── Pembelian Aset Murabahah ──────────────────────────────────

    /**
     * Koperasi membeli aset dari supplier sebelum akad murabahah.
     * Jurnal: Debit Persediaan, Kredit Kas. Pencairan kemudian mencatat
     * piutang sebesar harga jual dan margin ditangguhkan.
     */
    public static function beliAsetMurabahah(
        Pinjaman $pinjaman,
        int $hargaBeli,
        int $kasId,
        string $namaAset,
        ?string $supplier = null,
        ?Carbon $tanggal = null,
        ?string $bukti = null,
    ): Pinjaman {
        $pinjaman->loadMissing('produk');

        if ($pinjaman->produk?->akad_type !== 'murabahah') {
            throw new InvalidArgumentException('Pembelian aset hanya untuk akad murabahah.');
        }
        if ($pinjaman->tanggal_pencairan) {
            throw new InvalidArgumentException('Aset tidak bisa dibeli setelah pencairan.');
        }
        if ($hargaBeli <= 0) {
            throw new InvalidArgumentException('Harga beli harus > 0.');
        }
        if ($hargaBeli !== (int) $pinjaman->pokok) {
            throw new InvalidArgumentException('Harga beli harus sama dengan pokok pembiayaan (plafon).');
        }
        if (! empty($pinjaman->meta['murabahah_aset'])) {
            throw new InvalidArgumentException('Aset murabahah sudah tercatat.');
        }

        $tanggal ??= now();

        return DB::transaction(function () use ($pinjaman, $hargaBeli, $kasId, $namaAset, $supplier, $tanggal, $bukti) {
            $kas = Kas::findOrFail($kasId);
            $coaPersediaan = Coa::where('kode', '1.1.4')->first() ?? self::coa('1.1.3.99');

            JurnalService::create(
                "Pembelian aset murabahah {$pinjaman->nomor_akad} — {$namaAset}",
                [
                    ['coa_id' => $coaPersediaan->id, 'debit' => $hargaBeli, 'kredit' => 0, 'keterangan' => 'Pembelian aset murabahah'],
                    ['coa_id' => $kas->coa_id, 'debit' => 0, 'kredit' => $hargaBeli, 'keterangan' => 'Pembayaran supplier'],
                ],
                [
                    'referensi_type' => Pinjaman::class,
                    'referensi_id' => $pinjaman->id,
                    'tanggal' => $tanggal->toDateString(),
                ]
            );

            $pinjaman->update([
                'meta' => array_merge($pinjaman->meta ?? [], [
                    'murabahah_aset' => [
                        'nama' => $namaAset,
                        'supplier' => $supplier,
                        'harga_beli' => $hargaBeli,
                        'kas_id' => $kasId,
                        'tanggal' => $tanggal->toDateString(),
                        'bukti' => $bukti,
                    ],
                ]),
            ]);

            activity('pinjaman')->causedBy(auth()->user())->performedOn($pinjaman)
                ->withProperties(['nama_aset' => $namaAset, 'harga_beli' => $hargaBeli])
                ->log('beli_aset_murabahah');

            return $pinjaman->refresh();
        });
    }

    // ─── Serah Terima Salam ────────────────────────────────────────

    /**
     * Salam diselesaikan dengan penyerahan barang: piutang salam
     * direklasifikasi menjadi persediaan. Tidak ada arus kas masuk.
     */
    public static function serahTerimaSalam(
        Pinjaman $pinjaman,
        int $nilaiBarang,
        ?Carbon $tanggal = null,
        ?string $catatan = null,
    ): Pinjaman {
        $pinjaman->loadMissing('produk');

        if ($pinjaman->produk?->akad_type !== 'salam') {
            throw new InvalidArgumentException('Serah terima hanya untuk akad salam.');
        }
        if ($pinjaman->status !== 'aktif') {
            throw new InvalidArgumentException('Pinjaman salam harus aktif.');
        }
        if ($nilaiBarang <= 0) {
            throw new InvalidArgumentException('Nilai barang harus > 0.');
        }

        $tanggal ??= now();
        $saldo = (int) $pinjaman->saldo_pokok;
        if ($saldo <= 0) {
            throw new InvalidArgumentException('Tidak ada saldo salam untuk diselesaikan.');
        }

        $nilai = min($nilaiBarang, $saldo);

        return DB::transaction(function () use ($pinjaman, $nilai, $tanggal, $catatan) {
            $coaPersediaan = Coa::where('kode', '1.1.4')->first() ?? self::coa('1.1.3.99');
            $coaPiutang = Coa::where('kode', '1.1.3.07')->first() ?? self::coa('1.1.3.01');

            JurnalService::create(
                "Serah terima salam {$pinjaman->nomor_akad}",
                [
                    ['coa_id' => $coaPersediaan->id, 'debit' => $nilai, 'kredit' => 0, 'keterangan' => 'Barang salam diterima'],
                    ['coa_id' => $coaPiutang->id, 'debit' => 0, 'kredit' => $nilai, 'keterangan' => 'Piutang salam diselesaikan'],
                ],
                [
                    'referensi_type' => Pinjaman::class,
                    'referensi_id' => $pinjaman->id,
                    'tanggal' => $tanggal->toDateString(),
                ]
            );

            $pinjaman->update([
                'saldo_pokok' => max(0, (int) $pinjaman->saldo_pokok - $nilai),
                'saldo_margin' => 0,
                'status' => ((int) $pinjaman->saldo_pokok - $nilai) <= 0 ? 'lunas' : $pinjaman->status,
                'meta' => array_merge($pinjaman->meta ?? [], [
                    'serah_terima_salam' => [
                        'nilai_barang' => $nilai,
                        'tanggal' => $tanggal->toDateString(),
                        'catatan' => $catatan,
                        'at' => now()->toDateTimeString(),
                    ],
                ]),
            ]);

            activity('pinjaman')->causedBy(auth()->user())->performedOn($pinjaman)
                ->withProperties(['nilai_barang' => $nilai])
                ->log('serah_terima_salam');

            return $pinjaman->refresh();
        });
    }

    // ─── Eksekusi Jaminan (Rahn) ───────────────────────────────────

    public static function eksekusiJaminan(
        Pinjaman $pinjaman,
        PinjamanJaminan $jaminan,
        int $hargaJual,
        int $kasId,
        ?Carbon $tanggal = null,
        ?string $catatan = null,
    ): Pinjaman {
        if ((int) $jaminan->pinjaman_id !== (int) $pinjaman->id) {
            throw new InvalidArgumentException('Jaminan bukan milik pinjaman ini.');
        }
        if (! in_array($jaminan->status, ['aktif', 'ditahan'], true)) {
            throw new InvalidArgumentException('Jaminan sudah tidak aktif.');
        }
        if ($hargaJual <= 0) {
            throw new InvalidArgumentException('Harga jual jaminan harus > 0.');
        }

        $tanggal ??= now();

        return DB::transaction(function () use ($pinjaman, $jaminan, $hargaJual, $kasId, $tanggal, $catatan) {
            $sisaPokok = max(0, (int) $pinjaman->saldo_pokok);
            $sisaMargin = max(0, (int) $pinjaman->saldo_margin);
            $outstanding = $sisaPokok + $sisaMargin;

            $kas = Kas::findOrFail($kasId);
            $coaKas = $kas->coa;
            $coaPiutang = $pinjaman->produk?->coa_pokok_id
                ? Coa::find($pinjaman->produk->coa_pokok_id)
                : self::coa('1.1.3.01');
            $coaTitipan = self::coa('2.1.2.01');

            $untukPiutang = min($hargaJual, $outstanding);
            $kelebihan = max(0, $hargaJual - $outstanding);

            $lines = [
                ['coa_id' => $coaKas->id, 'debit' => $hargaJual, 'kredit' => 0, 'keterangan' => 'Hasil eksekusi jaminan'],
                ['coa_id' => $coaPiutang->id, 'debit' => 0, 'kredit' => $untukPiutang, 'keterangan' => 'Pelunasan dari eksekusi jaminan'],
            ];

            if ($kelebihan > 0) {
                $lines[] = ['coa_id' => $coaTitipan->id, 'debit' => 0, 'kredit' => $kelebihan, 'keterangan' => 'Kelebihan hasil eksekusi untuk anggota'];
            }

            JurnalService::create(
                "Eksekusi jaminan {$jaminan->nama} — {$pinjaman->nomor_akad}",
                $lines,
                [
                    'tipe' => 'penyesuaian',
                    'referensi_type' => PinjamanJaminan::class,
                    'referensi_id' => $jaminan->id,
                    'tanggal' => $tanggal->toDateString(),
                ]
            );

            // Alokasikan hasil: pokok dulu, lalu margin.
            $bayarPokok = min($untukPiutang, $sisaPokok);
            $bayarMargin = min($untukPiutang - $bayarPokok, $sisaMargin);

            $pinjaman->update([
                'saldo_pokok' => max(0, $sisaPokok - $bayarPokok),
                'saldo_margin' => max(0, $sisaMargin - $bayarMargin),
                'status' => ($sisaPokok - $bayarPokok) === 0 && ($sisaMargin - $bayarMargin) === 0 ? 'lunas' : $pinjaman->status,
                'tunggakan_pokok' => max(0, $sisaPokok - $bayarPokok),
                'tunggakan_margin' => max(0, $sisaMargin - $bayarMargin),
                'meta' => array_merge($pinjaman->meta ?? [], [
                    'eksekusi_jaminan' => [
                        'jaminan_id' => $jaminan->id,
                        'harga_jual' => $hargaJual,
                        'kelebihan' => $kelebihan,
                        'at' => now()->toDateTimeString(),
                    ],
                ]),
            ]);

            $jaminan->update([
                'status' => 'dieksekusi',
                'tanggal_lepas' => $tanggal->toDateString(),
                'catatan' => $catatan ?? 'Dieksekusi — hasil Rp '.number_format($hargaJual, 0, ',', '.'),
            ]);

            activity('pinjaman')->causedBy(auth()->user())->performedOn($pinjaman)
                ->withProperties(['jaminan_id' => $jaminan->id, 'harga_jual' => $hargaJual, 'kelebihan' => $kelebihan])
                ->log('eksekusi_jaminan');

            return $pinjaman->refresh();
        });
    }

    // ─── DPS (Dewan Pengawas Syariah) ───────────────────────────────

    public static function reviewDps(Pinjaman $pinjaman, bool $setuju, ?string $catatan, int $userId): Pinjaman
    {
        $user = User::findOrFail($userId);

        if (! $pinjaman->produk?->isSyariah()) {
            throw new InvalidArgumentException('Review DPS hanya untuk pembiayaan syariah.');
        }

        $boleh = $user->hasAnyRole(['dps', 'super-admin']);
        if (! $boleh) {
            throw new InvalidArgumentException('Hanya role DPS (atau super-admin) yang boleh mereview akad syariah.');
        }

        return DB::transaction(function () use ($pinjaman, $setuju, $catatan, $userId) {
            $pinjaman->update([
                'dps_status' => $setuju ? 'approved' : 'rejected',
                'dps_user_id' => $userId,
                'dps_at' => now(),
                'dps_catatan' => $catatan,
            ]);

            if (! $setuju) {
                $pinjaman->update([
                    'status' => 'ditolak',
                    'rejected_by' => $userId,
                    'rejected_at' => now(),
                    'alasan_tolak' => $catatan ?: 'Ditolak DPS',
                ]);

                $pinjaman->approval()->where('keputusan', 'pending')->update([
                    'user_id' => $userId,
                    'keputusan' => 'tolak',
                    'catatan' => $catatan,
                    'decided_at' => now(),
                ]);
            }

            activity('pinjaman')->causedBy($userId)->performedOn($pinjaman)
                ->withProperties(['setuju' => $setuju, 'catatan' => $catatan])
                ->log($setuju ? 'dps_approved' : 'dps_rejected');

            return $pinjaman->refresh();
        });
    }

    // ─── Pelunasan Dipercepat / Ibra (Syariah) ─────────────────────

    /**
     * Pelunasan dipercepat. Diskon margin (ibra) hanya mengurangi margin,
     * tidak boleh mengurangi pokok. Denda keterlambatan dihapus.
     */
    public static function pelunasanDipercepat(
        Pinjaman $pinjaman,
        int $kasId,
        ?Carbon $tanggal = null,
        int $diskonMargin = 0,
        string $metode = 'cash',
        ?string $buktiBayar = null,
    ): PinjamanPembayaran {
        $tanggal ??= now();

        return DB::transaction(function () use ($pinjaman, $kasId, $tanggal, $diskonMargin, $metode, $buktiBayar) {
            $jadwal = $pinjaman->jadwal()
                ->whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo', 'telat'])
                ->orderBy('angsuran_ke')
                ->get();

            $sisaPokok = (int) $jadwal->sum(fn ($j) => max(0, (int) $j->pokok - (int) $j->terbayar_pokok));
            $sisaMargin = (int) $jadwal->sum(fn ($j) => max(0, (int) $j->margin - (int) $j->terbayar_margin));

            if ($sisaPokok <= 0 && $sisaMargin <= 0) {
                throw new InvalidArgumentException('Tidak ada sisa tagihan untuk dilunasi.');
            }

            $diskon = max(0, min($diskonMargin, $sisaMargin));
            $total = $sisaPokok + $sisaMargin - $diskon;

            if ($total <= 0) {
                throw new InvalidArgumentException('Total pelunasan 0 — periksa diskon margin.');
            }

            // Hapus denda + terapkan diskon margin ke jadwal (ibra).
            foreach ($jadwal as $j) {
                $j->denda = 0;
                $j->terbayar_denda = 0;
                $j->save();
            }

            if ($diskon > 0) {
                $marginRows = $jadwal->filter(fn ($j) => ((int) $j->margin - (int) $j->terbayar_margin) > 0)->values();
                $totalMargin = (int) $marginRows->sum(fn ($j) => (int) $j->margin - (int) $j->terbayar_margin);
                $sisaDiskon = $diskon;

                foreach ($marginRows as $idx => $j) {
                    $sisaBaris = (int) $j->margin - (int) $j->terbayar_margin;
                    $bagian = ($idx === $marginRows->count() - 1)
                        ? $sisaDiskon
                        : (int) round($diskon * ($sisaBaris / max(1, $totalMargin)));
                    $bagian = max(0, min($bagian, $sisaBaris));

                    $j->margin = (int) $j->margin - $bagian;
                    $j->total_angsuran = max(0, (int) $j->total_angsuran - $bagian);
                    $j->save();

                    $sisaDiskon -= $bagian;
                }
            }

            $pembayaran = self::bayar($pinjaman, $total, $kasId, $tanggal, $metode, $buktiBayar);
            $pembayaran->update(['jenis' => 'pelunasan']);

            return self::verifikasiPembayaran($pembayaran, true, 'Pelunasan dipercepat (ibra Rp '.number_format($diskon, 0, ',', '.').')');
        });
    }

    // ─── Hapus Buku / Hapus Tagih ──────────────────────────────────

    public static function hapusBuku(Pinjaman $pinjaman, string $alasan, ?int $userId = null): Pinjaman
    {
        if (! in_array($pinjaman->status, ['aktif', 'macet'], true)) {
            throw new InvalidArgumentException('Hapus buku hanya untuk pinjaman aktif/macet.');
        }

        $saldo = (int) $pinjaman->saldo_pokok;
        if ($saldo <= 0) {
            throw new InvalidArgumentException('Pinjaman tidak memiliki saldo pokok.');
        }

        return DB::transaction(function () use ($pinjaman, $saldo, $alasan, $userId) {
            $produk = $pinjaman->produk;
            $coaPiutang = $produk?->coa_pokok_id
                ? Coa::find($produk->coa_pokok_id)
                : self::coa('1.1.3.01');
            $coaPpap = Coa::where('kode', '1.1.6')->first() ?? self::coa('5.1.5');

            JurnalService::create(
                "Hapus buku {$pinjaman->nomor_akad}",
                [
                    ['coa_id' => $coaPpap->id, 'debit' => $saldo, 'kredit' => 0, 'keterangan' => 'Hapus buku dari PPAP'],
                    ['coa_id' => $coaPiutang->id, 'debit' => 0, 'kredit' => $saldo, 'keterangan' => 'Piutang dihapusbukukan'],
                ],
                [
                    'tipe' => 'penyesuaian',
                    'referensi_type' => Pinjaman::class,
                    'referensi_id' => $pinjaman->id,
                ]
            );

            $pinjaman->update([
                'status' => 'hapus_buku',
                'saldo_pokok' => 0,
                'saldo_margin' => 0,
                'tunggakan_pokok' => 0,
                'tunggakan_margin' => 0,
                'tunggakan_denda' => 0,
                'meta' => array_merge($pinjaman->meta ?? [], [
                    'hapus_buku' => [
                        'alasan' => $alasan,
                        'nominal' => $saldo,
                        'oleh' => $userId ?? auth()->id(),
                        'at' => now()->toDateTimeString(),
                    ],
                ]),
            ]);

            activity('pinjaman')->causedBy(auth()->user())->performedOn($pinjaman)
                ->withProperties(['alasan' => $alasan, 'nominal' => $saldo])
                ->log('hapus_buku');

            return $pinjaman->refresh();
        });
    }

    public static function hapusTagih(Pinjaman $pinjaman, string $alasan, ?int $userId = null): Pinjaman
    {
        if (! in_array($pinjaman->status, ['aktif', 'macet', 'hapus_buku'], true)) {
            throw new InvalidArgumentException('Hapus tagih hanya untuk pinjaman aktif/macet/hapus buku.');
        }

        $pinjaman->update([
            'status' => 'hapus_tagih',
            'tunggakan_pokok' => 0,
            'tunggakan_margin' => 0,
            'tunggakan_denda' => 0,
            'meta' => array_merge($pinjaman->meta ?? [], [
                'hapus_tagih' => [
                    'alasan' => $alasan,
                    'oleh' => $userId ?? auth()->id(),
                    'at' => now()->toDateTimeString(),
                ],
            ]),
        ]);

        activity('pinjaman')->causedBy(auth()->user())->performedOn($pinjaman)
            ->withProperties(['alasan' => $alasan])
            ->log('hapus_tagih');

        return $pinjaman->refresh();
    }

    // ─── Helpers ────────────────────────────────────────────────────

    /** Rate kontrak (snapshot pinjaman) — fallback ke rate produk untuk data lama. */
    private static function ratePinjaman(Pinjaman $pinjaman): float
    {
        $produk = $pinjaman->produk;

        if ($produk?->isSyariah()) {
            return (float) ($pinjaman->margin_persen ?: $produk->margin_persen);
        }

        $rate = (float) $pinjaman->bunga_persen;

        return $rate > 0 ? $rate : (float) ($produk?->bunga_persen ?? 0);
    }

    /** Validasi mode operasi tenant + konsistensi akad ↔ metode perhitungan. */
    private static function validasiAkad(ProdukPinjaman $produk): void
    {
        $mode = CooperativeContext::operationMode();

        if ($mode === 'syariah' && ! $produk->isSyariah()) {
            throw new InvalidArgumentException('Koperasi mode syariah tidak boleh mencairkan produk konvensional.');
        }
        if ($mode === 'konvensional' && $produk->isSyariah()) {
            throw new InvalidArgumentException('Koperasi mode konvensional tidak boleh mencairkan produk syariah.');
        }

        $metode = (string) $produk->metode_perhitungan;

        if ($produk->isSyariah() && in_array($metode, CalculatorFactory::KONVENSIONAL, true)) {
            throw new InvalidArgumentException('Produk syariah tidak boleh memakai metode bunga konvensional.');
        }
        if (! $produk->isSyariah() && in_array($metode, CalculatorFactory::SYARIAH, true)) {
            throw new InvalidArgumentException('Produk konvensional tidak boleh memakai metode akad syariah.');
        }

        if ($produk->isSyariah()) {
            $boleh = self::AKAD_METODE[$produk->akad_type] ?? null;
            if ($boleh && ! in_array($metode, $boleh, true)) {
                throw new InvalidArgumentException(
                    "Akad {$produk->akad_type} harus memakai metode ".implode('/', $boleh)." (bukan {$metode})."
                );
            }
        }
    }

    /** Lengkapi parameter akad dari produk (nisbah, mb, cicil pokok). */
    private static function lengkapiOpts(ProdukPinjaman $produk, array $opts): array
    {
        if ($produk->isSyariah()) {
            $opts['nisbah_koperasi'] = $opts['nisbah_koperasi'] ?? (float) $produk->nisbah_koperasi;
            $opts['nisbah_anggota'] = $opts['nisbah_anggota'] ?? (float) $produk->nisbah_anggota;
        }

        if (in_array($produk->akad_type, self::AKAD_BAGI_HASIL, true)) {
            $opts['cicil_pokok'] = (bool) ($opts['cicil_pokok'] ?? true);
        }

        if ($produk->akad_type === 'ijarah_mb') {
            $opts['mb'] = true;
        }

        if ($produk->akad_type === 'istishna') {
            $opts['uang_muka_persen'] = $opts['uang_muka_persen'] ?? 20;

            if (! empty($opts['termin_persen']) && ! empty($opts['termin_bulan'])) {
                $persen = array_values(array_filter(array_map('floatval', (array) $opts['termin_persen'])));
                $bulan = array_values(array_filter(array_map('intval', (array) $opts['termin_bulan'])));
                $termin = [];
                foreach ($persen as $i => $p) {
                    $termin[] = ['persen' => $p, 'bulan' => $bulan[$i] ?? ($i + 1)];
                }
                $opts['termin'] = $termin;
            }
        }

        return $opts;
    }

    /** Parameter wajib yang harus diisi petugas saat pengajuan. */
    private static function validasiParameterAkad(ProdukPinjaman $produk, array $opts): void
    {
        if (in_array($produk->akad_type, self::AKAD_BAGI_HASIL, true)
            && (int) ($opts['ekspektasi_pendapatan_bulanan'] ?? 0) <= 0) {
            throw new InvalidArgumentException('Akad bagi hasil wajib mengisi ekspektasi pendapatan usaha per bulan.');
        }

        if (in_array($produk->akad_type, self::AKAD_UJRAH, true)
            && (int) ($opts['ujrah_per_bulan'] ?? 0) <= 0) {
            throw new InvalidArgumentException('Akad ijarah/rahn wajib mengisi ujrah per bulan.');
        }
    }

    private static function coa(string $kode): Coa
    {
        $coa = Coa::where('kode', $kode)->first();
        if (! $coa) {
            throw new InvalidArgumentException("COA dengan kode {$kode} tidak ditemukan. Jalankan ChartOfAccountsSeeder.");
        }

        return $coa;
    }

    private static function coaKasFromKas(int $kasId): Coa
    {
        $kas = Kas::findOrFail($kasId);

        return $kas->coa;
    }
}
