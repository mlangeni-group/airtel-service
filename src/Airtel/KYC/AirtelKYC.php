<?php

namespace Mlangeni\Machinjiri\Services\Airtel\KYC;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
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
        $response = Request::make(self::KYC_URL . $msisdn, 'POST', [], []);
        if ($response->getStatusCode() == 200) {
            return $response->getRaw();
        }
        
        throw new AirtelServiceException('Failed to inquire Customer KYC');
    }
}