<?php 

namespace Mlangeni\Machinjiri\Services\Airtel\Encryption;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Request;
use phpseclib3\Crypt\RSA;
use phpseclib3\Crypt\PublicKeyLoader;

class Encryption
{
    private const PUBLIC_KEY = "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQCkq3XbDI1s8Lu7SpUBP+bqOs/MC6PKWz6n/0UkqTiOZqKqaoZClI3BUDTrSIJsrN1Qx7ivBzsaAYfsB0CygSSWay4iyUcnMVEDrNVOJwtWvHxpyWJC5RfKBrweW9b8klFa/CfKRtkK730apy0Kxjg+7fF0tB4O3Ic9Gxuv4pFkbQIDAQAB";
    private const ENCRYPTION_URL = "/v1/rsa/encryption-keys";

    private const ALGORITHM = 'sha256';

    /**
     * request
     *
     * @return array|null
     */
    public static function request(): array|null
    {
        $response = Request::make(self::ENCRYPTION_URL, 'POST', [], [], true);
        $data = null;
        if ($response->getStatusCode() == 200) {
            $data = $response->getRaw();
        }
        return $data;
    }

    /**
     * getKey
     *
     * @return string|null
     */
    public static function getKey(): string|null
    {
        $data = self::request();
        if ($data !== null) {
            return $data['data']['key'];
        }
        return null;
    }

    /**
     * encrypt
     *
     * @param array $data
     * @return string
     */
    public static function encrypt(mixed $data): string
    {
        $data = (is_array($data)) ? $data : [$data];
        return base64_encode(hash_hmac(self::ALGORITHM, json_encode($data), self::getKey(), true));
    }

    /**
     * buildSignedHeaders
     *
     * @param string $payloadJson
     * @return array
     */
    public static function buildSignedHeaders(string $payloadJson): array
    {
        $aesKey = random_bytes(32); // 256 bits
        $iv     = random_bytes(16); // 128 bits

        $aesKeyB64 = base64_encode($aesKey);
        $ivB64     = base64_encode($iv);

        $encryptedPayload = openssl_encrypt(
            $payloadJson,
            'aes-256-cbc',
            $aesKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        if ($encryptedPayload === false) {
            throw new AirtelServiceException('AES encryption failed: ' . openssl_error_string());
        }
        $xSignature = base64_encode($encryptedPayload);
        $keyIv = $aesKeyB64 . ':' . $ivB64;

        $pem = "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(self::PUBLIC_KEY, 64, "\n")
            . "-----END PUBLIC KEY-----\n";

        $publicKey = PublicKeyLoader::load($pem);

        // PKCS1 padding (matches the example in the docs — RSA/ECB/PKCS1Padding)
        $publicKey = $publicKey->withPadding(RSA::ENCRYPTION_PKCS1);

        $encryptedKeyIv = $publicKey->encrypt($keyIv);
        if ($encryptedKeyIv === false) {
            throw new AirtelServiceException('RSA encryption failed');
        }
        $xKey = base64_encode($encryptedKeyIv);

        return [
            'x-key'       => $xKey,
            'x-signature' => $xSignature,
        ];
    }

}