<?php

namespace App\Reports\Financial;

use App\Domain\Akuntansi\LaporanKeuanganService;
use App\Models\Anggaran;
use App\Models\Anggota;
use App\Models\Cabang;
use App\Models\Coa;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Models\Kas;
use App\Models\Pinjaman;
use App\Models\PinjamanJadwal;
use App\Models\Simpanan;
use App\Models\TokoBarang;
use App\Reports\ReportDefinition;
use App\Reports\ReportFilter;
use App\Reports\ReportResult;
use Carbon\Carbon;

/** Shared helpers untuk report finansial. */
trait FinancialHelpers
{
    protected function viewerUrl(string $report, array $params = []): string
    {
        return route('filament.admin.pages.report-viewer', ['report' => $report] + $params);
    }
}

class BalanceSheetReport extends ReportDefinition
{
    use FinancialHelpers;

    public function key(): string
    {
        return 'neraca';
    }

    public function name(): string
    {
        return 'Neraca (Posisi Keuangan)';
    }

    public function description(): string
    {
        return 'Aset, kewajiban, dan ekuitas per tanggal — SAK EP.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::asOf(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $d = LaporanKeuanganService::neraca($params['sampai'], $this->cabangId($params));
        $rows = [];
        foreach (['aset' => 'ASET', 'kewajiban' => 'KEWAJIBAN', 'ekuitas' => 'EKUITAS'] as $k => $label) {
            foreach ($d[$k] as $r) {
                $rows[] = ['kelompok' => $label, 'kode' => $r['kode'], 'akun' => $r['nama'], 'saldo' => $r['saldo']];
            }
        }
        $tA = collect($d['aset'])->sum('saldo');
        $tK = collect($d['kewajiban'])->sum('saldo');
        $tE = collect($d['ekuitas'])->sum('saldo');

        return new ReportResult(
            [['key' => 'kelompok', 'label' => 'Kelompok'], ['key' => 'kode', 'label' => 'Kode'], ['key' => 'akun', 'label' => 'Akun'], $this->moneyCol('saldo', 'Saldo (Rp)')],
            $rows,
            ['saldo' => $tA],
            [
                ['label' => 'Total Aset', 'value' => $tA, 'format' => 'money'],
                ['label' => 'Total Kewajiban', 'value' => $tK, 'format' => 'money'],
                ['label' => 'Total Ekuitas', 'value' => $tE, 'format' => 'money'],
                ['label' => 'Balance Check', 'value' => $tA - ($tK + $tE) === 0 ? 'Balance' : 'SELISIH', 'format' => 'badge'],
            ],
            [],
            ['total_aset' => $tA, 'total_kewajiban' => $tK, 'total_ekuitas' => $tE]
        );
    }
}

class ProfitLossReport extends ReportDefinition
{
    public function key(): string
    {
        return 'laba-rugi';
    }

    public function name(): string
    {
        return 'Laba Rugi (SHU)';
    }

    public function description(): string
    {
        return 'Pendapatan, beban, dan SHU periode berjalan.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::dateRange(), ReportFilter::cabang());
    }

    public function supportsChart(): bool
    {
        return true;
    }

