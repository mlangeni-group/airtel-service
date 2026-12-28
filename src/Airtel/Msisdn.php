<?php

declare(strict_types=1);

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

/**
 * Msisdn
 *
 * Normalizes and validates Airtel MSISDNs (mobile station international subscriber directory numbers).
 * Supports Malawi (+265) numbers in local, national, and international formats.
 */
final class Msisdn
{
    private const COUNTRY_CODE = '265';
    private const INTERNATIONAL_PREFIX = '+';
    private const LOCAL_PREFIX = '0';

    /** @var array<string> Valid Airtel Malawi network prefixes (without leading 0 or +265) */
    private static array $airtelPrefixes = ['77', '99'];

    /**
     * normalize
     *
     * Converts an MSISDN in any supported format to international format (+265XXXXXXXXX).
     *
     * @param string $msisdn
     * @return string
     * @throws AirtelServiceException
     */
    public static function normalize(string $msisdn): string
    {
        if (!self::isValid($msisdn)) {
            throw new AirtelServiceException("Invalid Airtel MSISDN: '{$msisdn}'");
        }

        $digits = self::toNationalDigits($msisdn);

        return self::INTERNATIONAL_PREFIX . self::COUNTRY_CODE . $digits;
    }

    /**
     * validate
     *
     * @param string $msisdn
     * @return bool
     */
    public static function validate(string $msisdn): bool
    {
        return self::isValid($msisdn);
    }

    /**
     * isAirtel
     *
     * @param string $msisdn
     * @return bool
     */
    public static function isAirtel(string $msisdn): bool
    {
        if (!self::isValid($msisdn)) {
            return false;
        }

        $digits = self::toNationalDigits($msisdn);
        $prefix = substr($digits, 0, 2);

        return in_array($prefix, self::$airtelPrefixes, true);
    }

    /**
     * toLocal
     *
     * @param string $msisdn
     * @return string
     * @throws AirtelServiceException
     */
    public static function toLocal(string $msisdn): string
    {
        if (!self::isValid($msisdn)) {
            throw new AirtelServiceException("Invalid Airtel MSISDN: '{$msisdn}'");
        }

        $digits = self::toNationalDigits($msisdn);

        return $digits;
    }

    /**
     * toNational
     *
     * @param string $msisdn
     * @return string
     * @throws AirtelServiceException
     */
    public static function toNational(string $msisdn): string
    {
        if (!self::isValid($msisdn)) {
            throw new AirtelServiceException("Invalid Airtel MSISDN: '{$msisdn}'");
        }

        return self::toNationalDigits($msisdn);
    }

    /**
     * Strip formatting and extract the 9-digit national number.
     *
     * @param string $msisdn
     * @return string
     */
    private static function toNationalDigits(string $msisdn): string
    {
        $digits = self::extractDigits(self::strip($msisdn));

        if (str_starts_with($digits, self::COUNTRY_CODE)) {
            $digits = substr($digits, strlen(self::COUNTRY_CODE));
        }

        if (str_starts_with($digits, self::LOCAL_PREFIX)) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }

    private static function strip(string $msisdn): string
    {
        return trim(preg_replace('/[\s\-]+/', '', $msisdn));
    }

    private static function extractDigits(string $msisdn): string
    {
        return preg_replace('/[^0-9]/', '', $msisdn);
    }

    private static function isValid(string $msisdn): bool
    {
        $stripped = self::strip($msisdn);

        if ($stripped === '') {
            return false;
        }

        // Remove leading +
        if (str_starts_with($stripped, self::INTERNATIONAL_PREFIX)) {
            $stripped = substr($stripped, 1);
        }

        $digits = self::extractDigits($stripped);

        // Remove leading country code
        if (str_starts_with($digits, self::COUNTRY_CODE)) {
            $digits = substr($digits, strlen(self::COUNTRY_CODE));
        }

        // Remove leading local prefix
        if (str_starts_with($digits, self::LOCAL_PREFIX)) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) !== 9) {
            return false;
        }

        return self::isAirtelPrefix(substr($digits, 0, 2));
    }

    private static function isAirtelPrefix(string $prefix): bool
    {
        return in_array($prefix, self::$airtelPrefixes, true);
    }
}
