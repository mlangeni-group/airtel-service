<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel;

use Mlangeni\Machinjiri\Core\Artisans\Logging\Logger;
use Mlangeni\Machinjiri\Core\Artisans\Events\EventListener;
use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Core\Http\HttpRequest;
use PHPUnit\Framework\TestCase;

abstract class AirtelTestCase extends TestCase
{
    protected function setContainer(array $airtelConfig, string $env = 'testing'): void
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
        $container->method('make')->willReturnCallback(function (string $abstract) {
            return $this->resolveMock($abstract);
        });
        $container->method('resolve')->willReturnCallback(function (string $abstract) {
            return $this->resolveMock($abstract);
        });

        $GLOBALS['__machinjiri_container'] = $container;

        // Prime app() cache so subsequent calls return this container
        app();
    }

    private function resolveMock(string $abstract): mixed
    {
        $cacheManager = \Mlangeni\Machinjiri\Core\Artisans\Caching\CacheManager::class;

        if ($abstract === $cacheManager) {
            return $this->createMock($cacheManager);
        }

        if ($abstract === HttpRequest::class) {
            $httpRequest = $this->createMock(HttpRequest::class);
            $httpRequest->method('getServerParam')->willReturn([]);

            return $httpRequest;
        }

        if ($abstract === Logger::class) {
            return $this->createMock(Logger::class);
        }

        if ($abstract === EventListener::class) {
            return $this->createMock(EventListener::class);
        }

        return null;
    }

    protected function clearContainer(): void
    {
        // Intentionally no-op: app() caches its container statically on first call.
        // Unsetting $GLOBALS would break subsequent tests that depend on app().
    }
}
