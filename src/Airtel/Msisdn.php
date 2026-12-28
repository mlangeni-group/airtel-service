<?php

declare(strict_types=1);

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

/**
 * Msisdn
 *
 * Normalizes and validates Airtel MSISDNs across all Airtel operating countries.
 * Uses a fluent interface: Msisdn::make('KE')->number('0712345678')->normalize()
 *
 * Countries where Airtel operates:
 *  1. India (IN)      +91   South Asia
 *  2. Nigeria (NG)    +234  West Africa
 *  3. Kenya (KE)      +254  East Africa
 *  4. Tanzania (TZ)   +255  East Africa
 *  5. Uganda (UG)     +256  East Africa
 *  6. Zambia (ZM)     +260  East/Southern Africa
 *  7. Malawi (MW)     +265  East Africa
 *  8. Rwanda (RW)     +250  East Africa
 *  9. DRC (CD)        +243  Francophone Africa
 *  10. Congo (CG)     +242  Francophone Africa
 *  11. Gabon (GA)     +241  Francophone Africa
 *  12. Chad (TD)      +235  Francophone Africa
 *  13. Niger (NE)     +227  Francophone Africa
 *  14. Madagascar (MG)+261  Indian Ocean
 *  15. Seychelles (SC)+248  Indian Ocean
 */
final class Msisdn
{
    private const INTERNATIONAL_PREFIX = '+';
    private const LOCAL_PREFIX = '0';

    private const DEFAULT_COUNTRY = 'MW';

    /**
     * @var array<string, array{name: string, dialingCode: string, prefixes: list<string>, region: string, minDigits: int, maxDigits: int}>
     */
    private static array $countries = [
        'MW' => ['name' => 'Malawi', 'dialingCode' => '+265', 'prefixes' => ['77', '99'], 'region' => 'East Africa', 'minDigits' => 9, 'maxDigits' => 9],
        'IN' => ['name' => 'India', 'dialingCode' => '+91', 'prefixes' => ['98', '99', '97', '96', '95', '94', '93', '92', '91', '90', '89', '88', '87', '86', '85', '84', '83', '82', '81', '80', '79', '78', '77', '76', '75', '74', '73', '72', '71', '70'], 'region' => 'South Asia', 'minDigits' => 10, 'maxDigits' => 10],
        'NG' => ['name' => 'Nigeria', 'dialingCode' => '+234', 'prefixes' => ['802', '808', '701', '708', '902', '908', '901', '703', '706', '909', '907', '705'], 'region' => 'West Africa', 'minDigits' => 10, 'maxDigits' => 11],
        'KE' => ['name' => 'Kenya', 'dialingCode' => '+254', 'prefixes' => ['73', '74', '75', '76', '79', '72', '71', '70'], 'region' => 'East Africa', 'minDigits' => 9, 'maxDigits' => 9],
        'TZ' => ['name' => 'Tanzania', 'dialingCode' => '+255', 'prefixes' => ['78', '74', '65', '68', '66', '71'], 'region' => 'East Africa', 'minDigits' => 9, 'maxDigits' => 9],
        'UG' => ['name' => 'Uganda', 'dialingCode' => '+256', 'prefixes' => ['75', '77', '78', '70', '71', '74'], 'region' => 'East Africa', 'minDigits' => 9, 'maxDigits' => 9],
        'ZM' => ['name' => 'Zambia', 'dialingCode' => '+260', 'prefixes' => ['97', '96', '95', '94'], 'region' => 'East/Southern Africa', 'minDigits' => 9, 'maxDigits' => 9],
        'RW' => ['name' => 'Rwanda', 'dialingCode' => '+250', 'prefixes' => ['78', '72', '73'], 'region' => 'East Africa', 'minDigits' => 9, 'maxDigits' => 9],
        'CD' => ['name' => 'Democratic Republic of the Congo', 'dialingCode' => '+243', 'prefixes' => ['8', '9'], 'region' => 'Francophone Africa', 'minDigits' => 8, 'maxDigits' => 9],
        'CG' => ['name' => 'Republic of the Congo', 'dialingCode' => '+242', 'prefixes' => ['0', '9'], 'region' => 'Francophone Africa', 'minDigits' => 8, 'maxDigits' => 9],
        'GA' => ['name' => 'Gabon', 'dialingCode' => '+241', 'prefixes' => ['0', '6', '7'], 'region' => 'Francophone Africa', 'minDigits' => 8, 'maxDigits' => 9],
        'TD' => ['name' => 'Chad', 'dialingCode' => '+235', 'prefixes' => ['6', '7', '9'], 'region' => 'Francophone Africa', 'minDigits' => 8, 'maxDigits' => 9],
        'NE' => ['name' => 'Niger', 'dialingCode' => '+227', 'prefixes' => ['8', '9'], 'region' => 'Francophone Africa', 'minDigits' => 8, 'maxDigits' => 9],
        'MG' => ['name' => 'Madagascar', 'dialingCode' => '+261', 'prefixes' => ['3'], 'region' => 'Indian Ocean', 'minDigits' => 9, 'maxDigits' => 9],
        'SC' => ['name' => 'Seychelles', 'dialingCode' => '+248', 'prefixes' => ['2'], 'region' => 'Indian Ocean', 'minDigits' => 7, 'maxDigits' => 7],
    ];

