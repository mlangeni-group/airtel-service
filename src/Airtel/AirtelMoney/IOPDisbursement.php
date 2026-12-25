<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney;

use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Reference;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class IOPDisbursement
{
    private const INSTITUTION_ENQUIRY_ENDPOINT = '/interops/v1/institutions/';
    private const USER_ENQUIRY_ENDPOINT = '/interops/v1/user-info/';
    private const PAYMENTS_ENDPOINT = '/interops/v1/payments/';

    private const CATEGORY_BANK = 'BANK';
    private const CATEGORY_MNO = 'MNO';
    private const CATEGORY_MERCHANT = 'MERCHANT';
    private const CATEGORY_PSB = 'PSB';

    private static array $identifierTypes = ['BUSINESS', 'MSISDN'];

    private Config $config;

    public function __construct(?Config $config = null) { $this->config = $config ?? new Config(); }

    private Config $config;

    public function __construct(?Config $config = null) { $this->config = $config ?? new Config(); }

    public static function enquireInstitution(string $category = self::CATEGORY_MNO): array 
    {
        $service    =   new static();
        $response   =   Request::make(self::INSTITUTION_ENQUIRY_ENDPOINT, 'POST', [
            'institute_category'    =>  self::validateCategory($category)
        ], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);

    }

    private static function validateCategory(string $category): string|null 
    {
        $category = strtoupper($category);
        if (($category == self::CATEGORY_BANK
        || $category == self::CATEGORY_MERCHANT
        || $category == self::CATEGORY_MNO
        || $category == self::CATEGORY_PSB)) return $category;

        throw new AirtelServiceException("Unknown Institution category '{$category}' supplied for this operation");
    }

    public static function enquireUser(string $identifierType, string $identifierValue, string $institutionCode, string $instituteCategory = self::CATEGORY_MNO, array $context = []): array 
    {
        $identifierType  = self::validateIdentifierType($identifierType);

        $service    =   new static();
        $response   =   Request::make(self::USER_ENQUIRY_ENDPOINT, 'POST', [
            'payee'    =>  [
                'identifier_type'   => $identifierType,
                'identifier_value'  => $identifierValue,
                'institute_category'=> self::validateCategory($instituteCategory),
                'institution_code'  => $institutionCode
            ],
            'additional_info'       => $context
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);

    }

    public static function pay(int $amount, string $identifierType, string $identifierValue, string $institutionCode, string $instituteCategory = self::CATEGORY_MNO, string $currency = 'MWK'): array 
    {
        $identifierType  = strtoupper($identifierType);

        $service    =   new static();
        $response   =   Request::make(self::PAYMENTS_ENDPOINT, 'POST', [
            'payee'    =>  [
                'identifier_type'   => $identifierType,
                'identifier_value'  => $identifierValue,
                'institute_category'=> self::validateCategory(instituteCategory),
                'institution_code'  => $institutionCode,
                'currency'          => $currency
            ],
            'transaction'   => [
                'id'        => Reference::generate(),
                'amount'    => $amount,
                'reference' => Reference::generate(),
            ],
            'pin'   => Encryption::encrypt((new Config())->getPin()),
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);

    }

    private static function validateIdentifierType(string $type): string 
    {
        $identifierType  = strtoupper($type);
        if (!in_array($identifierType, self::$identifierTypes)) throw new AirtelServiceException("Invalid identifier type {$identifierType}");
        return $identifierType;
    }

    public static function getTransaction(string $transactionId): array 
    {
        $response   =   Request::make(self::PAYMENTS_ENDPOINT . $transactionId, 'GET', [], [], true);

        $service    =  new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }


}