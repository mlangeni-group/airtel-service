<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Disbursement
{
    private const DISBURSEMENTS_URL = '/standard/v3/disbursements';

    private Config $config;

    /**
     * __construct
     *
     * @param Config $config
     * @return void
     */
    public function __construct(?Config $config = null) { $this->config = $config ?? new Config(); }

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
        return (new self(new Config()))->initiate($msisdn, $amount, $walletType, $transactionType);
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
                'msisdn' => Msisdn::fromConfig()->number($msisdn)->toLocal(),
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

        $service = new static();
        $response = Request::make(self::DISBURSEMENTS_URL, 'POST', $payload, Encryption::buildSignedHeaders(json_encode($payload)), true);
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
        $response = Request::make(self::DISBURSEMENTS_URL . '/' . $transactionId, 'GET', [], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

}