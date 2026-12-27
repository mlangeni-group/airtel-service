<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney\Loans;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\LoanBuilder;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class LoanBuilderTest extends AirtelTestCase
{
    public function testBuilderReturnsInstance(): void
    {
        $builder = LoanBuilder::builder();

        $this->assertInstanceOf(LoanBuilder::class, $builder);
    }

    public function testSettersAreFluent(): void
    {
        $builder = LoanBuilder::builder();

        $this->assertSame($builder, $builder->status(true));
        $this->assertSame($builder, $builder->statusText('PROCESSED'));
        $this->assertSame($builder, $builder->id());
        $this->assertSame($builder, $builder->authCode('AUTH-123'));
        $this->assertSame($builder, $builder->message('Loan applied'));
        $this->assertSame($builder, $builder->loanId('LOAN-456'));
        $this->assertSame($builder, $builder->amount(5000));
        $this->assertSame($builder, $builder->fees(100));
        $this->assertSame($builder, $builder->outstandingAmount(5100));
        $this->assertSame($builder, $builder->dueDate('2025-12-31'));
    }

    public function testRepaymentSettersAreFluent(): void
    {
        $builder = LoanBuilder::builder();

        $this->assertSame($builder, $builder->amountPaid(5000));
        $this->assertSame($builder, $builder->principleAmountPaid(4900));
        $this->assertSame($builder, $builder->feesPaid(100));
        $this->assertSame($builder, $builder->totalOutstanding(0));
        $this->assertSame($builder, $builder->transactionId('TXN-1'));
        $this->assertSame($builder, $builder->isCleared(true));
    }

    public function testIdGeneratesUlid(): void
    {
        $first = LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->authCode('AUTH-123')
            ->message('Test')
            ->loanId('LOAN-1')
            ->amount(1000)
            ->outstandingAmount(1000)
            ->dueDate('2025-12-31')
            ->id();
        $second = LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->authCode('AUTH-123')
            ->message('Test')
            ->loanId('LOAN-2')
            ->amount(1000)
            ->outstandingAmount(1000)
            ->dueDate('2025-12-31')
            ->id();

        $this->assertIsString($first->buildForApplication()['txn_res']['txn_id']);
        $this->assertNotSame($first->buildForApplication()['txn_res']['txn_id'], $second->buildForApplication()['txn_res']['txn_id']);
    }

    public function testBuildForApplicationReturnsExpectedStructure(): void
    {
        $loan = LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->id()
            ->authCode('AUTH-123')
            ->message('Loan applied')
            ->loanId('LOAN-456')
            ->amount(5000)
            ->fees(100)
            ->outstandingAmount(5100)
            ->dueDate('2025-12-31')
            ->buildForApplication();

        $this->assertIsArray($loan);
        $this->assertSame(true, $loan['st']);
        $this->assertArrayHasKey('txn_res', $loan);
        $this->assertSame('PROCESSED', $loan['txn_res']['processing_status']);
        $this->assertIsString($loan['txn_res']['txn_id']);
        $this->assertSame('AUTH-123', $loan['txn_res']['auth_code']);
        $this->assertSame('Loan applied', $loan['txn_res']['partner_response']['msg']);
        $this->assertSame('LOAN-456', $loan['txn_res']['partner_response']['loan_id']);
        $this->assertSame(5000, $loan['txn_res']['partner_response']['loan_amount']);
        $this->assertSame(100, $loan['txn_res']['partner_response']['loan_fees']);
        $this->assertSame(5100, $loan['txn_res']['partner_response']['outstanding_amount']);
        $this->assertSame('2025-12-31', $loan['txn_res']['partner_response']['due_date']);
    }

    public function testBuildForRepaymentReturnsExpectedStructure(): void
    {
        $repayment = LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->id()
            ->authCode('AUTH-123')
            ->message('Repayment')
            ->loanId('LOAN-456')
            ->amountPaid(5000)
            ->principleAmountPaid(4900)
            ->feesPaid(100)
            ->totalOutstanding(0)
            ->transactionId('TXN-1')
            ->isCleared(true)
            ->buildForRepayment();

        $this->assertIsArray($repayment);
        $this->assertSame(true, $repayment['st']);
        $this->assertArrayHasKey('txn_res', $repayment);
        $this->assertSame('PROCESSED', $repayment['txn_res']['processing_status']);
        $this->assertIsString($repayment['txn_res']['txn_id']);
        $this->assertNotSame('', $repayment['txn_res']['txn_id']);
        $this->assertSame('AUTH-123', $repayment['txn_res']['auth_code']);
        $this->assertSame('Repayment', $repayment['txn_res']['partner_response']['msg']);
        $this->assertSame('LOAN-456', $repayment['txn_res']['partner_response']['user_repay_loan_details']['loan_id']);
        $this->assertSame(5000, $repayment['txn_res']['partner_response']['total_amt_paid']);
        $this->assertSame(4900, $repayment['txn_res']['partner_response']['principle_amt_paid']);
        $this->assertSame(100, $repayment['txn_res']['partner_response']['fees_amt_paid']);
        $this->assertIsArray($repayment['txn_res']['partner_response']['user_repay_loan_details']);
        $this->assertSame(true, $repayment['txn_res']['partner_response']['user_repay_loan_details']['is_cleared']);
        $this->assertSame(0, $repayment['txn_res']['partner_response']['user_repay_loan_details']['total_outstanding_amt']);
    }

    public function testBuildForApplicationThrowsWhenValidationFails(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Loan application validation failed');

        LoanBuilder::builder()
            ->status(false)
            ->buildForApplication();
    }

    public function testBuildForRepaymentThrowsWhenValidationFails(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Loan repayment validation failed');

        LoanBuilder::builder()
            ->status(false)
            ->buildForRepayment();
    }

    public function testBuildForApplicationRejectsMissingId(): void
    {
        $this->expectException(AirtelServiceException::class);

        LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->authCode('AUTH-123')
            ->message('Loan applied')
            ->loanId('LOAN-456')
            ->amount(5000)
            ->fees(100)
            ->outstandingAmount(5100)
            ->dueDate('2025-12-31')
            ->buildForApplication();
    }

    public function testBuildForRepaymentRejectsMissingTransactionId(): void
    {
        $this->expectException(AirtelServiceException::class);

        LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->id()
            ->authCode('AUTH-123')
            ->message('Repayment')
            ->loanId('LOAN-456')
            ->amountPaid(5000)
            ->principleAmountPaid(4900)
            ->feesPaid(100)
            ->totalOutstanding(0)
            ->isCleared(true)
            ->buildForRepayment();
    }

    public function testBuildForApplicationRejectsZeroAmount(): void
    {
        $this->expectException(AirtelServiceException::class);

        LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->id()
            ->authCode('AUTH-123')
            ->message('Loan applied')
            ->loanId('LOAN-456')
            ->amount(0)
            ->fees(100)
            ->outstandingAmount(5100)
            ->dueDate('2025-12-31')
            ->buildForApplication();
    }

    public function testBuildForRepaymentRejectsNegativeOutstanding(): void
    {
        $this->expectException(AirtelServiceException::class);

        LoanBuilder::builder()
            ->status(true)
            ->statusText('PROCESSED')
            ->id()
            ->authCode('AUTH-123')
            ->message('Repayment')
            ->loanId('LOAN-456')
            ->amountPaid(5000)
            ->principleAmountPaid(4900)
            ->feesPaid(100)
            ->totalOutstanding(-100)
            ->transactionId('TXN-1')
            ->isCleared(true)
            ->buildForRepayment();
    }
}
