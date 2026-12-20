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
    /**
     * config
     *
     * @var Config
     */
    private Config $config;
    /**
     * cache
     *
     * @var CacheManager
     */
    private CacheManager $cache;

    /**
     * __construct
     *
     * @param Container $container
     * @param ?CacheManager $cache
     * @return void
     */
    public function __construct(private readonly Container $container, ?CacheManager $cache = null)
    {
        $this->config = new Config($container);
        $this->cache = $cache ?? $container->resolve(CacheManager::class);

        if ($this->config->autoAuthorise()) {
            $this->authorize(true);
        }
    }

    /**
     * authorize
     *
     * @param bool $toSession
     * @return Authorize
     */
    public function authorize(bool $toSession = false): Authorize 
    {
        return new Authorize($this->config, $this->cache, $toSession);
    }

    /**
     * notify
     *
     * @param string $partnerCode
     * @param string $customerMsisdn
     * @param mixed $message
     * @return array
     */
    public static function notify(string $partnerCode, string $customerMsisdn, $message): array
    {
        return Notifier::notify($partnerCode, $customerMsisdn, $message);
    }

    /**
     * inquireKYC
     *
     * @param string $msisdn
     * @return array
     */
    public static function inquireKYC(string $msisdn): array 
    {
        return AirtelKYC::inquire($msisdn);
    }

    
}