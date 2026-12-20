<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Collections;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class CollectionsTest extends AirtelTestCase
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

    public function testUssdPushThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        Collections::ussdPush('991234567', 5000);
    }

    public function testRefundThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        Collections::refund('TX123456789');
    }

    public function testEnquireThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        Collections::enquire('TX123456789');
    }
}
