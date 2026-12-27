<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class LifecycleManager
{
    private const UPDATE_LOAN_ENDPOINT = ' /arch-in/web/callback/loans/update/';

    public static function updateLoan (LoanBuilder $loan): array 
    {
        $dueDate    = $loan->getDueDate();
        $amount     = $loan->getAmount();
        $fees       = $loan->getFees();
        $loanId     = $loan->getLoanId();
        $loanType   = strtoupper($loan->getLoanType());
        $msisdn     = $loan->getMsisdn();
        $outstanding= $loan->getOutstandingAmount();
        $partnerCode= $loan->getPartnerCode();
        $status     = $loan->getStatusText();

        if ($amount === 0 || $fees === 0 || $outstanding === 0) {
            throw new AirtelServiceException('Amount, Fees and Outstanding Amount cannot be 0');
        }

        if (!in_array($loanType, LoanBuilder::$loanTypes)) {
            throw new AirtelServiceException("Loan type: {$loanType} not supported");
        }

        $response = Request::make(self::UPDATE_LOAN_ENDPOINT . $partnerCode, 'POST', [
            'dueDate'   =>  $dueDate,
            'loanAmount'   =>  $amount,
            'loanFees'   =>  $fees,
            'loanId'   =>  $loanId,
            'loanType'   =>  $loanType,
            'msisdn'   =>  $msisdn,
            'outstandingAmount'   =>  $outstanding,
            'partnerCode'   =>  $partnerCode,
            'status'   =>  $status,
        ], [], true);

        $service  = new static();
        $response = Request::make(self::LOAN_APPLY_ENDPOINT, 'POST', $loan, [], true);
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        
        $response->handleFailure($service);
    }
}