<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use PHPUnit\Framework\TestCase;

class MsisdnTest extends TestCase
{
    public function testNormalizeInternationalFormat(): void
    {
        $this->assertSame('+265991234567', Msisdn::normalize('+265991234567'));
    }

    public function testNormalizeNationalFormat(): void
    {
        $this->assertSame('+265991234567', Msisdn::normalize('265991234567'));
    }

    public function testNormalizeLocalFormat(): void
    {
        $this->assertSame('+265991234567', Msisdn::normalize('0991234567'));
    }

    public function testNormalizeStripsWhitespaceAndDashes(): void
    {
        $this->assertSame('+265991234567', Msisdn::normalize('+265 99 123 45 67'));
        $this->assertSame('+265991234567', Msisdn::normalize('099-123-4567'));
    }

    public function testNormalizeThrowsOnInvalid(): void
    {
        $this->expectException(AirtelServiceException::class);

        Msisdn::normalize('099123');
    }

    public function testNormalizeThrowsOnNonAirtelPrefix(): void
    {
        $this->expectException(AirtelServiceException::class);

        Msisdn::normalize('0881234567');
    }

    public function testValidateReturnsTrueForValid(): void
    {
        $this->assertTrue(Msisdn::validate('+265991234567'));
        $this->assertTrue(Msisdn::validate('0991234567'));
        $this->assertTrue(Msisdn::validate('265991234567'));
    }

    public function testValidateReturnsFalseForInvalid(): void
    {
        $this->assertFalse(Msisdn::validate('099123'));
        $this->assertFalse(Msisdn::validate('0881234567'));
        $this->assertFalse(Msisdn::validate(''));
        $this->assertFalse(Msisdn::validate('not-a-number'));
    }

    public function testIsAirtelReturnsTrueForAirtelPrefixes(): void
    {
        $this->assertTrue(Msisdn::isAirtel('+265771234567'));
        $this->assertTrue(Msisdn::isAirtel('+265991234567'));
    }

    public function testIsAirtelReturnsFalseForNonAirtel(): void
    {
        $this->assertFalse(Msisdn::isAirtel('+265881234567'));
        $this->assertFalse(Msisdn::isAirtel('+2659912345678'));
        $this->assertFalse(Msisdn::isAirtel('+265111234567'));
    }

    public function testToLocal(): void
    {
        $this->assertSame('991234567', Msisdn::toLocal('+265991234567'));
        $this->assertSame('991234567', Msisdn::toLocal('265991234567'));
    }

    public function testToNational(): void
    {
        $this->assertSame('991234567', Msisdn::toNational('+265991234567'));
        $this->assertSame('991234567', Msisdn::toNational('0991234567'));
    }

    public function testToLocalThrowsOnInvalid(): void
    {
        $this->expectException(AirtelServiceException::class);

        Msisdn::toLocal('099123');
    }
}
