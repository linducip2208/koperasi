<?php

namespace App\Services\Signature;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * HTTP generik untuk PSrE/e-Meterai: endpoint menerima JSON payload,
 * mengembalikan { signature, reference }. Verifikasi memanggil /verify.
 */
class HttpSignatureProvider implements SignatureProvider
{
    public function name(): string
    {
        return 'http';
    }

    public function sign(array $payload): array
    {
        $endpoint = (string) Setting::get('signature_endpoint', '', 'signature');
        if ($endpoint === '') {
            throw new RuntimeException('Endpoint tanda tangan belum diatur.');
        }

        $response = Http::withToken((string) Setting::get('signature_api_key', '', 'signature'))
            ->acceptJson()
            ->timeout(20)
            ->post($endpoint, ['payload' => $payload]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal tanda tangan: HTTP '.$response->status());
        }

        $data = $response->json();
        if (empty($data['signature'])) {
            throw new RuntimeException('Respons tanda tangan tidak berisi signature.');
        }

        return [
            'signature' => (string) $data['signature'],
            'reference' => $data['reference'] ?? null,
        ];
    }

    public function verify(array $payload, string $signature): bool
    {
        $endpoint = (string) Setting::get('signature_endpoint', '', 'signature');
        if ($endpoint === '') {
            return false;
        }

        try {
            $response = Http::withToken((string) Setting::get('signature_api_key', '', 'signature'))
                ->acceptJson()
                ->timeout(20)
                ->post(rtrim($endpoint, '/').'/verify', [
                    'payload' => $payload,
                    'signature' => $signature,
                ]);

            return $response->successful() && (bool) ($response->json('valid') ?? false);
        } catch (\Throwable) {
            return false;
        }
    }
}
