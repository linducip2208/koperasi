<?php

namespace App\Domain\Syariah;

use App\Domain\Akuntansi\JurnalService;
use App\Domain\Numbering\NumberingService;
use App\Models\Coa;
use App\Models\Simpanan;
use App\Models\SimpananTransaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Bonus wadiah (athaya) — bonus sukarela dari koperasi, bukan bunga dan
 * bukan kewajiban kontraktual. Selalu berjurnal.
 */
class WadiahBonusService
{
    public static function post(Simpanan $simpanan, int $jumlah, ?Carbon $tanggal = null, ?string $keterangan = null): SimpananTransaksi
    {
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Bonus harus > 0.');
        }

        $simpanan->loadMissing('produk');
        if ($simpanan->produk?->akad_type !== 'wadiah') {
            throw new InvalidArgumentException('Bonus wadiah hanya untuk produk akad wadiah.');
        }

        $tanggal ??= now();

        return DB::transaction(function () use ($simpanan, $jumlah, $tanggal, $keterangan) {
            $simpanan = Simpanan::whereKey($simpanan->id)->lockForUpdate()->firstOrFail();
            $produk = $simpanan->produk;
            $saldoAwal = $simpanan->saldo;

            $trx = SimpananTransaksi::create([
                'tenant_id' => $simpanan->tenant_id,
                'simpanan_id' => $simpanan->id,
                'nomor' => NumberingService::next('simpanan_trx', 'STR-', '{prefix}{ymd}-{seq:5}'),
                'tanggal' => $tanggal->toDateString(),
                'jenis' => 'bonus_wadiah',
                'jumlah' => $jumlah,
                'saldo_sebelum' => $saldoAwal,
                'saldo_sesudah' => $saldoAwal + $jumlah,
                'metode_bayar' => 'internal',
                'keterangan' => $keterangan ?? 'Bonus wadiah (athaya)',
                'user_id' => auth()->id(),
            ]);

            $simpanan->update(['saldo' => $saldoAwal + $jumlah]);

            $coaBeban = $produk->coa_bunga_id
                ? Coa::find($produk->coa_bunga_id)
                : null;
            $coaBeban ??= Coa::where('kode', '5.1.2')->first();
            $coaSimpanan = $produk->coa_simpanan_id
                ? Coa::find($produk->coa_simpanan_id)
                : Coa::where('kode', '2.2.1.05')->first();

            if (! $coaBeban || ! $coaSimpanan) {
                throw new InvalidArgumentException('COA beban/simpanan wadiah tidak ditemukan.');
            }

            $jurnal = JurnalService::create(
                "Bonus wadiah {$simpanan->nomor_rekening}",
                [
                    ['coa_id' => $coaBeban->id, 'debit' => $jumlah, 'kredit' => 0, 'keterangan' => 'Bonus wadiah'],
                    ['coa_id' => $coaSimpanan->id, 'debit' => 0, 'kredit' => $jumlah, 'keterangan' => 'Bonus masuk simpanan'],
                ],
                [
                    'referensi_type' => SimpananTransaksi::class,
                    'referensi_id' => $trx->id,
                    'tanggal' => $tanggal->toDateString(),
                ]
            );

            $trx->update(['jurnal_id' => $jurnal->id]);

            return $trx;
        });
    }
}
