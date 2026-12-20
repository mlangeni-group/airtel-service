<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\Notification;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Notification\Notifier;

class NotifierTest extends AirtelTestCase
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

    public function testNotifyThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        Notifier::notify('PARTNER_CODE', '991234567', ['title' => 'Test']);
    }
}
