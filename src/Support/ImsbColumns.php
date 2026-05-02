<?php

namespace JerseyMike\ImsbLink\Support;

/**
 * Canonical IMsb column names and length limits, taken from the
 * IMsb Tool User Guide (April 2024), pp. 63-66.
 *
 * Field names are case-insensitive on upload; we always emit lowercase.
 */
final class ImsbColumns
{
    /** Combined-name column. */
    public const NAME = 'name';

    /** Split-name columns (mutually exclusive with NAME). */
    public const FNAME = 'fname';
    public const MNAME = 'mname';
    public const LNAME = 'lname';

    public const COMPANY      = 'company';
    public const URBANIZATION = 'urbanization';
    public const ADDRESS      = 'address';
    public const SEC_ADDRESS  = 'sec-address';

    /** Combined city/state/zip column. */
    public const CITY_STATE_ZIP = 'city-state-zip';

    /** Split city/state/zip columns. */
    public const CITY  = 'city';
    public const STATE = 'state';
    public const ZIP   = 'zip';

    /** Round-trip identifier. Echoed back in IMsb downloads. */
    public const CONTACT_ID = 'contactid';

    /** Result columns produced by IMsb (mail-merge file). */
    public const ENCODED_IMB_NO   = 'encodedimbno';
    public const PRESORT_TRAY_ID  = 'presorttrayid';
    public const PRESORT_DATE     = 'presortdate';

    /**
     * Max lengths from the user guide. Null = no enforced limit.
     *
     * @var array<string,int|null>
     */
    public const MAX_LENGTHS = [
        self::NAME           => 50,
        self::FNAME          => 50,
        self::MNAME          => 50,
        self::LNAME          => 50,
        self::COMPANY        => 50,
        self::URBANIZATION   => 28,
        self::ADDRESS        => 50,
        self::SEC_ADDRESS    => 50,
        self::CITY_STATE_ZIP => 50,
        self::CITY           => 50,
        self::STATE          => 25,
        self::ZIP            => 10,
        self::CONTACT_ID     => null,
    ];

    /**
     * Aliases recognized in inbound files (lowercased headers IMsb accepts).
     *
     * @var array<string,string>
     */
    public const INBOUND_ALIASES = [
        'first name'  => self::FNAME,
        'middle name' => self::MNAME,
        'last name'   => self::LNAME,
    ];

    /** All headers an exported CSV may carry. */
    public static function exportHeaders(string $nameFormat, string $cityFormat): array
    {
        $headers = [];

        $headers = array_merge(
            $headers,
            $nameFormat === 'split'
                ? [self::FNAME, self::MNAME, self::LNAME]
                : [self::NAME],
        );

        $headers[] = self::COMPANY;
        $headers[] = self::URBANIZATION;
        $headers[] = self::ADDRESS;
        $headers[] = self::SEC_ADDRESS;

        $headers = array_merge(
            $headers,
            $cityFormat === 'split'
                ? [self::CITY, self::STATE, self::ZIP]
                : [self::CITY_STATE_ZIP],
        );

        $headers[] = self::CONTACT_ID;

        return $headers;
    }

    /**
     * Normalise an inbound header to its canonical form.
     */
    public static function canonicalize(string $header): string
    {
        $lower = strtolower(trim($header));

        return self::INBOUND_ALIASES[$lower] ?? $lower;
    }

    /**
     * Truncate a value to the documented max length for `$column`.
     * Null lengths are passed through unchanged.
     */
    public static function truncate(string $column, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $max = self::MAX_LENGTHS[$column] ?? null;

        if ($max === null || mb_strlen($value) <= $max) {
            return $value;
        }

        return mb_substr($value, 0, $max);
    }

    /**
     * Escape a CSV cell to neutralise spreadsheet formula injection.
     * Values starting with =, +, -, @ are prefixed with a single quote.
     */
    public static function escapeFormula(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@]/', $value) === 1 ? "'" . $value : $value;
    }
}
