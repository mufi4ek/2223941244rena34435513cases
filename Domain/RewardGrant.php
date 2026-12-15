<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Domain;

/** Implementations are server-side adapters; payloads must never contain raw commands. */
interface RewardGrant
{
    public function type(): string;

    /** Validate administrator-supplied reward configuration before publication. */
    public function validate(array $payload): void;

    /** Apply one grant using openingId as the stable idempotency reference. */
    public function grant(string $openingId, int|string $userId, array $payload): GrantResult;
}
