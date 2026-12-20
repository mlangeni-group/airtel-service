<?php

namespace Mlangeni\Machinjiri\Services\Airtel\Notification;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Notifier
{
    /**
     * notify
     *
     * @param string $partnerCode
     * @param string $customerMsisdn
     * @param array $message
     * @return array
     */
    private const NOTIFICATION_URL = '/arch-in/web/callback/loans/notify/';

    /**
     * notify
     *
     * @param string $partnerCode
     * @param string $customerMsisdn
     * @param array $message
     * @return array
     * @throws AirtelServiceException
     */
    public static function notify(string $partnerCode, string $customerMsisdn, array $message): array
    {
        $response = Request::make(self::NOTIFICATION_URL . $partnerCode, 'POST', [
            'partnerCode'       => $partnerCode,
            'customerMsisdn'    => $customerMsisdn,
            'message'           => $message
        ], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->getRaw();
        }

        throw new AirtelServiceException('Unable to send notification to ' . $customerMsisdn);
    }
}