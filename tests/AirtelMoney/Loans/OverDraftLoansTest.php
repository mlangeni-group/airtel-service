<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney\Loans;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\OverDraftLoans;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class OverDraftLoansTest extends AirtelTestCase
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

    public function testApplyThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        OverDraftLoans::apply([]);
    }

    public function testRepaymentThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        OverDraftLoans::repayment([]);
    }

    public function testUserKycThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        OverDraftLoans::userKYC('991234567');
    }

    public function testEnquireThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        OverDraftLoans::enquire('TXN-ID', 'LOAN-ID');
    }

    public function testNotifyThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        OverDraftLoans::notify('991234567', ['message' => 'hello']);
    }
}
