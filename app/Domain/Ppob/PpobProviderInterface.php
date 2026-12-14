<?php

namespace App\Domain\Ppob;

use App\Models\PpobProduk;

/** Kontrak supplier PPOB — implementasi baru (Digiflazz dsb) tinggal tambah class. */
interface PpobProviderInterface
{
    public function name(): string;

    /**
     * Eksekusi pembelian. Return ['sukses' => bool, 'sn' => ?string, 'keterangan' => ?string].
     */
    public function beli(PpobProduk $produk, string $noTujuan): array;
}
