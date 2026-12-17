<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Services\Airtel\Authentication\Authorize;
use Mlangeni\Machinjiri\Services\Airtel\Config;
// use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class AirtelService
{
    private Config $config;

    public function __construct(private readonly Container $container)
    {
        $this->config = new Config($container);
    }

    public function authorize(bool $toSession = false): Authorize 
    {
        return new Authorize($this->config, $toSession);
    }

    
}