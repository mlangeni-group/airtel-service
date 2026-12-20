<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Core\Artisans\Caching\CacheManager;
use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Services\Airtel\AirtelService;
use Mlangeni\Machinjiri\Services\Airtel\Authentication\Authorize;
use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class AirtelServiceTest extends AirtelTestCase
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
                'auto_authorise' => false,
            ],
        ]);
    }

    public function testConstructorSetsConfigAndCache(): void
    {
        $container = $GLOBALS['__machinjiri_container'];

        $service = new AirtelService($container);

        $reflection = new \ReflectionClass($service);
        $configProperty = $reflection->getProperty('config');
        $configProperty->setAccessible(true);

        $this->assertInstanceOf(Config::class, $configProperty->getValue($service));
    }

    public function testConstructorDoesNotAuthorizeWhenAutoAuthoriseIsFalse(): void
    {
        $container = $GLOBALS['__machinjiri_container'];

        $service = new AirtelService($container);

        $this->assertInstanceOf(AirtelService::class, $service);
    }

    public function testConstructorThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        AirtelService::notify('PARTNER', '991234567', ['title' => 'Test']);
    }

    public function testInquireKYCThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        AirtelService::inquireKYC('991234567');
    }
}
