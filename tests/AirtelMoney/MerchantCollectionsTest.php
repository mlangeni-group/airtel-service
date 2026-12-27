<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\MerchantCollections;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class MerchantCollectionsTest extends AirtelTestCase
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

    public function testRegisterThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        MerchantCollections::register('REL-123', 'Merchant Name', '991234567');
    }

    public function testFetchThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        MerchantCollections::fetch();
    }

    public function testEnquireThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        MerchantCollections::enquire('TX123456789');
    }

    public function testTransferThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        MerchantCollections::transfer(5000, 'REL-123', '991234567', 'TXN-REF-001', []);
    }

    public function testRefundThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        MerchantCollections::refund('TX123456789');
    }
}
