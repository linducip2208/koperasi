<?php

namespace App\Models;

use App\Support\Tenant\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ZakatTransaksi extends Model
{
    use BelongsToTenant;

    protected $table = 'zakat_transaksi';

    protected $fillable = [
        'tenant_id', 'nomor', 'tanggal', 'arah', 'jenis', 'muzakki_nama',
        'anggota_id', 'jumlah', 'kas_id', 'keterangan', 'jurnal_id', 'user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'integer',
    ];

    public function anggota()
    {
        return $this->belongsTo(Anggota::class);
    }

    public function kas()
    {
        return $this->belongsTo(Kas::class);
    }

    public function jurnal()
    {
        return $this->belongsTo(Jurnal::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
