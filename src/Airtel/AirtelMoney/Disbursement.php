<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Disbursement
{
    private const DISBURSEMENTS_URL = ' /standard/v3/disbursements';

    /**
     * __construct
     *
     * @param Config $config
     * @return void
     */
    public function __construct(private Config $config) {}

    /**
     * disburse
     *
     * @param string $msisdn
     * @param int $amount
     * @param string $walletType
     * @param string $transactionType
     * @return array
     */
    public static function disburse(string $msisdn, int $amount, string $walletType, string $transactionType): array 
    {
        return new self($this->config)->initiate($msisdn, $amount, $walletType, $transactionType);
    }

    /**
     * initiate
     *
     * @param string $msisdn
     * @param int $amount
     * @param string $walletType
     * @param string $transactionType
     * @return array
     */
    private function initiate(string $msisdn, int $amount, string $walletType, string $transactionType): array 
    {
        $reference  = Reference::generate();
        $payload    = [
            'payee'         => [
                'msisdn' => $msisdn,
                'wallet_type' => $walletType
            ],
            'reference'     => $reference,
            'pin'           => Encryption::encrypt($this->config->getPin()),
            'transaction'   => [
                'amount'    => $amount,
                'id'        => $reference,
                'type'      => $transactionType
            ]
        ];

        $response = Request::make(self::DISBURSEMENTS_URL, 'POST', $payload, Encryption::buildSignedHeaders(json_encode($payload)), true);
        if ($response->getStatusCode() == 200) {
            return $response->getRaw();
        }

        throw new AirtelServiceException('Unable to complete transaction. Reference: ' . $reference);
    }

    /**
     * enquire
     *
     * @param string $transactionId
     * @return array
     */
    public static function enquire(string $transactionId): array 
    {
        $response = Request::make(self::DISBURSEMENTS_URL . DIRECTORY_SEPARATOR . $transactionId, 'GET', [], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->getRaw();
        }

        throw new AirtelServiceException('Unable to enquire transaction. TransId: ' . $transactionId);
    }

}