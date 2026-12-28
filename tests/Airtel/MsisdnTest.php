<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use PHPUnit\Framework\TestCase;

class MsisdnTest extends TestCase
{
    public function testMakeReturnsInstance(): void
    {
        $msisdn = Msisdn::make('MW');
        $this->assertInstanceOf(Msisdn::class, $msisdn);
        $this->assertSame('MW', $msisdn->getCountry());
    }

    public function testMakeDefaultsToMalawi(): void
    {
        $msisdn = Msisdn::make();
        $this->assertSame('MW', $msisdn->getCountry());
    }

    public function testMakeThrowsOnUnsupportedCountry(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Unsupported country: XX');

        Msisdn::make('XX');
    }

    public function testCountryIsFluent(): void
    {
        $msisdn = Msisdn::make('MW');
        $this->assertSame($msisdn, $msisdn->country('KE'));
        $this->assertSame('KE', $msisdn->getCountry());
    }

    public function testCountryThrowsOnUnsupported(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Unsupported country: XX');

        Msisdn::make('MW')->country('XX');
    }

    public function testNumberIsFluent(): void
    {
        $msisdn = Msisdn::make('MW');
        $this->assertSame($msisdn, $msisdn->number('0991234567'));
    }

    public function testNormalizeLocalFormatMalawi(): void
    {
        $this->assertSame('+265991234567', Msisdn::make('MW')->number('0991234567')->normalize());
    }

    public function testNormalizeNationalFormatMalawi(): void
    {
        $this->assertSame('+265991234567', Msisdn::make('MW')->number('265991234567')->normalize());
    }

    public function testNormalizeInternationalFormatMalawi(): void
    {
        $this->assertSame('+265991234567', Msisdn::make('MW')->number('+265991234567')->normalize());
    }

    public function testNormalizeStripsWhitespaceAndDashes(): void
    {
        $this->assertSame('+265991234567', Msisdn::make('MW')->number('+265 99 123 45 67')->normalize());
        $this->assertSame('+265991234567', Msisdn::make('MW')->number('099-123-4567')->normalize());
    }

    public function testNormalizeThrowsOnNoNumberSet(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('No MSISDN number set');

        Msisdn::make('MW')->normalize();
    }

    public function testNormalizeThrowsOnInvalid(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Invalid Airtel MSISDN');

        Msisdn::make('MW')->number('099123')->normalize();
    }

    public function testValidateTrueForValidMalawi(): void
    {
        $this->assertTrue(Msisdn::make('MW')->number('+265991234567')->validate());
        $this->assertTrue(Msisdn::make('MW')->number('0991234567')->validate());
        $this->assertTrue(Msisdn::make('MW')->number('265991234567')->validate());
        $this->assertTrue(Msisdn::make('MW')->number('0771234567')->validate());
    }

    public function testValidateFalseForInvalid(): void
    {
        $this->assertFalse(Msisdn::make('MW')->number('099123')->validate());
        $this->assertFalse(Msisdn::make('MW')->number('')->validate());
        $this->assertFalse(Msisdn::make('MW')->number('not-a-number')->validate());
        $this->assertFalse(Msisdn::make('MW')->number(null === '' ? '' : '09912345678')->validate()); // wrong length
    }

    public function testValidateFalseForNonAirtelPrefix(): void
    {
        $this->assertFalse(Msisdn::make('MW')->number('0881234567')->validate());
    }

    public function testNormalizeKenya(): void
    {
        $this->assertSame('+254712345678', Msisdn::make('KE')->number('0712345678')->normalize());
    }

    public function testNormalizeNigeria(): void
    {
        $this->assertSame('+2348021234567', Msisdn::make('NG')->number('08021234567')->normalize());
    }

    public function testNormalizeIndia(): void
    {
        $this->assertSame('+919876543210', Msisdn::make('IN')->number('9876543210')->normalize());
    }

    public function testNormalizeTanzania(): void
    {
        $this->assertSame('+255781234567', Msisdn::make('TZ')->number('0781234567')->normalize());
    }

    public function testNormalizeUganda(): void
    {
        $this->assertSame('+256751234567', Msisdn::make('UG')->number('0751234567')->normalize());
    }

    public function testNormalizeZambia(): void
    {
        $this->assertSame('+260971234567', Msisdn::make('ZM')->number('0971234567')->normalize());
    }

    public function testNormalizeRwanda(): void
    {
        $this->assertSame('+250781234567', Msisdn::make('RW')->number('0781234567')->normalize());
    }