    public function run(array $params): ReportResult
    {
        $d = LaporanKeuanganService::labaRugi($params['dari'], $params['sampai'], $this->cabangId($params));
        $rows = [];
        foreach ($d['pendapatan'] as $r) {
            $rows[] = ['kelompok' => 'PENDAPATAN', 'kode' => $r['kode'], 'akun' => $r['nama'], 'jumlah' => $r['saldo']];
        }
        foreach ($d['beban'] as $r) {
            $rows[] = ['kelompok' => 'BEBAN', 'kode' => $r['kode'], 'akun' => $r['nama'], 'jumlah' => -$r['saldo']];
        }

        return new ReportResult(
            [['key' => 'kelompok', 'label' => 'Kelompok'], ['key' => 'kode', 'label' => 'Kode'], ['key' => 'akun', 'label' => 'Akun'], $this->moneyCol('jumlah', 'Jumlah (Rp)')],
            $rows,
            ['jumlah' => $d['shu']],
            [
                ['label' => 'Total Pendapatan', 'value' => $d['total_pendapatan'], 'format' => 'money'],
                ['label' => 'Total Beban', 'value' => $d['total_beban'], 'format' => 'money'],
                ['label' => 'SHU', 'value' => $d['shu'], 'format' => 'money'],
            ],
            [[
                'type' => 'bar', 'title' => 'Pendapatan vs Beban',
                'labels' => ['Pendapatan', 'Beban', 'SHU'],
                'datasets' => [['label' => 'Rp', 'data' => [$d['total_pendapatan'], $d['total_beban'], $d['shu']], 'color' => '#059669']],
            ]]
        );
    }
}

class CashFlowReport extends ReportDefinition
{
    public function key(): string
    {
        return 'arus-kas';
    }

    public function name(): string
    {
        return 'Arus Kas';
    }

    public function description(): string
    {
        return 'Penerimaan dan pengeluaran kas/bank periode.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::dateRange(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $d = LaporanKeuanganService::arusKas($params['dari'], $params['sampai'], $this->cabangId($params));

        return new ReportResult(
            [['key' => 'uraian', 'label' => 'Uraian'], $this->moneyCol('jumlah', 'Jumlah (Rp)')],
            [
                ['uraian' => 'Penerimaan kas', 'jumlah' => $d['masuk']],
                ['uraian' => 'Pengeluaran kas', 'jumlah' => -$d['keluar']],
            ],
            ['jumlah' => $d['net']],
            [
                ['label' => 'Kas Masuk', 'value' => $d['masuk'], 'format' => 'money'],
                ['label' => 'Kas Keluar', 'value' => $d['keluar'], 'format' => 'money'],
                ['label' => 'Kas Bersih', 'value' => $d['net'], 'format' => 'money'],
            ]
        );
    }
}

class EquityChangesReport extends ReportDefinition
{
    public function key(): string
    {
        return 'perubahan-ekuitas';
    }

    public function name(): string
    {
        return 'Perubahan Ekuitas';
    }

    public function description(): string
    {
        return 'Saldo awal, mutasi, saldo akhir ekuitas — SAK EP.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::dateRange(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $d = LaporanKeuanganService::perubahanEkuitas($params['dari'], $params['sampai'], $this->cabangId($params));
        $rows = array_map(fn ($r) => [
            'kode' => $r['kode'], 'akun' => $r['nama'],
            'saldo_awal' => $r['saldo_awal'], 'mutasi' => $r['mutasi'], 'saldo_akhir' => $r['saldo_akhir'],
        ], $d['rincian']);

        return new ReportResult(
            [['key' => 'kode', 'label' => 'Kode'], ['key' => 'akun', 'label' => 'Akun'],
                $this->moneyCol('saldo_awal', 'Saldo Awal'), $this->moneyCol('mutasi', 'Mutasi'), $this->moneyCol('saldo_akhir', 'Saldo Akhir')],
            $rows,
            ['saldo_awal' => $d['total_awal'], 'mutasi' => $d['total_mutasi'], 'saldo_akhir' => $d['total_akhir']],
            [['label' => 'Ekuitas Akhir', 'value' => $d['total_akhir'], 'format' => 'money']]
        );
    }
}

class TrialBalanceReport extends ReportDefinition
{
    public function key(): string
    {
        return 'trial-balance';
    }

    public function name(): string
    {
        return 'Neraca Saldo';
    }

