<?php

namespace App\Models;

use App\Support\Tenant\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvestasiTerikat extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $table = 'investasi_terikat';

    protected $fillable = [
        'tenant_id', 'nomor', 'nama_investor', 'jenis', 'akad',
        'nilai_penyertaan', 'nisbah_investor', 'nisbah_koperasi',
        'tanggal_mulai', 'tanggal_jatuh_tempo', 'status', 'kas_id',
        'keterangan', 'jurnal_id', 'user_id',
    ];

    protected $casts = [
        'nilai_penyertaan' => 'integer',
        'nisbah_investor' => 'decimal:2',
        'nisbah_koperasi' => 'decimal:2',
        'tanggal_mulai' => 'date',
        'tanggal_jatuh_tempo' => 'date',
    ];

    public function kas()
    {
        return $this->belongsTo(Kas::class);
    }

    public function jurnal()
    {
        return $this->belongsTo(Jurnal::class);
    }

    public function bagiHasil()
    {
        return $this->hasMany(InvestasiBagiHasil::class, 'investasi_terikat_id')->orderByDesc('periode');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function totalBagiHasil(): int
    {
        return (int) $this->bagiHasil()->sum('porsi_investor');
    }
}