    public function testNormalizeDRC(): void
    {
        $this->assertSame('+243812345678', Msisdn::make('CD')->number('0812345678')->normalize());
    }

    public function testNormalizeCongoRepublic(): void
    {
        $this->assertSame('+24201234567', Msisdn::make('CG')->number('001234567')->normalize());
    }

    public function testNormalizeGabon(): void
    {
        $this->assertSame('+241061234567', Msisdn::make('GA')->number('0061234567')->normalize());
    }

    public function testNormalizeChad(): void
    {
        $this->assertSame('+235661234567', Msisdn::make('TD')->number('0661234567')->normalize());
    }

    public function testNormalizeNiger(): void
    {
        $this->assertSame('+22781234567', Msisdn::make('NE')->number('081234567')->normalize());
    }

    public function testNormalizeMadagascar(): void
    {
        $this->assertSame('+261331234567', Msisdn::make('MG')->number('0331234567')->normalize());
    }

    public function testNormalizeSeychelles(): void
    {
        $this->assertSame('+2482512345', Msisdn::make('SC')->number('02512345')->normalize());
    }

    public function testToLocal(): void
    {
        $this->assertSame('0991234567', Msisdn::make('MW')->number('+265991234567')->toLocal());
        $this->assertSame('0991234567', Msisdn::make('MW')->number('265991234567')->toLocal());
    }

    public function testToNational(): void
    {
        $this->assertSame('991234567', Msisdn::make('MW')->number('+265991234567')->toNational());
        $this->assertSame('991234567', Msisdn::make('MW')->number('0991234567')->toNational());
    }

    public function testToLocalThrowsOnInvalid(): void
    {
        $this->expectException(AirtelServiceException::class);
        Msisdn::make('MW')->number('099123')->toLocal();
    }

    public function testToNationalThrowsOnInvalid(): void
    {
        $this->expectException(AirtelServiceException::class);
        Msisdn::make('MW')->number('099123')->toNational();
    }

    public function testGetCountryMetadata(): void
    {
        $msisdn = Msisdn::make('KE');
        $this->assertSame('KE', $msisdn->getCountry());
        $this->assertSame('Kenya', $msisdn->getCountryName());
        $this->assertSame('+254', $msisdn->getDialingCode());
        $this->assertSame('East Africa', $msisdn->getRegion());
    }

    public function testSupportedCountries(): void
    {
        $countries = Msisdn::supportedCountries();
        $this->assertIsArray($countries);
        $this->assertContains('MW', $countries);
        $this->assertContains('KE', $countries);
        $this->assertContains('IN', $countries);
        $this->assertContains('NG', $countries);
        $this->assertSame(15, count($countries));
    }

    public function testCountriesReturnsMetadata(): void
    {
        $countries = Msisdn::countries();
        $this->assertArrayHasKey('MW', $countries);
        $this->assertSame('Malawi', $countries['MW']['name']);
        $this->assertSame('+265', $countries['MW']['dialingCode']);
        $this->assertContains('99', $countries['MW']['prefixes']);
        $this->assertSame('East Africa', $countries['MW']['region']);
    }

    public function testNormalizeWithDefaultStatic(): void
    {
        $this->assertSame('+265991234567', Msisdn::normalizeWithDefault('0991234567'));
    }

    public function testValidateWithDefaultStatic(): void
    {
        $this->assertTrue(Msisdn::validateWithDefault('0991234567'));
        $this->assertFalse(Msisdn::validateWithDefault('099123'));
    }

    public function testIsAirtelWithDefaultStatic(): void
    {
        $this->assertTrue(Msisdn::isAirtelWithDefault('+265991234567'));
        $this->assertFalse(Msisdn::isAirtelWithDefault('0881234567'));
    }

    public function testNormalizeForStatic(): void
    {
        $this->assertSame('+254712345678', Msisdn::normalizeFor('KE', '0712345678'));
        $this->assertSame('+2348021234567', Msisdn::normalizeFor('NG', '08021234567'));
    }

    public function testValidateForStatic(): void
    {
        $this->assertTrue(Msisdn::validateFor('KE', '0712345678'));
        $this->assertFalse(Msisdn::validateFor('MW', '0712345678')); // Kenyan prefix not valid in Malawi
    }

    public function testIsAirtelAlias(): void
    {
        $this->assertTrue(Msisdn::make('MW')->number('0991234567')->isAirtel());
        $this->assertFalse(Msisdn::make('MW')->number('0881234567')->isAirtel());
    }
}