    public function description(): string
    {
        return 'Debit vs kredit semua akun postable — harus balance.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::asOf(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $d = LaporanKeuanganService::trialBalance($params['sampai'], $this->cabangId($params));
        $rows = array_map(fn ($r) => ['kode' => $r['kode'], 'akun' => $r['nama'], 'debit' => $r['debit'], 'kredit' => $r['kredit']], $d['rows']);

        return new ReportResult(
            [['key' => 'kode', 'label' => 'Kode'], ['key' => 'akun', 'label' => 'Akun'],
                $this->moneyCol('debit', 'Debit'), $this->moneyCol('kredit', 'Kredit')],
            $rows,
            ['debit' => $d['total_debit'], 'kredit' => $d['total_kredit']],
            [['label' => $d['total_debit'] === $d['total_kredit'] ? 'Balance' : 'SELISIH', 'value' => $d['total_debit'] - $d['total_kredit'], 'format' => 'money']]
        );
    }
}

class GeneralLedgerReport extends ReportDefinition
{
    use FinancialHelpers;

    public function key(): string
    {
        return 'buku-besar';
    }

    public function name(): string
    {
        return 'Buku Besar';
    }

    public function description(): string
    {
        return 'Mutasi kronologis + saldo berjalan per akun.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::dateRange(), ReportFilter::cabang(), ReportFilter::account());
    }

    public function run(array $params): ReportResult
    {
        if (empty($params['coa_id'])) {
            return new ReportResult([], [], [], [['label' => 'Pilih akun terlebih dahulu', 'value' => '-', 'format' => 'text']]);
        }
        $d = LaporanKeuanganService::bukuBesar((int) $params['coa_id'], $params['dari'], $params['sampai'], $this->cabangId($params));
        $rows = array_map(fn ($l) => [
            'tanggal' => $l['tanggal'], 'nomor' => $l['nomor'], 'keterangan' => $l['keterangan'],
            'debit' => $l['debit'], 'kredit' => $l['kredit'], 'saldo' => $l['saldo'],
        ], $d['lines']);

        return new ReportResult(
            [['key' => 'tanggal', 'label' => 'Tanggal', 'format' => 'date'], ['key' => 'nomor', 'label' => 'No. Jurnal'], ['key' => 'keterangan', 'label' => 'Keterangan'],
                $this->moneyCol('debit', 'Debit'), $this->moneyCol('kredit', 'Kredit'), $this->moneyCol('saldo', 'Saldo')],
            $rows,
            ['saldo' => $d['saldo_akhir']],
            [
                ['label' => 'Akun', 'value' => $d['coa']['kode'].' — '.$d['coa']['nama'], 'format' => 'text'],
                ['label' => 'Saldo Awal', 'value' => $d['saldo_awal'], 'format' => 'money'],
                ['label' => 'Saldo Akhir', 'value' => $d['saldo_akhir'], 'format' => 'money'],
            ]
        );
    }
}

class JournalReport extends ReportDefinition
{
    use FinancialHelpers;

    public function key(): string
    {
        return 'jurnal-umum';
    }

    public function name(): string
    {
        return 'Jurnal Umum';
    }

    public function description(): string
    {
        return 'Daftar jurnal posted + drill-down ke dokumen admin.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::dateRange(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $rows = Jurnal::with('details')
            ->where('is_posted', true)
            ->whereDate('tanggal', '>=', $params['dari'])->whereDate('tanggal', '<=', $params['sampai'])
            ->when($this->cabangId($params), fn ($q, $c) => $q->where('cabang_id', $c))
            ->orderBy('tanggal')->orderBy('id')
            ->limit(2000)->get()
            ->map(fn ($j) => [
                'tanggal' => $j->tanggal->toDateString(), 'nomor' => $j->nomor,
                'keterangan' => $j->keterangan, 'debit' => (int) $j->total_debit, 'kredit' => (int) $j->total_kredit,
                '__link' => url('/admin/jurnals/'.$j->id.'/edit'),
            ])->all();

        return new ReportResult(
            [['key' => 'tanggal', 'label' => 'Tanggal', 'format' => 'date'], ['key' => 'nomor', 'label' => 'Nomor'], ['key' => 'keterangan', 'label' => 'Keterangan'],
                $this->moneyCol('debit', 'Debit'), $this->moneyCol('kredit', 'Kredit')],
            $rows,
            ['debit' => collect($rows)->sum('debit'), 'kredit' => collect($rows)->sum('kredit')],
            [['label' => 'Jurnal', 'value' => count($rows).' baris (maks 2000 — persempit periode bila lebih)', 'format' => 'text']]
        );
    }
}

