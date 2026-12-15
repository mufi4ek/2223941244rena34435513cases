<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Domain;

final class GrantResult
{
    private function __construct(
        public readonly bool $complete,
        public readonly ?string $externalReference,
        public readonly ?string $safeErrorCode,
    ) {}

    public static function completed(?string $externalReference = null): self
    {
        return new self(true, $externalReference, null);
    }

    public static function retry(string $safeErrorCode): self
    {
        return new self(false, null, preg_replace('/[^a-z0-9_.-]/i', '', $safeErrorCode) ?: 'delivery_failed');
    }
}
