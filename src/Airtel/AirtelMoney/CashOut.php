<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class CashOut
{
    private const CASHOUT_URL = '/standard/v1/cashout/';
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
        $reference  = Reference::generate();
        $response   = Request::make(self::CASHOUT_URL, 'POST', [
            'subscriber'    =>  [
                'msisdn'    =>  $msisdn,
            ],
            'transaction'   => [
                'amount'    => $amount,
                'id'        => $reference,
            ],
            'additional_info'   =>  $context,
            'reference'     =>  $reference,
            'pin'           =>  Encryption::encrypt($this->config->getPin())
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->getRaw();
        }

        throw new AirtelServiceException("Unable to complete cashout payment to: {$msisdn} of amount {$amount}. Reference: {$reference}");
    }

    /**
     * status
     *
     * @param string $transId
     * @return array
     */
    public static function status(string $transId): array
    {
        $response   = Request::make(self::CASHOUT_URL . $transId, 'GET', [], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->getRaw();
        }

        throw new AirtelServiceException("Unable to fetch transaction status: {$transId}");

    }
}