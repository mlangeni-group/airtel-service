<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Remittance;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class RemittanceTest extends AirtelTestCase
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

    public function testCheckEligibilityThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        Remittance::checkEligibility('991234567', 5000);
    }

    public function testStatusThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        Remittance::status('EXT-TRANSACTION-ID', 'MW');
    }
}
