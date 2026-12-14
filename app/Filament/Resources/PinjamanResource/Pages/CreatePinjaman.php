<?php

namespace App\Filament\Resources\PinjamanResource\Pages;

use App\Domain\Pinjaman\PinjamanService;
use App\Filament\Resources\PinjamanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePinjaman extends CreateRecord
{
    protected static string $resource = PinjamanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $opts = [
            'ekspektasi_pendapatan_bulanan' => (int) ($data['ekspektasi_pendapatan_bulanan'] ?? 0),
            'ujrah_per_bulan' => (int) ($data['ujrah_per_bulan'] ?? 0),
            'cicil_pokok' => (bool) ($data['cicil_pokok'] ?? true),
            'uang_muka_persen' => (float) ($data['uang_muka_persen'] ?? 20),
            'termin_persen' => array_values(array_filter(array_map('floatval', explode(',', (string) ($data['termin_persen'] ?? ''))))),
            'termin_bulan' => array_values(array_filter(array_map('intval', explode(',', (string) ($data['termin_bulan'] ?? ''))))),
        ];

        return PinjamanService::ajukan([
            'anggota_id' => $data['anggota_id'],
            'produk_id' => $data['produk_id'],
            'plafon' => $data['plafon'],
            'tenor' => $data['tenor'],
            'tanggal_pengajuan' => $data['tanggal_pengajuan'] ?? now()->toDateString(),
            'tujuan' => $data['tujuan'] ?? null,
            'opts' => $opts,
        ]);
    }
}
