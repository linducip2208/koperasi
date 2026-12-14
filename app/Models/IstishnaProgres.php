<?php

namespace App\Models;

use App\Support\Tenant\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class IstishnaProgres extends Model
{
    use BelongsToTenant;

    protected $table = 'istishna_progres';

    protected $fillable = [
        'tenant_id', 'pinjaman_id', 'tanggal', 'persentase', 'status', 'keterangan', 'user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'persentase' => 'decimal:2',
    ];

    public function pinjaman()
    {
        return $this->belongsTo(Pinjaman::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
