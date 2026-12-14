<?php

namespace App\Models;

use App\Support\Tenant\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InvestasiBagiHasil extends Model
{
    use BelongsToTenant;

    protected $table = 'investasi_bagi_hasil';

    protected $fillable = [
        'tenant_id', 'investasi_terikat_id', 'periode', 'pool',
        'porsi_investor', 'porsi_koperasi', 'tanggal', 'jurnal_id', 'user_id',
    ];

    protected $casts = [
        'pool' => 'integer',
        'porsi_investor' => 'integer',
        'porsi_koperasi' => 'integer',
        'tanggal' => 'date',
    ];

    public function investasi()
    {
        return $this->belongsTo(InvestasiTerikat::class, 'investasi_terikat_id');
    }

    public function jurnal()
    {
        return $this->belongsTo(Jurnal::class);
    }
}
