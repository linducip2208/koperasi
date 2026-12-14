<?php

namespace App\Models;

use App\Services\Signature\SignatureManager;
use App\Support\Tenant\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PinjamanAkadDokumen extends Model
{
    use BelongsToTenant;

    protected $table = 'pinjaman_akad_dokumen';

    protected $fillable = [
        'tenant_id', 'pinjaman_id', 'versi', 'file_path', 'file_hash',
        'signature_hash', 'signature_provider', 'signature_ref', 'signature_at',
        'signed_at', 'signed_by_name', 'signed_by_user_id', 'catatan',
    ];

    protected $casts = [
        'versi' => 'integer',
        'signed_at' => 'date',
        'signature_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (PinjamanAkadDokumen $dok) {
            $path = is_array($dok->file_path) ? (array_values($dok->file_path)[0] ?? null) : $dok->file_path;
            $dok->file_path = (string) $path;

            if ($dok->file_path && Storage::disk('local')->exists($dok->file_path)) {
                $absolute = Storage::disk('local')->path($dok->file_path);
                if (is_file($absolute)) {
                    $dok->file_hash = hash_file('sha256', $absolute) ?: null;
                }
            }

            if (! $dok->versi) {
                $dok->versi = (int) static::where('pinjaman_id', $dok->pinjaman_id)->max('versi') + 1;
            }
        });
    }

    public function pinjaman()
    {
        return $this->belongsTo(Pinjaman::class);
    }

    public function signedBy()
    {
        return $this->belongsTo(User::class, 'signed_by_user_id');
    }

    public function hashPendek(): string
    {
        return $this->file_hash ? substr($this->file_hash, 0, 16) : '—';
    }

    /** Tanda tangan dokumen via provider (lokal HMAC atau HTTP/PSrE). */
    public function tandaTangani(?User $user = null): string
    {
        $result = SignatureManager::sign($this->payload());

        $this->update([
            'signature_hash' => $result['signature'],
            'signature_provider' => $result['provider'],
            'signature_ref' => $result['reference'] ?? null,
            'signature_at' => now(),
            'signed_by_user_id' => $user?->id ?? auth()->id(),
        ]);

        return $result['signature'];
    }

    public function signatureValid(): bool
    {
        if (! $this->signature_hash || ! $this->file_hash) {
            return false;
        }

        return SignatureManager::verify(
            $this->payload(),
            $this->signature_hash,
            $this->signature_provider ?: 'local'
        );
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'file_hash' => (string) $this->file_hash,
            'pinjaman_id' => (int) $this->pinjaman_id,
            'versi' => (int) $this->versi,
            'signed_by_name' => (string) $this->signed_by_name,
        ];
    }
}
