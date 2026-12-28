<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class CashIn
{
    private const CASHIN_URL = '/standard/v1/cashin/';
    private const ENQUIRY_URL = '/standard/v1/payments/';

    /**
     * payment
     *
     * @param string $msisdn
     * @param int $amount
     * @param array $context
     * @return array
     */
    public static function payment(string $msisdn, int $amount, array $context): array
    {
        $service    = new static();
        $reference  = Reference::generate();
        $response   = Request::make(self::CASHIN_URL, 'POST', [
            'subscriber'    =>  [
                'msisdn'    =>  Msisdn::fromConfig()->number($msisdn)->toLocal(),
            ],
            'transaction'   => [
                'amount'    => $amount,
                'id'        => $reference,
            ],
            'additional_info'   =>  $context,
            'reference'     =>  $reference,
            'pin'           =>  Encryption::encrypt((new Config())->getPin())
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * status
     *
     * @param string $transId
     * @return array
     */
    public static function status(string $transId): array
    {
        $service    = new static();
        $response   = Request::make(self::ENQUIRY_URL . $transId, 'GET', [], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);

    }
}