<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class LifecycleManager
{
    private const UPDATE_LOAN_ENDPOINT = '/arch-in/web/callback/loans/update/';
    private const APPLY_LOAN_ENDPOINT = '/arch-in/web/callback/loans/disbursement/';
    private const REPAY_LOAN_ENDPOINT = '/arch-in/web/callback/loans/repayment/';
    private const OPTIN_ENDPOINT = '/arch-in/web/callback/loans/optin/';

    /**
     * updateLoan
     *
     * @param LoanBuilder $loan
     * @return array
     * @throws AirtelServiceException
     */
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

        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        
        $response->handleFailure($service);
    }

    /**
     * apply
     *
     * @param LoanBuilder $loan
     * @return array
     * @throws AirtelServiceException
     */
    public static function apply(LoanBuilder $loan): array
    {
        $response = Request::make(self::APPLY_LOAN_ENDPOINT . $loan->getPartnerCode(), 'POST', [
            'txnRes'    => [
                'processingStatus'  => $loan->getStatusText(),
                'id'                => $loan->getId(),
                'authCode'          => $loan->getAuthCode(),
                'partnerResponse'   => [
                    'msg'       => $loan->getMessage(),
                    'loanId'    => $loan->getLoanId(),
                    'loanAmount'=> $loan->getAmount(),
                    'loanFees'  => $loan->getFees(),
                    'outstandingAmount' => $loan->getOutstandingAmount(),
                    'dueDate'   => $loan->getDueDate()
                ]
            ]
        ], [], true);

        $service  = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        
        $response->handleFailure($service);

    }

    /**
     * apply
     *
     * @param LoanBuilder $loan
     * @return array
     * @throws AirtelServiceException
     */
    public static function repay(LoanBuilder $loan): array
    {
        $response = Request::make(self::REPAY_LOAN_ENDPOINT . $loan->getPartnerCode(), 'POST', [
            'txnRes'    => [
                'processingStatus'  => $loan->getStatusText(),
                'id'                => $loan->getId(),
                'authCode'          => $loan->getAuthCode(),
                'partnerResponse'   => [
                    'msg'           => $loan->getMessage(),
                    'totalAmtPaid'  => $loan->getAmountPaid(),
                    'principleAmtPaid'  => $loan->getPrincipleAmountPaid(),
                    'feesAmtPaid'   => $loan->getFeesPaid(),
                    'userRepayLoanDetails'  => [
                        'loanId'        => $loan->getLoanId(),
                        'totalAmtPaid'  => $loan->getAmountPaid(),
                        'principleAmtPaid'  => $loan->getPrincipleAmountPaid(),
                        'feesAmtPaid'   => $loan->getFeesPaid(),
                        'totalOutstandingAmt'   => $loan->getTotalOutstanding(),
                        'isCleared'     => $loan->getIsCleared()
                    ]
                ]
            ]
        ], [], true);

        $service  = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        
        $response->handleFailure($service);

    }

    /**
     * optIn
     *
     * @param string $msisdn
     * @param string $partnerCode
     * @param string $product
     * @param string $customerType
     * @return array
     * @throws AirtelServiceException
     */
    public static function optIn(string $msisdn, string $partnerCode, string $product, string $customerType): array
    {
        $response = Request::make(self::OPTIN_ENDPOINT . $partnerCode, 'POST', [
            'msisdn'        =>  $msisdn,
            'partnerCode'   =>  $partnerCode,
            'product'       =>  $product,
            'customerType'  =>  $customerType
        ], [], true);

        $service  = new static();
        if ($response->getStatusCode() == 200) {
            return $response->handleSuccess($service);
        }
        
        $response->handleFailure($service);

    }

}