    private string $countryCode;
    private ?string $msisdn = null;

    private function __construct(string $countryCode = self::DEFAULT_COUNTRY)
    {
        if (!isset(self::$countries[$countryCode])) {
            throw new AirtelServiceException("Unsupported country: {$countryCode}");
        }
        $this->countryCode = $countryCode;
    }

    /**
     * Create a new Msisdn instance for a country.
     *
     * @param string|null $countryCode ISO country code (e.g. 'MW', 'KE', 'NG'). Uses Config default when null.
     * @return static
     * @throws AirtelServiceException
     */
    public static function make(?string $countryCode = null): self
    {
        $countryCode = $countryCode ?? self::defaultCountryFromConfig();
        return new self($countryCode);
    }

    /**
     * Create an instance using the default country from Config.php.
     *
     * @return static
     */
    public static function fromConfig(): self
    {
        return self::make(null);
    }

    /**
     * Set the country for this instance.
     *
     * @param string $countryCode ISO country code
     * @return static
     * @throws AirtelServiceException
     */
    public function country(string $countryCode): self
    {
        if (!isset(self::$countries[$countryCode])) {
            throw new AirtelServiceException("Unsupported country: {$countryCode}");
        }
        $this->countryCode = $countryCode;
        return $this;
    }

    /**
     * Set the MSISDN number to normalize/validate.
     *
     * @param string $msisdn
     * @return static
     */
    public function number(string $msisdn): self
    {
        $this->msisdn = $msisdn;
        return $this;
    }

    /**
     * Normalize the MSISDN to international format.
     *
     * @return string
     * @throws AirtelServiceException
     */
    public function normalize(): string
    {
        if ($this->msisdn === null) {
            throw new AirtelServiceException('No MSISDN number set. Call number() first.');
        }
        if (!$this->validate()) {
            throw new AirtelServiceException("Invalid Airtel MSISDN: '{$this->msisdn}'");
        }
        $digits = $this->toNationalDigits();
        return self::INTERNATIONAL_PREFIX . self::dialingCodeDigits($this->countryCode) . $digits;
    }

