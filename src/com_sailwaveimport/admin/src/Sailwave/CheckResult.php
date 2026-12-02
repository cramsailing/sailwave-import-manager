<?php

/**
 * @package     Sailwave Import Manager
 * @copyright   (C) 2026 Sailwave Import Manager contributors
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace SailwaveImportManager\Component\SailwaveImport\Administrator\Sailwave;

final class CheckResult
{
    /** @param list<Finding> $findings */
    public function __construct(
        public readonly ?ParsedFile $parsed,
        public readonly array $findings,
    ) {
    }

    public function isRejected(): bool
    {
        return $this->has(Finding::REJECT);
    }

    /** Must a person confirm even in automatic mode? */
    public function isHeld(): bool
    {
        return $this->has(Finding::HOLD);
    }

    /** Safe for automatic posting: nothing rejected, held or doubtful. Info notes do not count. */
    public function isClean(): bool
    {
        return !$this->has(Finding::REJECT) && !$this->has(Finding::HOLD) && !$this->has(Finding::WARN);
    }

    /** @return list<Finding> */
    public function of(string $severity): array
    {
        return array_values(array_filter($this->findings, static fn (Finding $f) => $f->severity === $severity));
    }

    public function has(string $severity): bool
    {
        return $this->of($severity) !== [];
    }

    public function codes(): array
    {
        return array_map(static fn (Finding $f) => $f->code, $this->findings);
    }
}
