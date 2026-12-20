<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\Exceptions;

use PHPUnit\Framework\TestCase;
use Mlangeni\Machinjiri\Core\Exceptions\MachinjiriException;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class AirtelServiceExceptionTest extends TestCase
{
    public function testAirtelServiceExceptionExtendsMachinjiriException(): void
    {
        $this->assertTrue(is_subclass_of(AirtelServiceException::class, MachinjiriException::class));
    }

    public function testAirtelServiceExceptionIsThrowable(): void
    {
        $exception = new AirtelServiceException('Test error');

        $this->assertInstanceOf(\Throwable::class, $exception);
        $this->assertSame('Test error', $exception->getMessage());
    }

    public function testAirtelServiceExceptionCanBeThrownAndCaught(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Test error');

        throw new AirtelServiceException('Test error');
    }
}
