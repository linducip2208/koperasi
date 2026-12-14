<?php

namespace App\Services\Signature;

class LocalHmacSignatureProvider implements SignatureProvider
{
    public function name(): string
    {
        return 'local';
    }

    public function sign(array $payload): array
    {
        return [
            'signature' => $this->signature($payload),
            'reference' => null,
        ];
    }

    public function verify(array $payload, string $signature): bool
    {
        return hash_equals($this->signature($payload), $signature);
    }

    private function signature(array $payload): string
    {
        $message = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash_hmac('sha256', (string) $message, (string) config('app.key'));
    }
}
