<?php

namespace App\Domain\Syariah;

use App\Models\IstishnaProgres;
use App\Models\Pinjaman;
use App\Models\PinjamanJadwal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * IstishnaProgressService — mencatat progres produksi dan mengaktifkan
 * termin yang sudah tercapai (status jadwal menjadi jatuh_tempo).
 */
class IstishnaProgressService
{
    public static function catat(
        Pinjaman $pinjaman,
        float $persentase,
        ?Carbon $tanggal = null,
        ?string $keterangan = null,
    ): IstishnaProgres {
        $pinjaman->loadMissing('produk');

        if ($pinjaman->produk?->akad_type !== 'istishna') {
            throw new InvalidArgumentException('Progres produksi hanya untuk akad istishna.');
        }
        if ($pinjaman->status !== 'aktif') {
            throw new InvalidArgumentException('Pembiayaan istishna harus aktif.');
        }
        if ($persentase <= 0 || $persentase > 100) {
            throw new InvalidArgumentException('Persentase progres harus 0–100.');
        }

        $terakhir = (float) ($pinjaman->istishnaProgres()->max('persentase') ?? 0);
        if ($persentase <= $terakhir) {
            throw new InvalidArgumentException("Progres harus lebih besar dari progres terakhir ({$terakhir}%).");
        }

        $tanggal ??= now();

        return DB::transaction(function () use ($pinjaman, $persentase, $tanggal, $keterangan) {
            $progres = IstishnaProgres::create([
                'tenant_id' => $pinjaman->tenant_id,
                'pinjaman_id' => $pinjaman->id,
                'tanggal' => $tanggal->toDateString(),
                'persentase' => $persentase,
                'status' => 'dicatat',
                'keterangan' => $keterangan,
                'user_id' => auth()->id(),
            ]);

            $jadwal = $pinjaman->jadwal()
                ->whereIn('status', ['belum_jatuh_tempo'])
                ->orderBy('angsuran_ke')
                ->get();

            if ($jadwal->isEmpty()) {
                return $progres;
            }

            $termin = $pinjaman->meta['akad_opts']['termin'] ?? [];
            $batas = [];

            if (is_array($termin) && count($termin) > 0) {
                $kumulatif = 0;
                foreach ($termin as $idx => $t) {
                    $kumulatif += (float) ($t['persen'] ?? 0);
                    $batas[$idx] = $kumulatif;
                }
            } else {
                $jumlah = $jadwal->count();
                foreach ($jadwal as $idx => $j) {
                    $batas[$idx] = (($idx + 1) / max(1, $jumlah)) * 100;
                }
            }

            $ditagihkan = false;
            foreach ($jadwal->values() as $idx => $j) {
                $threshold = $batas[$idx] ?? 100;
                if ($persentase + 0.001 >= $threshold) {
                    /** @var PinjamanJadwal $j */
                    $j->update([
                        'status' => 'jatuh_tempo',
                        'tanggal_jatuh_tempo' => $tanggal->toDateString(),
                    ]);
                    $ditagihkan = true;
                }
            }

            if ($ditagihkan) {
                $progres->update(['status' => 'ditagihkan']);
            }

            return $progres->refresh();
        });
    }
}
