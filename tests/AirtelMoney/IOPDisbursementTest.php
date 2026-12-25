<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\IOPDisbursement;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class IOPDisbursementTest extends AirtelTestCase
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

    public function testEnquireInstitutionThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        IOPDisbursement::enquireInstitution('MNO');
    }

    public function testEnquireUserThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        IOPDisbursement::enquireUser('MSISDN', '991234567', 'INST-CODE', 'MNO', []);
    }

    public function testPayThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        IOPDisbursement::pay(5000, 'MSISDN', '991234567', 'INST-CODE', 'MNO', 'MWK');
    }

    public function testGetTransactionThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        IOPDisbursement::getTransaction('TX123456789');
    }

    public function testEnquireInstitutionRejectsUnknownCategory(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Unknown Institution category');

        $reflection = new \ReflectionClass(IOPDisbursement::class);
        $method = $reflection->getMethod('validateCategory');
        $method->setAccessible(true);
        $method->invoke(null, 'INVALID');
    }

    public function testEnquireUserRejectsInvalidIdentifierType(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Invalid identifier type');

        $reflection = new \ReflectionClass(IOPDisbursement::class);
        $method = $reflection->getMethod('validateIdentifierType');
        $method->setAccessible(true);
        $method->invoke(null, 'EMAIL');
    }
}
