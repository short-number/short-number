<?php

declare(strict_types=1);

namespace Serhii\ShortNumber;

final class Config
{
    /**
     * Number of fractional digits to show when a fixed decimal
     * count is configured. Padded with zeros when the number has
     * fewer digits.
     */
    public readonly int $decimals;

    /** Separator between integer and fractional parts. */
    public readonly string $decimalsSeparator;

    /** Separator between the number and its abbreviation suffix. */
    public readonly string $suffixSeparator;

    /** Whether to uppercase the formatted suffix text. */
    public readonly bool $upperCase;

    /** Whether the decimal count was explicitly provided. */
    public readonly bool $decimalsConfigured;

    public function __construct(
        int|null $decimals = null,
        string|null $decimalsSeparator = null,
        string|null $suffixSeparator = null,
        bool|null $upperCase = null,
    ) {
        if ($decimals !== null && $decimals < 0) {
            trigger_error(
                '[Short Number]: Negative decimals will throw InvalidArgumentException in v5.0.0.',
                E_USER_DEPRECATED,
            );

            // TODO: uncomment below since version v5.0.0 and remove trigger_error above
            // throw new InvalidArgumentException('decimals must be at least 0');
        }

        $this->decimals = $decimals ?? 0;
        $this->decimalsSeparator = $decimalsSeparator ?? '.';
        $this->suffixSeparator = $suffixSeparator ?? '';
        $this->upperCase = $upperCase ?? false;
        $this->decimalsConfigured = $decimals !== null;
    }
}
