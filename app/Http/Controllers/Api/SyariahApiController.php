<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Models\SimpananTransaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyariahApiController extends Controller
{
    public function ringkasan(Request $request): JsonResponse
    {
        $anggota = $this->anggota($request);

        $simpananSyariah = Simpanan::with('produk')
            ->where('anggota_id', $anggota->id)
            ->where('status', 'aktif')
            ->whereHas('produk', fn ($q) => $q->whereIn('akad_type', ['wadiah', 'mudharabah']))
            ->get();

        $bagiHasil = (int) SimpananTransaksi::whereIn('simpanan_id', $simpananSyariah->pluck('id'))
            ->where('jenis', 'bagi_hasil')
            ->sum('jumlah');

        $pinjaman = Pinjaman::with('produk')
            ->where('anggota_id', $anggota->id)
            ->whereIn('status', ['aktif', 'macet'])
            ->get();

        return response()->json([
            'data' => [
                'simpanan_syariah' => $simpananSyariah->map(fn ($s) => [
                    'nomor_rekening' => $s->nomor_rekening,
                    'produk' => $s->produk?->nama,
                    'akad' => $s->produk?->akad_type,
                    'saldo' => (int) $s->saldo,
                ])->values(),
                'total_simpanan_syariah' => (int) $simpananSyariah->sum('saldo'),
                'total_bagi_hasil' => $bagiHasil,
                'pembiayaan' => $pinjaman->map(fn (Pinjaman $p) => [
                    'nomor_akad' => $p->nomor_akad,
                    'akad' => $p->produk?->akad_type,
                    'outstanding' => (int) $p->saldo_pokok,
                    'margin' => (int) $p->saldo_margin,
                    'dps_status' => $p->dps_status,
                ])->values(),
                'total_outstanding' => (int) $pinjaman->sum('saldo_pokok'),
            ],
        ]);
    }

    public function akad(Request $request): JsonResponse
    {
        $anggota = $this->anggota($request);

        $rows = Pinjaman::with('produk')
            ->where('anggota_id', $anggota->id)
            ->whereHas('produk', fn ($q) => $q->whereIn('akad_type', [
                'murabahah', 'mudharabah', 'musyarakah', 'ijarah', 'ijarah_mb',
                'qardh', 'rahn', 'salam', 'istishna', 'wakalah', 'kafalah', 'hawalah',
            ]))
            ->orderByDesc('tanggal_pengajuan')
            ->get()
            ->map(fn (Pinjaman $p) => [
                'id' => $p->id,
                'nomor_akad' => $p->nomor_akad,
                'produk' => $p->produk?->nama,
                'akad' => $p->produk?->akad_type,
                'plafon' => (int) $p->plafon,
                'total_bayar' => (int) $p->total_bayar,
                'nisbah_anggota' => (float) $p->nisbah_anggota,
                'nisbah_koperasi' => (float) $p->nisbah_koperasi,
                'outstanding_pokok' => (int) $p->saldo_pokok,
                'outstanding_margin' => (int) $p->saldo_margin,
                'tanggal_akad' => $p->tanggal_akad?->toDateString(),
                'dps_status' => $p->dps_status,
                'status' => $p->status,
            ]);

        return response()->json(['data' => $rows]);
    }

    public function bagiHasil(Request $request): JsonResponse
    {
        $anggota = $this->anggota($request);

        $simpananIds = Simpanan::where('anggota_id', $anggota->id)->pluck('id');

        $rows = SimpananTransaksi::with('simpanan.produk')
            ->whereIn('simpanan_id', $simpananIds)
            ->where('jenis', 'bagi_hasil')
            ->orderByDesc('tanggal')
            ->limit(100)
            ->get()
            ->map(fn (SimpananTransaksi $t) => [
                'tanggal' => $t->tanggal?->toDateString(),
                'rekening' => $t->simpanan?->nomor_rekening,
                'produk' => $t->simpanan?->produk?->nama,
                'jumlah' => (int) $t->jumlah,
                'keterangan' => $t->keterangan,
            ]);

        return response()->json([
            'data' => $rows,
            'total' => (int) $rows->sum('jumlah'),
        ]);
    }

    private function anggota(Request $request): Anggota
    {
        return Anggota::where('user_id', $request->user()->id)->firstOrFail();
    }
}
