<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class CashOut
{
    private const CASHOUT_URL = '/standard/v1/cashout/';
    private const ENQUIRY_URL = '/standard/v1/payments/';

    private Config $config;

    public function __construct(?Config $config = null) { $this->config = $config ?? new Config(); }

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
        $response   = Request::make(self::CASHOUT_URL, 'POST', [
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
        $response   = Request::make(self::CASHOUT_URL . $transId, 'GET', [], [], true);
        $service = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);

    }
}