class CashPositionReport extends ReportDefinition
{
    public function key(): string
    {
        return 'posisi-kas';
    }

    public function name(): string
    {
        return 'Posisi Kas & Bank';
    }

    public function description(): string
    {
        return 'Saldo per kas/bank + total likuiditas.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::asOf(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $rows = Kas::with('coa')->where('aktif', true)
            ->when($this->cabangId($params), fn ($q, $c) => $q->where('cabang_id', $c))
            ->get()->map(function ($k) use ($params) {
                $saldo = $k->coa ? LaporanKeuanganService::saldoAkun($k->coa, null, $params['sampai'], $this->cabangId($params)) : (int) $k->saldo;

                return ['kas' => $k->nama, 'tipe' => $k->tipe, 'saldo' => $saldo];
            })->all();

        return new ReportResult(
            [['key' => 'kas', 'label' => 'Kas / Bank'], ['key' => 'tipe', 'label' => 'Tipe', 'format' => 'badge'], $this->moneyCol('saldo', 'Saldo (Rp)')],
            $rows,
            ['saldo' => collect($rows)->sum('saldo')],
            [['label' => 'Total Likuid', 'value' => collect($rows)->sum('saldo'), 'format' => 'money']]
        );
    }
}

class IncomeExpenseReport extends ReportDefinition
{
    public function key(): string
    {
        return 'rekap-pendapatan-beban';
    }

    public function name(): string
    {
        return 'Rekap Pendapatan & Beban';
    }

    public function description(): string
    {
        return 'Rincian pendapatan dan beban per akun.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::dateRange(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $d = LaporanKeuanganService::labaRugi($params['dari'], $params['sampai'], $this->cabangId($params));
        $rows = [];
        foreach ($d['pendapatan'] as $r) {
            $rows[] = ['kelompok' => 'PENDAPATAN', 'kode' => $r['kode'], 'akun' => $r['nama'], 'jumlah' => $r['saldo']];
        }
        foreach ($d['beban'] as $r) {
            $rows[] = ['kelompok' => 'BEBAN', 'kode' => $r['kode'], 'akun' => $r['nama'], 'jumlah' => $r['saldo']];
        }

        return new ReportResult(
            [['key' => 'kelompok', 'label' => 'Kelompok'], ['key' => 'kode', 'label' => 'Kode'], ['key' => 'akun', 'label' => 'Akun'], $this->moneyCol('jumlah', 'Jumlah (Rp)')],
            $rows, [], []
        );
    }
}

class ReceivablePayableReport extends ReportDefinition
{
    public function key(): string
    {
        return 'piutang-hutang';
    }

    public function name(): string
    {
        return 'Piutang & Hutang';
    }

    public function description(): string
    {
        return 'Posisi akun piutang dan hutang dari COA.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return array_merge(ReportFilter::asOf(), ReportFilter::cabang());
    }

