<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class BankToWallet
{
    private const BANK_TO_WALLET_ENDPOINT = '/bank-to-wallet/v1/payments/';

    private static array $addressTypes = ['MOBILE'];

    /**
     * payment
     *
     * @param string $msisdn
     * @param int $amount
     * @param string $addressType
     * @param string $note
     * @param array $context
     * @return array
     * @throws AirtelServiceException
     */
    public static function payment(string $msisdn, int $amount, string $addressType, string $note, array $context): array
    {
        $service    = new static();
        $response   = Request::make(self::BANK_TO_WALLET_ENDPOINT, 'POST', [
            'transaction'   => [
                'id'    =>  Reference::generate(),
                'amount'=>  $amount,
                'payee' => [
                    'address_type'  => self::validateAddressType($addressType),
                    'msisdn'        => Msisdn::fromConfig()->number($msisdn)->toLocal()
                ]
            ],
            'note'              =>   $note,
            'additional_info'   =>   $context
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
     * @throws AirtelServiceException
     */
    public static function enquire(string $transactionId): array 
    {
        $response   = Request::make(self::BANK_TO_WALLET_ENDPOINT . $transactionId, 'GET', [], [], true);

        $service    = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    private static function validateAddressType(string $type): string 
    {
        $type = strtoupper($type);
        if (in_array($type, self::$addressTypes)) return $type;
        throw new AirtelServiceException("Address type {$type} not supported");
    }
    
}