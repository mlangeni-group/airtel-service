<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class MerchantCollections
{
    private const REGISTRATION_ENDPOINT = '/merchant-collection/v1/merchant';
    private const FETCH_MERCHANT_ENDPOINT = '/merchant-collection/v1/fetch';
    private const MERCHANT_PAYMENT_ENDPOINT = '/merchant-collection/v1/payments';
    private const ENQUIRY_ENDPOINT = '/merchant-collection/v1/payments/';
    private const REFUND_ENDPOINT = '/merchant-collection/v1/payments/refund';

    /**
     * register
     *
     * @param string $relationshipId
     * @param string $name
     * @param string $msisdn
     * @return array
     * @throws AirtelServiceException
     */
    public static function register (string $relationshipId, string $name, string $msisdn): array
    {
        $response = Request::make(self::REGISTRATION_ENDPOINT, 'POST', [
            'relationship_id'   => $relationshipId,
            'name'              => $name,
            'account_details'   => [
                'msisdn'    => Msisdn::fromConfig()->number($msisdn)->toLocal()
            ]
        ], [], true);

        $service = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * fetch
     *
     * @return array
     * @throws AirtelServiceException
     */
    public static function fetch (): array
    {
        $response = Request::make(self::FETCH_MERCHANT_ENDPOINT, 'GET', [], [], true);

        $service = new static();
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
    public static function enquire (string $transactionId): array
    {
        $response = Request::make(self::ENQUIRY_ENDPOINT . $transactionId, 'GET', [], [], true);

        $service = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * transfer
     *
     * @param int $amount
     * @param string $relationshipId
     * @param string $msisdn
     * @param ?string $reference
     * @param array $context
     * @return array
     * @throws AirtelServiceException
     */
    public static function transfer(int $amount, string $relationshipId, string $msisdn, ?string $reference = null, array $context): array
    {
        $response = Request::make(self::MERCHANT_PAYMENT_ENDPOINT, 'POST', [
            'payee'     =>  [
                'relationship_id'   => $relationshipId
            ],
            'payer'     =>  [
                'msisdn'    =>  Msisdn::fromConfig()->number($msisdn)->toLocal()
            ],
            'transaction'   =>  [
                'id'        =>  Reference::generate(),
                'amount'    =>  $amount,
                'reference' =>  $reference ?? Reference::generate()
            ],
            'additional_info'   => $context
        ], [], true);

        $service = new static();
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
     * @throws AirtelServiceException
     */
    public static function refund(string $transactionId): array
    {
        $response = Request::make(self::REFUND_ENDPOINT, 'POST', [
            'transaction'   => [
                'id'    =>  $transactionId
            ]
        ], [], true);

        $service = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }
}