    public function run(array $params): ReportResult
    {
        $match = fn ($q) => $q->where('is_postable', true)->where('is_aktif', true)
            ->where(function ($w) {
                $w->where('nama', 'like', '%piutang%')->orWhere('nama', 'like', '%hutang%')
                    ->orWhere('nama', 'like', '%utang%')->orWhere('nama', 'like', '%tagihan%');
            });
        $rows = $match(Coa::query())->orderBy('kode')->get()->map(function ($c) use ($params) {
            return [
                'kode' => $c->kode, 'akun' => $c->nama,
                'posisi' => $c->tipe === 'aset' ? 'PIUTANG' : 'HUTANG',
                'saldo' => LaporanKeuanganService::saldoAkun($c, null, $params['sampai'], $this->cabangId($params)),
            ];
        })->filter(fn ($r) => $r['saldo'] != 0)->values()->all();

        return new ReportResult(
            [['key' => 'kode', 'label' => 'Kode'], ['key' => 'akun', 'label' => 'Akun'],
                ['key' => 'posisi', 'label' => 'Posisi', 'format' => 'badge'], $this->moneyCol('saldo', 'Saldo (Rp)')],
            $rows, ['saldo' => collect($rows)->sum('saldo')], []
        );
    }
}

class CashForecastReport extends ReportDefinition
{
    public function key(): string
    {
        return 'kas-forecast';
    }

    public function name(): string
    {
        return 'Forecast Kas 30 Hari';
    }

    public function description(): string
    {
        return 'Masuk (angsuran jatuh tempo) vs keluar (estimasi operasional) 4 minggu ke depan.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function supportsChart(): bool
    {
        return true;
    }

    public function run(array $params): ReportResult
    {
        $labels = $masuk = $keluar = [];
        $rataBeban = (int) JurnalDetail::whereHas('jurnal', fn ($q) => $q->where('is_posted', true)
            ->whereDate('tanggal', '>=', now()->subDays(30)->toDateString()))
            ->whereHas('coa', fn ($q) => $q->where('tipe', 'beban'))->sum('kredit');
        $mingguan = (int) round($rataBeban / 4);
        for ($w = 0; $w < 4; $w++) {
            $a = now()->addDays($w * 7)->toDateString();
            $b = now()->addDays($w * 7 + 6)->toDateString();
            $labels[] = 'Minggu '.($w + 1);
            $masuk[] = (int) PinjamanJadwal::whereIn('status', ['belum_jatuh_tempo', 'jatuh_tempo'])
                ->whereDate('tanggal_jatuh_tempo', '>=', $a)->whereDate('tanggal_jatuh_tempo', '<=', $b)->sum('total_angsuran');
            $keluar[] = $mingguan;
        }
        $rows = [];
        foreach ($labels as $i => $l) {
            $rows[] = ['minggu' => $l, 'masuk' => $masuk[$i], 'keluar' => $keluar[$i], 'neto' => $masuk[$i] - $keluar[$i]];
        }

        return new ReportResult(
            [['key' => 'minggu', 'label' => 'Minggu'], $this->moneyCol('masuk', 'Masuk'), $this->moneyCol('keluar', 'Keluar (est)'), $this->moneyCol('neto', 'Neto')],
            $rows,
            ['masuk' => array_sum($masuk), 'keluar' => array_sum($keluar), 'neto' => array_sum($masuk) - array_sum($keluar)],
            [['label' => 'Neto 30 Hari', 'value' => array_sum($masuk) - array_sum($keluar), 'format' => 'money']],
            [[
                'type' => 'bar', 'title' => 'Forecast Masuk vs Keluar',
                'labels' => $labels,
                'datasets' => [
                    ['label' => 'Masuk', 'data' => $masuk, 'color' => '#059669'],
                    ['label' => 'Keluar (est)', 'data' => $keluar, 'color' => '#e11d48'],
                ],
            ]]
        );
    }
}

class BudgetActualReport extends ReportDefinition
{
    public function key(): string
    {
        return 'anggaran-realisasi';
    }

    public function name(): string
    {
        return 'Anggaran vs Realisasi';
    }

