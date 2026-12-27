<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\BankToWallet;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class BankToWalletTest extends AirtelTestCase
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

    public function testPaymentThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        BankToWallet::payment('991234567', 5000, 'MOBILE', 'top-up', []);
    }

    public function testEnquireThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        BankToWallet::enquire('TX123456789');
    }
}
