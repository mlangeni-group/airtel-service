<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Remittance
{
    private const REMITTANCE_URL = '/openapi/moneytransfer/v2/validate';
    private const REMITTANCE_TRANSFER = '/openapi/moneytransfer/v2/credit';
    private const REMITTANCE_STATUS = '/openapi/moneytransfer/v2/checkstatus';
    private const REFUND_URL = '/openapi/moneytransfer/v2/refund';

    private Config $config;

    /**
     * __construct
     *
     * @param ?Config $config
     * @return void
     */
    public function __construct(?Config $config = null) { $this->config = $config ?? new Config(); }

    /**
     * checkEligibility
     *
     * @param string $msisdn
     * @param int $amount
     * @param ?string $currency
     * @param ?string $country
     * @return array
     */
    public static function checkEligibility(string $msisdn, int $amount, ?string $currency = null, ?string $country = null): array 
    {
        $service = new static();
        $response       =   Request::make(self::REMITTANCE_URL, 'POST', [
            'amount'    => $amount,
            'msisdn'    => Msisdn::fromConfig()->number($msisdn)->toLocal(),
            'country'   => $country ?? 'MW',
            'currency'  => $currency ?? 'MWK'
        ], []);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * status
     *
     * @param string $externalTransId
     * @param string $country
     * @return array
     */
    public static function status(string $externalTransId, string $country = 'MW'): array 
    {
        $service = new static();
        $response       =   Request::make(self::REMITTANCE_STATUS, 'POST', [
            'country'    => $country,
            'extTRID'    => $externalTransId,
        ], []);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * transfer
     *
     * @param string $msisdn
     * @param int $amount
     * @param string $payerCountry
     * @param string $payerFirstname
     * @param string $payerLastname
     * @param string $country
     * @param string $currency
     * @return array
     */
    public static function transfer(string $msisdn, int $amount, string $payerCountry, string $payerFirstname, string $payerLastname, string $country = 'MW', string $currency = 'MWK'): array 
    {
        $service        =   new static();
        $reference      =   Reference::generate();
        $response       =   Request::make(self::REMITTANCE_TRANSFER, 'POST', [
            'amount'            => $amount,
            'country'           => $country,
            'currency'          => $currency,
            'extTRID'           => $reference,
            'msisdn'            => Msisdn::fromConfig()->country($country)->number($msisdn)->toLocal(),
            'payerCountry'      => $payerCountry,
            'payerFirstName'    => $payerFirstname,
            'payerLastName'     => $payerLastname,
            'pin'               => Encryption::encrypt((new Config())->getPin()),
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }

    /**
     * refund
     *
     * @param string $extTransId
     * @param string $country
     * @return array
     */
    public static function refund(string $extTransId, string $country): array 
    {
        $service        =   new static();
        $response       =   Request::make(self::REFUND_URL, 'POST', [
            'country'   => $country,
            'txnID'     => $extTransId,
            'pin'       => Encryption::encrypt((new Config())->getPin()),
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }
}