    public function description(): string
    {
        return 'Per akun per bulan berjalan + varians.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return [[
            'name' => 'tahun', 'type' => 'select', 'label' => 'Tahun', 'required' => true,
            'options' => array_combine($y = range(now()->year, now()->year - 5), $y),
        ]];
    }

    public function run(array $params): ReportResult
    {
        $tahun = (int) ($params['tahun'] ?? now()->year);
        $bulan = ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agu', 'sep', 'okt', 'nov', 'des'];
        // 12 agregat bulanan (1 query per bulan), bukan per-baris-per-bulan.
        $maps = [];
        foreach ($bulan as $i => $b) {
            $d = Carbon::create($tahun, $i + 1, 1);
            $maps[$b] = LaporanKeuanganService::ledgerMap($d->startOfMonth()->toDateString(), $d->endOfMonth()->toDateString(), null, true);
        }
        $rows = Anggaran::with('coa')->where('tahun', $tahun)->whereIn('status', ['approved', 'closed'])->get()->map(function ($a) use ($bulan, $maps, $tahun) {
            $rencana = collect($bulan)->sum(fn ($b) => (int) $a->$b);
            $isLR = in_array($a->coa->tipe, ['pendapatan', 'beban']);
            $realisasi = 0;
            if ($isLR) {
                foreach ($bulan as $b) {
                    $d = $maps[$b][$a->coa_id] ?? ['debit' => 0, 'kredit' => 0];
                    $realisasi += $a->coa->saldo_normal === 'debit' ? $d['debit'] - $d['kredit'] : $d['kredit'] - $d['debit'];
                }
            } else {
                $realisasi = LaporanKeuanganService::saldoAkun($a->coa, null, "{$tahun}-12-31");
            }

            return ['akun' => $a->coa->kode.' — '.$a->coa->nama, 'rencana' => $rencana, 'realisasi' => $realisasi, 'varians' => $rencana - $realisasi];
        })->all();

        return new ReportResult(
            [['key' => 'akun', 'label' => 'Akun'], $this->moneyCol('rencana', 'Rencana'), $this->moneyCol('realisasi', 'Realisasi'), $this->moneyCol('varians', 'Varians')],
            $rows,
            ['rencana' => collect($rows)->sum('rencana'), 'realisasi' => collect($rows)->sum('realisasi'), 'varians' => collect($rows)->sum('varians')],
            []
        );
    }
}

class InventoryValuationReport extends ReportDefinition
{
    public function key(): string
    {
        return 'toko-valuasi';
    }

    public function name(): string
    {
        return 'Valuasi Persediaan Toko';
    }

    public function description(): string
    {
        return 'Stok × harga beli (average) per barang.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function run(array $params): ReportResult
    {
        $rows = TokoBarang::where('is_jasa', false)->orderBy('nama')->limit(2000)->get()
            ->map(fn ($b) => [
                'sku' => $b->sku, 'nama' => $b->nama,
                'stok' => (float) $b->stok, 'harga_beli' => (int) $b->harga_beli,
                'nilai' => (int) round(((float) $b->stok) * (int) $b->harga_beli),
                'status' => $b->stok <= $b->stok_minimum ? 'Menipis' : 'Aman',
            ])->all();

        return new ReportResult(
            [['key' => 'sku', 'label' => 'SKU'], ['key' => 'nama', 'label' => 'Barang'],
                ['key' => 'stok', 'label' => 'Stok', 'align' => 'right'], $this->moneyCol('harga_beli', 'HPP/Beli'),
                $this->moneyCol('nilai', 'Nilai'), ['key' => 'status', 'label' => 'Status', 'format' => 'badge']],
            $rows, ['nilai' => collect($rows)->sum('nilai')], []
        );
    }
}

class BranchConsolidationReport extends ReportDefinition
{
    public function key(): string
    {
        return 'konsolidasi-cabang';
    }

    public function name(): string
    {
        return 'Konsolidasi Cabang';
    }

    public function description(): string
    {
        return 'Anggota, simpanan, outstanding, pendapatan, beban, dan SHU per cabang.';
    }

    public function category(): string
    {
        return 'financial';
    }

