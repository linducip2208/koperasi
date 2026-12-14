<?php

namespace App\Exports;

use App\Domain\Akuntansi\LaporanKeuanganService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        public string $jenis,
        public string $dari,
        public string $sampai,
        public ?int $cabangId = null,
        public ?int $coaId = null
    ) {}

    public function array(): array
    {
        return match ($this->jenis) {
            'neraca' => $this->rowsNeraca(),
            'laba-rugi' => $this->rowsLabaRugi(),
            'arus-kas' => $this->rowsArusKas(),
            'perubahan-ekuitas' => $this->rowsEkuitas(),
            'calk' => $this->rowsCalk(),
            'trial-balance' => $this->rowsTrialBalance(),
            'aging' => $this->rowsAging(),
            default => [],
        };
    }

    public function headings(): array
    {
        return match ($this->jenis) {
            'perubahan-ekuitas' => ['Kode', 'Akun', 'Saldo Awal (Rp)', 'Mutasi (Rp)', 'Saldo Akhir (Rp)'],
            default => ['Kode', 'Akun', 'Saldo (Rp)'],
        };
    }

    public function title(): string
    {
        return ucwords(str_replace('-', ' ', $this->jenis));
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'color' => ['rgb' => '047857']]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $sheet = $e->sheet->getDelegate();
                $highest = $sheet->getHighestRow();
                $sheet->getStyle("A2:C{$highest}")->getBorders()->getAllBorders()->setBorderStyle('thin');
                $sheet->getStyle("C2:C{$highest}")->getNumberFormat()->setFormatCode('#,##0');
            },
        ];
    }

    private function rowsNeraca(): array
    {
        $d = LaporanKeuanganService::neraca($this->sampai, $this->cabangId);
        $rows = [];
        foreach (['ASET' => 'aset', 'KEWAJIBAN' => 'kewajiban', 'EKUITAS' => 'ekuitas'] as $label => $key) {
            $rows[] = ["── {$label} ──", '', ''];
            foreach ($d[$key] as $r) {
                $rows[] = [$r['kode'], $r['nama'], $r['saldo']];
            }
            $rows[] = ['', "TOTAL {$label}", collect($d[$key])->sum('saldo')];
            $rows[] = ['', '', ''];
        }

        return $rows;
    }

    private function rowsLabaRugi(): array
    {
        $d = LaporanKeuanganService::labaRugi($this->dari, $this->sampai, $this->cabangId);
        $rows = [['── PENDAPATAN ──', '', '']];
        foreach ($d['pendapatan'] as $r) {
            $rows[] = [$r['kode'], $r['nama'], $r['saldo']];
        }
        $rows[] = ['', 'TOTAL PENDAPATAN', $d['total_pendapatan']];
        $rows[] = ['', '', ''];
        $rows[] = ['── BEBAN ──', '', ''];
        foreach ($d['beban'] as $r) {
            $rows[] = [$r['kode'], $r['nama'], $r['saldo']];
        }
        $rows[] = ['', 'TOTAL BEBAN', $d['total_beban']];
        $rows[] = ['', '', ''];
        $rows[] = ['', 'SISA HASIL USAHA (SHU)', $d['shu']];

        return $rows;
    }

    private function rowsArusKas(): array
    {
        $d = LaporanKeuanganService::arusKas($this->dari, $this->sampai, $this->cabangId);

        return [
            ['', 'Total Penerimaan Kas', $d['masuk']],
            ['', 'Total Pengeluaran Kas', -$d['keluar']],
            ['', 'Kenaikan/Penurunan Kas Bersih', $d['net']],
        ];
    }

    private function rowsEkuitas(): array
    {
        $d = LaporanKeuanganService::perubahanEkuitas($this->dari, $this->sampai, $this->cabangId);
        $rows = [];
        foreach ($d['rincian'] as $r) {
            $rows[] = [$r['kode'], $r['nama'], $r['saldo_awal'], $r['mutasi'], $r['saldo_akhir']];
        }
        $rows[] = ['', '', '', '', ''];
        $rows[] = ['', 'TOTAL AWAL', $d['total_awal'], '', ''];
        $rows[] = ['', 'TOTAL MUTASI', '', $d['total_mutasi'], ''];
        $rows[] = ['', 'TOTAL AKHIR', '', '', $d['total_akhir']];
        $rows[] = ['', 'SHU BERJALAN (pembanding L/R)', $d['shu_berjalan'], '', ''];

        return $rows;
    }

    private function rowsCalk(): array
    {
        $d = LaporanKeuanganService::calk($this->dari, $this->sampai, $this->cabangId);
        $rows = [['── RINGKASAN SAK EP ──', '', '']];
        foreach ($d['ringkasan'] as $k => $v) {
            $rows[] = ['', strtoupper(str_replace('_', ' ', $k)), $v];
        }
        $rows[] = ['', '', ''];
        $rows[] = ['── SEGMEN UNIT USAHA ──', '', ''];
        foreach ($d['segmen_usaha'] as $k => $v) {
            $rows[] = ['', strtoupper(str_replace('_', ' ', $k)), $v];
        }

        return $rows;
    }

    private function rowsTrialBalance(): array
    {
        $d = LaporanKeuanganService::trialBalance($this->sampai, $this->cabangId);
        $rows = [];
        foreach ($d['rows'] as $r) {
            $rows[] = [$r['kode'], $r['nama'], $r['debit'], $r['kredit']];
        }
        $rows[] = ['', 'TOTAL', $d['total_debit'], $d['total_kredit']];

        return $rows;
    }

    private function rowsAging(): array
    {
        $d = LaporanKeuanganService::agingPiutang($this->sampai, $this->cabangId);
        $rows = [];
        foreach ($d['rows'] as $r) {
            $rows[] = [$r['nomor_akad'], "{$r['anggota']} ({$r['produk']})", $r['outstanding'], $r['hari_telat'].' hr / '.$r['bucket']];
        }
        $rows[] = ['', 'TOTAL OUTSTANDING', $d['total_outstanding'], ''];

        return $rows;
    }
}
