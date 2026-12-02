<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

/** One thing a check noticed. `message` is a language key; `params` fill its %s placeholders in order. */
final class Finding
{
    public const REJECT = 'reject';
    public const HOLD   = 'hold';
    public const WARN   = 'warn';
    public const INFO   = 'info';

    /** @param list<string> $params */
    public function __construct(
        public readonly string $severity,
        public readonly string $code,
        public readonly string $message,
        public readonly array $params = [],
    ) {
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
