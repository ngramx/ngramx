<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

/**
 * Outcome of resolving NGRAMX_STATE_TOKEN (env / config / op://).
 */
final class TokenResolution
{
    public const OK = 'ok';

    public const UNSET = 'unset';

    public const FAILED = 'failed';

    public function __construct(
        public readonly string $status,
        public readonly ?string $token = null,
    ) {
    }

    public static function ok(string $token): self
    {
        return new self(self::OK, $token);
    }

    public static function unset(): self
    {
        return new self(self::UNSET);
    }

    public static function failed(): self
    {
        return new self(self::FAILED);
    }

    public function isOk(): bool
    {
        return $this->status === self::OK && $this->token !== null && $this->token !== '';
    }
}
