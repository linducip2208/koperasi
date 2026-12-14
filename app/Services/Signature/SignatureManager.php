<?php

namespace App\Services\Signature;

use App\Models\Setting;

class SignatureManager
{
    public static function provider(?string $name = null): SignatureProvider
    {
        $name ??= (string) Setting::get('signature_provider', 'local', 'signature');

        if ($name === 'http' && Setting::get('signature_endpoint', '', 'signature')) {
            return new HttpSignatureProvider;
        }

        return new LocalHmacSignatureProvider;
    }

    /** @param array<string, mixed> $payload */
    public static function sign(array $payload, ?string $provider = null): array
    {
        $driver = self::provider($provider);
        $result = $driver->sign($payload);

        return $result + ['provider' => $driver->name()];
    }

    /** @param array<string, mixed> $payload */
    public static function verify(array $payload, string $signature, ?string $provider = null): bool
    {
        return self::provider($provider)->verify($payload, $signature);
    }
}
