<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans;

use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class OverDraftLoans
{
    private const LOAN_APPLY_ENDPOINT = '/overdraft-loans/v1/callback/apply-loan';
    private const REPAYMENT_ENDPOINT = '/overdraft-loans/v1/callback/repayment';
    private const KYC_ENDPOINT = '/overdraft-loans/v1/user/kyc';
    private const ENQUIRY_ENDPOINT = '/overdraft-loans/v1/txn/enquiry';
    private const NOTIFICATION_ENDPOINT = '/overdraft-loans/v1/notify';

    private static array $loanStatuses = ['PROCESSED', 'QUEUED', 'REJECTED'];

    public static function apply(LoanBuilder|array $loan): array 
    {
        if ($loan instanceof LoanBuilder) {
            $loan = $loan->buildForApplication();
        }

        $service  = new static();
        $response = Request::make(self::LOAN_APPLY_ENDPOINT, 'POST', $loan, [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        $response->handleFailure($service);
    }

    public static function repayment(LoanBuilder|array $loan): array 
    {
        if ($loan instanceof LoanBuilder) {
            $loan = $loan->buildForRepayment();
        }

        $service  = new static();
        $response = Request::make(self::REPAYMENT_ENDPOINT, 'POST', $loan, [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        $response->handleFailure($service);
    }

    public static function userKYC(string $msisdn): array 
    {
        $service  = new static();
        $msisdn   = Msisdn::fromConfig()->number($msisdn)->toLocal();
        $response = Request::make(self::KYC_ENDPOINT, 'POST', [
            'customer_msisdn'   => $msisdn,
            'customer_alias'    => Encryption::encrypt($msisdn),
        ], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        $response->handleFailure($service);
    }

    public static function enquire(string $txnId, string $loanId): array 
    {
        $service  = new static();
        $response = Request::make(self::ENQUIRY_ENDPOINT, 'POST', [
            'txn_id'   => $txnId,
            'loan_id'    => $loanId
        ], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        $response->handleFailure($service);
    }

    public static function notify(string $msisdn, array $message): array 
    {
        $service  = new static();
        $response = Request::make(self::NOTIFICATION_ENDPOINT, 'POST', [
            'customer_msisdn'   => Encryption::encrypt(Msisdn::fromConfig()->number($msisdn)->toLocal()),
            'message'           => $message
        ], [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        $response->handleFailure($service);
    }
}