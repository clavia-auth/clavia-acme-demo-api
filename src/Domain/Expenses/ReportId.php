<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Expenses;

use Acme\Expenses\Domain\Shared\InvalidValue;
use Acme\Expenses\Domain\Shared\RandomSource;

use function bin2hex;
use function chr;
use function ord;
use function preg_match;
use function sprintf;
use function strtolower;
use function substr;

/** A report's identifier: a UUID version 4, lower case, compared as a string. */
final readonly class ReportId
{
    private const string PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D';

    private function __construct(public string $value)
    {
    }

    public static function generate(RandomSource $random): self
    {
        $bytes = $random->bytes(16);
        // RFC 9562 §5.4: the version in the seventh byte, the variant in the ninth.
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return new self(sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        ));
    }

    public static function fromString(string $value): self
    {
        $value = strtolower($value);
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidValue('A report identifier is a version 4 UUID.');
        }

        return new self($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
