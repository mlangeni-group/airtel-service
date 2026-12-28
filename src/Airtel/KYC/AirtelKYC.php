<?php

namespace Mlangeni\Machinjiri\Services\Airtel\KYC;

use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class AirtelKYC
{
    /**
     * inquire
     *
     * @param string $msisdn
     * @return array
     */
    private const KYC_URL = '/standard/v1/users/';

    /**
     * inquire
     *
     * @param string $msisdn
     * @return array
     */
    public static function inquire(string $msisdn): array
    {
        $service = new static();
        
        $response = Request::make(self::KYC_URL . Msisdn::fromConfig()->number($msisdn)->toLocal(), 'POST', [], []);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        
        $response->handleFailure($service);
    }
}