    /**
     * Validate that the MSISDN is a valid Airtel number for the selected country.
     *
     * @return bool
     */
    public function validate(): bool
    {
        if ($this->msisdn === null || trim($this->msisdn) === '') {
            return false;
        }
        $digits = $this->toNationalDigits();
        $country = self::$countries[$this->countryCode];

        $length = strlen($digits);
        if ($length < $country['minDigits'] || $length > $country['maxDigits']) {
            return false;
        }

        foreach ($country['prefixes'] as $prefix) {
            if (str_starts_with($digits, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Alias for validate() — checks if the number is an Airtel number.
     *
     * @return bool
     */
    public function isAirtel(): bool
    {
        return $this->validate();
    }

    /**
     * Convert to local format (0XXXXXXXXX).
     *
     * @return string
     * @throws AirtelServiceException
     */
    public function toLocal(): string
    {
        if (!$this->validate()) {
            throw new AirtelServiceException("Invalid Airtel MSISDN: '{$this->msisdn}'");
        }
        return $this->toNationalDigits();
    }

    /**
     * Convert to national format (XXXXXXXXX without country code).
     *
     * @return string
     * @throws AirtelServiceException
     */
    public function toNational(): string
    {
        if (!$this->validate()) {
            throw new AirtelServiceException("Invalid Airtel MSISDN: '{$this->msisdn}'");
        }
        return $this->toNationalDigits();
    }

    /**
     * Get the ISO country code for this instance.
     *
     * @return string
     */
    public function getCountry(): string
    {
        return $this->countryCode;
    }

    /**
     * Get the country name for this instance.
     *
     * @return string
     */
    public function getCountryName(): string
    {
        return self::$countries[$this->countryCode]['name'] ?? '';
    }

    /**
     * Get the dialing code for this instance (e.g. +265).
     *
     * @return string
     */
    public function getDialingCode(): string
    {
        return self::$countries[$this->countryCode]['dialingCode'] ?? '+265';
    }

    /**
     * Get the region for this instance.
     *
     * @return string
     */
    public function getRegion(): string
    {
        return self::$countries[$this->countryCode]['region'] ?? '';
    }

    /**
     * Get all supported countries.
     *
     * @return array<string, array{name: string, dialingCode: string, prefixes: list<string>, region: string}>
     */
    public static function countries(): array
    {
        return self::$countries;
    }

    /**
     * Get all supported ISO country codes.
     *
     * @return list<string>
     */
    public static function supportedCountries(): array
    {
        return array_keys(self::$countries);
    }

    /**
     * Static convenience: validate using the default country from Config.
     *
     * @param string $msisdn
     * @return bool
     */
    public static function validateWithDefault(string $msisdn): bool
    {
        return self::fromConfig()->number($msisdn)->validate();
    }

    /**
     * Static convenience: check if Airtel using the default country from Config.
     *
     * @param string $msisdn
     * @return bool
     */
    public static function isAirtelWithDefault(string $msisdn): bool
    {
        return self::fromConfig()->number($msisdn)->isAirtel();
    }

    /**
     * Static convenience: normalize for a specific country.
     *
     * @param string $countryCode
     * @param string $msisdn
     * @return string
     * @throws AirtelServiceException
     */
    public static function normalizeFor(string $countryCode, string $msisdn): string
    {
        return self::make($countryCode)->number($msisdn)->normalize();
    }

    /**
     * Static convenience: validate for a specific country.
     *
     * @param string $countryCode
     * @param string $msisdn
     * @return bool
     */
    public static function validateFor(string $countryCode, string $msisdn): bool
    {
        return self::make($countryCode)->number($msisdn)->validate();
    }

    /**
     * Static convenience: normalize using the default country from Config.
     *
     * @param string $msisdn
     * @return string
     * @throws AirtelServiceException
     */
    public static function normalizeWithDefault(string $msisdn): string
    {
        return self::fromConfig()->number($msisdn)->normalize();
    }

    /**
     * Static convenience: convert to local format for a specific country.
     *
     * @param string $countryCode
     * @param string $msisdn
     * @return string
     * @throws AirtelServiceException
     */
    public static function toLocalFor(string $countryCode, string $msisdn): string
    {
        return self::make($countryCode)->number($msisdn)->toLocal();
    }

    /**
     * Static convenience: convert to national format for a specific country.
     *
     * @param string $countryCode
     * @param string $msisdn
     * @return string
     * @throws AirtelServiceException
     */
    public static function toNationalFor(string $countryCode, string $msisdn): string
    {
        return self::make($countryCode)->number($msisdn)->toNational();
    }

    private static function defaultCountryFromConfig(): string
    {
        try {
            $config = new Config();
            $country = $config->getCountry();
            if ($country !== '' && isset(self::$countries[$country])) {
                return $country;
            }
        } catch (\Throwable $e) {
            // Config not available, fall back to default
        }
        return self::DEFAULT_COUNTRY;
    }

    private static function dialingCodeDigits(string $countryCode): string
    {
        return preg_replace('/[^0-9]/', '', self::$countries[$countryCode]['dialingCode'] ?? '+265');
    }

    private function toNationalDigits(): string
    {
        $digits = self::extractDigits(self::strip($this->msisdn ?? ''));
        $codeDigits = self::dialingCodeDigits($this->countryCode);

        if (str_starts_with($digits, $codeDigits)) {
            $digits = substr($digits, strlen($codeDigits));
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
}
