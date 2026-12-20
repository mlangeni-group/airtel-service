<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\KYC;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\KYC\AirtelKYC;

class AirtelKYCTest extends AirtelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setContainer([
            'client' => [
                'client_id' => 'test-client',
                'client_secret' => '1234',
                'grant_type' => 'client_credentials',
                'country' => 'MW',
                'currency' => 'MWK',
                'private_key' => 'key',
                'pin' => '1412',
            ],
        ]);
    }

    public function testInquireThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        AirtelKYC::inquire('991234567');
    }
}
