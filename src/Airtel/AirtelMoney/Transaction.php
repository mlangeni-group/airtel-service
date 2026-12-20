<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Transaction
{
    /**
     * summary
     *
     * @return array
     */
    private const TRANSACTIONS_URL = '/merchant/v1/transactions';

    /**
     * summary
     *
     * @return array
     */
    public static function summary(): array 
    {
        $response       =   Request::make(self::TRANSACTIONS_URL, 'GET', [], []);

        if ($response->getStatusCode() == 200) {
            return $response->getRaw();
        }

        throw new AirtelServiceException('Unable to fetch AirtelMoney Transaction Summary');
    }
}