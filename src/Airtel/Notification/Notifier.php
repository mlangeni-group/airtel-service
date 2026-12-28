<?php

namespace Mlangeni\Machinjiri\Services\Airtel\Notification;

use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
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
     */
    public static function notify(string $partnerCode, string $customerMsisdn, array $message): array
    {
        $service = new static();
        $response = Request::make(self::NOTIFICATION_URL . $partnerCode, 'POST', [
            'partnerCode'       => $partnerCode,
            'customerMsisdn'    => Msisdn::fromConfig()->number($customerMsisdn)->toLocal(),
            'message'           => $message
        ], [], true);

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }

        $response->handleFailure($service);
    }
}