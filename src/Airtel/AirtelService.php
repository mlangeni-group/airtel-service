<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Artisans\Caching\CacheManager;
use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Services\Airtel\Authentication\Authorize;
use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\KYC\AirtelKYC;
use Mlangeni\Machinjiri\Services\Airtel\Notification\Notifier;

class AirtelService
{
    private Config $config;
    private CacheManager $cache;

    public function __construct(private readonly Container $container, ?CacheManager $cache = null)
    {
        $this->config = new Config($container);
        $this->cache = $cache ?? $container->resolve(CacheManager::class);

        if ($this->config->autoAuthorise()) {
            $this->authorize(true);
        }
    }

    public static function authorize(bool $toSession = false): Authorize 
    {
        return new Authorize($this->config, $this->cache, $toSession);
    }

    public static function notify(string $partnerCode, string $customerMsisdn, $message): array
    {
        return Notifier::notify($partnerCode, $customerMsisdn, $message);
    }

    public static function inquireKYC(string $msisdn): array 
    {
        return AirtelKYC::inquire($msisdn);
    }

    
}