    public function filters(): array
    {
        return ReportFilter::dateRange();
    }

    public function supportsChart(): bool
    {
        return true;
    }

    public function run(array $params): ReportResult
    {
        $dari = $params['dari'];
        $sampai = $params['sampai'];

        $cabangs = Cabang::orderBy('nama')->get()
            ->map(fn (Cabang $c) => ['id' => $c->id, 'nama' => $c->nama])
            ->all();
        $cabangs[] = ['id' => null, 'nama' => 'Pusat / Tanpa Cabang'];

        $rows = [];
        foreach ($cabangs as $c) {
            $id = $c['id'];
            $filter = function ($q) use ($id) {
                return $id === null ? $q->whereNull('cabang_id') : $q->where('cabang_id', $id);
            };

            $simpanan = (int) $filter(Simpanan::query()->where('status', 'aktif'))->sum('saldo');
            $outstanding = (int) $filter(Pinjaman::query()->whereIn('status', ['aktif', 'macet']))->sum('saldo_pokok');
            $anggota = (int) $filter(Anggota::query())->count();
            $pendapatan = $this->saldoTipe($id, 'pendapatan', $dari, $sampai);
            $beban = $this->saldoTipe($id, 'beban', $dari, $sampai);

            if ($id !== null && $anggota === 0 && $simpanan === 0 && $outstanding === 0 && $pendapatan === 0 && $beban === 0) {
                continue;
            }

            $rows[] = [
                'cabang' => $c['nama'],
                'anggota' => $anggota,
                'simpanan' => $simpanan,
                'outstanding' => $outstanding,
                'pendapatan' => $pendapatan,
                'beban' => $beban,
                'shu' => $pendapatan - $beban,
            ];
        }

        $totals = [
            'anggota' => collect($rows)->sum('anggota'),
            'simpanan' => collect($rows)->sum('simpanan'),
            'outstanding' => collect($rows)->sum('outstanding'),
            'pendapatan' => collect($rows)->sum('pendapatan'),
            'beban' => collect($rows)->sum('beban'),
            'shu' => collect($rows)->sum('shu'),
        ];

        return new ReportResult(
            [
                ['key' => 'cabang', 'label' => 'Cabang'],
                ['key' => 'anggota', 'label' => 'Anggota', 'align' => 'right'],
                $this->moneyCol('simpanan', 'Simpanan'),
                $this->moneyCol('outstanding', 'Outstanding'),
                $this->moneyCol('pendapatan', 'Pendapatan'),
                $this->moneyCol('beban', 'Beban'),
                $this->moneyCol('shu', 'SHU'),
            ],
            $rows,
            $totals,
            [['label' => 'Total SHU', 'value' => $totals['shu'], 'format' => 'money']],
            [[
                'type' => 'bar', 'title' => 'Outstanding per Cabang',
                'labels' => collect($rows)->pluck('cabang')->all(),
                'datasets' => [['label' => 'Rp', 'data' => collect($rows)->pluck('outstanding')->all(), 'color' => '#0d9488']],
            ]]
        );
    }

    private function saldoTipe(?int $cabangId, string $tipe, string $dari, string $sampai): int
    {
        $coaIds = Coa::where('tipe', $tipe)->pluck('id');

        $base = JurnalDetail::query()
            ->whereIn('coa_id', $coaIds)
            ->whereHas('jurnal', function ($q) use ($cabangId, $dari, $sampai) {
                $q->where('is_posted', true)
                    ->whereDate('tanggal', '>=', $dari)
                    ->whereDate('tanggal', '<=', $sampai);
                $cabangId === null ? $q->whereNull('cabang_id') : $q->where('cabang_id', $cabangId);
            });

        $debit = (int) (clone $base)->sum('debit');
        $kredit = (int) (clone $base)->sum('kredit');

        return $tipe === 'pendapatan' ? $kredit - $debit : $debit - $kredit;
    }
}
