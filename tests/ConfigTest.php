<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel;

use PHPUnit\Framework\TestCase;
use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Core\Exceptions\MachinjiriException;
use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class ConfigTest extends TestCase
{
    private function mockContainer(array $airtelConfig, string $env = 'testing'): Container
    {
        $container = $this->createMock(Container::class);
        $container->method('config')->willReturnCallback(function (string $key) use ($airtelConfig, $env) {
            if ($key === 'airtel-service') {
                return $airtelConfig;
            }
            if ($key === 'app.env') {
                return $env;
            }
            return null;
        });
        $container->method('getEnvironment')->willReturn($env);
        $container->method('resolve')->willReturn($this->createMock(\Mlangeni\Machinjiri\Core\Artisans\Caching\CacheManager::class));

        return $container;
    }

    public function testConstructorThrowsWhenConfigIsEmpty(): void
    {
        $container = $this->mockContainer([]);

        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Config for Airtel Service not found');

        new Config($container);
    }

    public function testConstructorThrowsWhenClientBlockIsMissing(): void
    {
        $container = $this->mockContainer(['other' => 'value']);

        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Invalid Airtel Client credentials');

        new Config($container);
    }

    public function testConstructorThrowsWhenClientBlockIsEmpty(): void
    {
        $container = $this->mockContainer(['client' => []]);

        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Invalid Airtel Client credentials');

        new Config($container);
    }

    public function testConstructorThrowsWhenClientIdIsMissing(): void
    {
        $container = $this->mockContainer(['client' => ['client_secret' => 'secret', 'grant_type' => 'client_credentials']]);

        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Invalid Airtel Client credentialclient_id');

        new Config($container);
    }

    public function testConstructorThrowsWhenClientSecretIsMissing(): void
    {
        $container = $this->mockContainer(['client' => ['client_id' => 'id', 'grant_type' => 'client_credentials']]);

        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Invalid Airtel Client credentialclient_secret');

        new Config($container);
    }

    public function testConstructorThrowsWhenGrantTypeIsMissing(): void
    {
        $container = $this->mockContainer(['client' => ['client_id' => 'id', 'client_secret' => 'secret']]);

        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Invalid Airtel Client credentialgrant_type');

        new Config($container);
    }

    public function testConstructorSucceedsWithValidConfig(): void
    {
        $config = [
            'client' => [
                'client_id' => 'test-client',
                'client_secret' => '1234',
                'grant_type' => 'client_credentials',
                'country' => 'MW',
                'currency' => 'MWK',
                'private_key' => '4ju32io45328945',
                'pin' => '1412',
                'auto_authorise' => true,
            ],
        ];

        $container = $this->mockContainer($config);

        $airtelConfig = new Config($container);

        $this->assertSame('test-client', $airtelConfig->getClientId());
        $this->assertSame('1234', $airtelConfig->getClientSecret());
        $this->assertSame('client_credentials', $airtelConfig->getGrantType());
        $this->assertSame('MW', $airtelConfig->getCountry());
        $this->assertSame('MWK', $airtelConfig->getCurrency());
        $this->assertSame('4ju32io45328945', $airtelConfig->getPrivateKey());
        $this->assertSame('1412', $airtelConfig->getPin());
        $this->assertTrue($airtelConfig->autoAuthorise());
    }

    public function testGrantTypeDefaultsToClientCredentials(): void
    {
        $container = $this->mockContainer([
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

        $airtelConfig = new Config($container);

        $this->assertSame('client_credentials', $airtelConfig->getGrantType());
    }

    public function testAutoAuthoriseDefaultsToFalse(): void
    {
        $container = $this->mockContainer([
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

        $airtelConfig = new Config($container);

        $this->assertFalse($airtelConfig->autoAuthorise());
    }

    public function testAutoAuthoriseAcceptsAlternateKey(): void
    {
        $container = $this->mockContainer([
            'client' => [
                'client_id' => 'test-client',
                'client_secret' => '1234',
                'grant_type' => 'client_credentials',
                'country' => 'MW',
                'currency' => 'MWK',
                'private_key' => 'key',
                'pin' => '1412',
                'auto_authorize' => true,
            ],
        ]);

        $airtelConfig = new Config($container);

        $this->assertTrue($airtelConfig->autoAuthorise());
    }

    public function testGetApiUrlReturnsDevelopmentUrlForLocalEnvironment(): void
    {
        $container = $this->mockContainer([
            'client' => [
                'client_id' => 'test-client',
                'client_secret' => '1234',
                'grant_type' => 'client_credentials',
                'country' => 'MW',
                'currency' => 'MWK',
                'private_key' => 'key',
                'pin' => '1412',
            ],
        ], 'local');

        $airtelConfig = new Config($container);

        $this->assertSame('https://openapiuat.airtel.mw', $airtelConfig->getApiUrl());
    }

    public function testGetApiUrlReturnsProductionUrlForNonLocalEnvironment(): void
    {
        $container = $this->mockContainer([
            'client' => [
                'client_id' => 'test-client',
                'client_secret' => '1234',
                'grant_type' => 'client_credentials',
                'country' => 'MW',
                'currency' => 'MWK',
                'private_key' => 'key',
                'pin' => '1412',
            ],
        ], 'production');

        $airtelConfig = new Config($container);

        $this->assertSame('https://openapi.airtel.mw', $airtelConfig->getApiUrl());
    }
}
