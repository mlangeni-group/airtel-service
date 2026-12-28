<?php

namespace Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans;

use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;
use Mlangeni\Machinjiri\Services\Airtel\Reference;

class LoanBuilder
{
    private bool $status = false;
    private string $statusText = '';
    private string $id = '';
    private string $authCode = '';

    private string $partnerMessage = '';
    private string $partnerLoanId = '';
    private string $partnerCode = '';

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

    public static array $loanTypes = ['OVERDRAFT', 'TERM'];

    private string $loanType = '';
    private string $msisdn = '';

    public static function builder(): self 
    {
        return new self();
    }

    public function status(bool $status): self { $this->status = $status; return $this; }
    public function statusText(string $status): self { $this->statusText = $status; return $this; }
    public function id(?string $id = null): self { $this->id = $id ?? Reference::generate(); return $this; }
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

    public function loanType(string $type): self { $this->loanType = $type; return $this; }
    public function partnerCode(string $partnerCode): self { $this->partnerCode = $partnerCode; return $this; }
    public function msisdn(string $msisdn): self { $this->msisdn = Msisdn::fromConfig()->number($msisdn)->toLocal(); return $this; }

    public function buildForApplication(): array 
    {
        $this->validateForApplication();

        return [
            'st'        => $this->status,
            'txn_res'   => [
                'processing_status'     => $this->statusText,
                'txn_id'                => $this->id,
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
        $this->validateForRepayment();

        return [
            'st'        => $this->status,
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

    private function validateForApplication(): void 
    {
        $errors = [];

        if ($this->status === false) {
            $errors[] = 'status must be true for a loan application';
        }

        if (empty($this->statusText)) {
            $errors[] = 'statusText (processing_status) is required for a loan application';
        }

        if (empty($this->id)) {
            $errors[] = 'id (txn_id) is required for a loan application';
        }

        if (empty($this->authCode)) {
            $errors[] = 'authCode (auth_code) is required for a loan application';
        }

        if (empty($this->partnerMessage)) {
            $errors[] = 'partnerMessage is required for a loan application';
        }

        if (empty($this->partnerLoanId)) {
            $errors[] = 'loanId (partner loan_id) is required for a loan application';
        }

        if ($this->amount <= 0) {
            $errors[] = 'amount (loan_amount) must be greater than zero for a loan application';
        }

        if ($this->outstanding <= 0) {
            $errors[] = 'outstandingAmount must be greater than zero for a loan application';
        }

        if (empty($this->dueDate)) {
            $errors[] = 'dueDate is required for a loan application';
        }

        if (!empty($errors)) {
            throw new AirtelServiceException('Loan application validation failed: ' . implode('; ', $errors));
        }
    }

    private function validateForRepayment(): void 
    {
        $errors = [];

        if ($this->status === false) {
            $errors[] = 'status must be true for a loan repayment';
        }

        if (empty($this->statusText)) {
            $errors[] = 'statusText (processing_status) is required for a loan repayment';
        }

        if (empty($this->id)) {
            $errors[] = 'id (txn_id) is required for a loan repayment';
        }

        if (empty($this->authCode)) {
            $errors[] = 'authCode (auth_code) is required for a loan repayment';
        }

        if (empty($this->partnerMessage)) {
            $errors[] = 'partnerMessage is required for a loan repayment';
        }

        if (empty($this->partnerLoanId)) {
            $errors[] = 'loanId (partner loan_id) is required for a loan repayment';
        }

        if ($this->amountPaid <= 0) {
            $errors[] = 'amountPaid (total_amt_paid) must be greater than zero for a loan repayment';
        }

        if ($this->principleAmountPaid <= 0) {
            $errors[] = 'principleAmountPaid must be greater than zero for a loan repayment';
        }

        if ($this->feesPaid <= 0) {
            $errors[] = 'feesPaid must be greater than zero for a loan repayment';
        }

        if ($this->totalOutstanding < 0) {
            $errors[] = 'totalOutstanding must not be negative for a loan repayment';
        }

        if (empty($this->transactionId)) {
            $errors[] = 'transactionId is required for a loan repayment';
        }

        if ($this->isCleared === false) {
            $errors[] = 'isCleared must be true for a loan repayment';
        }

        if (!empty($errors)) {
            throw new AirtelServiceException('Loan repayment validation failed: ' . implode('; ', $errors));
        }
    }

    public function getStatus(): bool { return $this->status; }
    public function getStatusText(): string { return $this->statusText; }
    public function getId(): string { return $this->id; }
    public function getAuthCode(): string { return $this->authCode; }
    public function getMessage(): string { return $this->partnerMessage; }
    public function getLoanId(): string { return $this->partnerLoanId; }
    public function getAmount(): int|float { return $this->amount; }
    public function getFees(): int|float { return $this->fees; }
    public function getOutstandingAmount(): int|float { return $this->outstanding; }
    public function getDueDate(): string { return $this->dueDate; }

    public function getAmountPaid(): int|float { return $this->amountPaid; }
    public function getPrincipleAmountPaid(): int|float { return $this->principleAmountPaid; }
    public function getTotalOutstanding(): int|float { return $this->totalOutstanding; }
    public function getTransactionId(): string { return $this->transactionId; }
    public function getIsCleared(): bool { return $this->isCleared; }
    public function getFeesPaid(): int|float { return $this->feesPaid; }

    public function getLoanType(): string { return $this->loanType; }
    public function getPartnerCode(): string { return $this->partnerCode; }
    public function getMsisdn(): string { return $this->msisdn; }
    
}