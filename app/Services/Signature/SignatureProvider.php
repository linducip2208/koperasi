<?php

namespace App\Services\Signature;

interface SignatureProvider
{
    public function name(): string;

    /**
     * @param  array<string, mixed>  $payload
     * @return array{signature:string, reference:?string}
     */
    public function sign(array $payload): array;

    /** @param array<string, mixed> $payload */
    public function verify(array $payload, string $signature): bool;
}
