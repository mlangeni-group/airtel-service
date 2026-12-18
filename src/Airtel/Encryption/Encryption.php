<?php 

namespace Mlangeni\Machinjiri\Services\Airtel\Encryption;

use Mlangeni\Machinjiri\Services\Airtel\Request;

class Encryption
{
    private const PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQCkq3XbDI1s8Lu7SpUBP+bqOs/MC6PKWz6n/0UkqTiOZqKqaoZClI3BUDTrSIJsrN1Qx7ivBzsaAYfsB0CygSSWay4iyUcnMVEDrNVOJwtWvHxpyWJC5RfKBrweW9b8klFa/CfKRtkK730apy0Kxjg+7fF0tB4O3Ic9Gxuv4pFkbQIDAQAB";
    private const ENCRYPTION_URL = "/v1/rsa/encryption-keys";

    private const ALGORITHM = 'sha256';

    public static function request(): array|null
    {
        $response = Request::make(self::ENCRYPTION_URL, 'POST', [], [], true);
        $data = null;
        if ($response->getStatusCode() == 200) {
            $data = $response->getRaw();
        }
        return $data;
    }

    public static function getKey(): string|null
    {
        $data = self::request();
        if ($data !== null) {
            return $data['data']['key'];
        }
        return null;
    }

    public static function encrypt(array $data): string
    {
        return base64_encode(hash_hmac(self::ALGORITHM, json_encode($data), self::getKey(), true));
    }

}