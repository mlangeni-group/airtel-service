<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Collections
{
    private const COLLECTIONS_URL = '/merchant/v1/payments/';
    private const REFUND_URL = '/standard/v1/payments/refund';
    private const ENQUIRY_URL = '/standard/v1/payments/';

    /**
     * ussdPush
     *
     * @param string $msisdn
     * @param int $amount
     * @param ?string $currency
     * @param ?string $country
     * @return array
     */
    public static function ussdPush(string $msisdn, int $amount, ?string $currency = null, ?string $country = null): array 
    {
        $service    = new static();
        $reference  = Reference::generate(); 
        $response   = Request::make(self::COLLECTIONS_URL, 'POST', [
            'reference'     => $reference,
            'subscriber'    => [
                'country'   => $country ?? 'MW',
                'currency'  => $currency ?? 'MWK',
                'msisdn'    => Msisdn::fromConfig()->number($msisdn)->toLocal()
            ],
            'transaction'   => [
                'amount'    => $amount,
                'id'        => $reference,
                'country'   => $country ?? 'MW',
                'currency'  => $currency ?? 'MWK',
            ]
        ], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * refund
     *
     * @param string $transactionId
     * @return array
     */
    public static function refund(string $transactionId): array 
    {
        $service = new static();
        $response   = Request::make(self::REFUND_URL, 'POST', [
            'transaction'   => [
                'airtel_money_id'    => $transactionId,
            ]
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * enquire
     *
     * @param string $transactionId
     * @return array
     */
    public static function enquire(string $transactionId): array 
    {
        $service = new static();
        $response   = Request::make(self::ENQUIRY_URL . $transactionId, 'GET', [], [], true);
        
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }
}