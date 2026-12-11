<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

final class EmitResult
{
    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly ?int $httpStatus = null,
        public readonly bool $spooled = false,
        public readonly bool $duplicate = false,
    ) {
    }

    public static function skipped(string $message): self
    {
        return new self(status: 'skipped', message: $message);
    }

    public static function blocked(string $message): self
    {
        return new self(status: 'blocked', message: $message);
    }

    public static function ok(string $message, ?int $httpStatus = 200, bool $duplicate = false): self
    {
        return new self(status: 'ok', message: $message, httpStatus: $httpStatus, duplicate: $duplicate);
    }

    public static function spooled(string $message): self
    {
        return new self(status: 'spooled', message: $message, spooled: true);
    }

    public static function failed(string $message, ?int $httpStatus = null): self
    {
        return new self(status: 'failed', message: $message, httpStatus: $httpStatus);
    }

    public function isSuccess(): bool
    {
        return in_array($this->status, ['ok', 'skipped', 'spooled', 'blocked'], true);
    }
}
