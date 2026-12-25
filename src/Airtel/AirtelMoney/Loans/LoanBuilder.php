<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans;

use Mlangeni\Machinjiri\Services\Airtel\Reference;

class LoanBuilder
{
    private bool $status = false;
    private string $statusText = '';
    private string $id = '';
    private string $authCode = '';

    private string $partnerMessage = '';
    private string $partnerLoanId = '';

    private int $amount = 0;
    private int $fees = 0;
    private int|float $outstanding = 0;
    private string $dueDate = '';

    private int|float $amountPaid = 0;
    private int|float $principleAmountPaid = 0;
    private int|float $totalOutstanding = 0;
    private int|float $feesPaid = 0;

    private bool $isCleared = false;
    private string $transactionId = '';

    public static function builder(): self 
    {
        return new self();
    }

    public function status(bool $status): self { $this->status = $status; return $this; }
    public function statusText(string $status): self { $this->statusText = $status; return $this; }
    public function id(Reference $reference): self { $this->id = $reference::generate(); return $this; }
    public function authCode(string $authCode): self { $this->authCode = $authCode; return $this; }
    public function message(string $message): self { $this->partnerMessage = $message; return $this; }
    public function loanId(string $id): self { $this->partnerLoanId = $id; return $this; }
    public function amount(int $amount): self { $this->amount = $amount; return $this; }
    public function fees(int $fees): self { $this->fees = $fees; return $this; }
    public function outstandingAmount(int|float $outstanding): self { $this->outstanding = $outstanding; return $this; }
    public function dueDate(string $dueDate): self { $this->dueDate = $dueDate; return $this; }

    // for repayment
    public function amountPaid(int|float $amountPaid): self { $this->amountPaid = $amountPaid; return $this; }
    public function principleAmountPaid(int|float $principleAmountPaid): self { $this->principleAmountPaid = $principleAmountPaid; return $this; }
    public function totalOutstanding(int|float $totalOutstanding): self { $this->totalOutstanding = $totalOutstanding; return $this; }
    public function transactionId(string $transactionId): self { $this->transactionId = $transactionId; return $this; }
    public function isCleared(bool $isCleared): self { $this->isCleared = $isCleared; return $this; }
    public function feesPaid(int|float $feesPaid): self { $this->feesPaid = $feesPaid; return $this; }


    public function buildForApplication(): array 
    {
        return [
            'st'        => $this->status ?? false,
            'txn_res'   => [
                'processing_status'     => $this->statusText,
                'txn_id'                => $this->id ?? Reference::generate(),
                'auth_code'             => $this->authCode,
                'partner_response'      => [
                    'msg'               => $this->partnerMessage,
                    'loan_id'           => $this->partnerLoanId,
                    'loan_amount'       => $this->amount,
                    'loan_fees'         => $this->fees,
                    'outstanding_amount'=> $this->outstanding,
                    'due_date'          => $this->dueDate
                ]
            ]
        ];
    }

    public function buildForRepayment(): array 
    {
        return [
            'st'        => $this->status ?? false,
            'txn_res'   => [
                'processing_status'     => $this->statusText,
                'txn_id'                => $this->id,
                'auth_code'             => $this->authCode,
                'partner_response'      => [
                    'msg'               => $this->partnerMessage,
                    'total_amt_paid'           => $this->amountPaid,
                    'principle_amt_paid'       => $this->principleAmountPaid,
                    'fees_amt_paid'            => $this->feesPaid,
                    'user_repay_loan_details'=> [
                        'loan_id'   =>  $this->partnerLoanId,
                        'total_amt_paid' => $this->amountPaid,
                        'principle_amt_paid' => $this->principleAmountPaid,
                        'fees_amt_paid' => $this->feesPaid,
                        'total_outstanding_amt' => $this->totalOutstanding,
                        'is_cleared' => $this->isCleared,
                    ],
                ],
            ]
        ];
    }


    

    
}