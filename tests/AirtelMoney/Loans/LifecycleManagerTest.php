<?php

declare(strict_types=1);

namespace Machinjiri\Tests\Airtel\AirtelMoney\Loans;

use Machinjiri\Tests\Airtel\AirtelTestCase;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\LifecycleManager;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\LoanBuilder;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class LifecycleManagerTest extends AirtelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setContainer([
            'client' => [
                'client_id' => 'test-client',
                'client_secret' => '1234',
                'grant_type' => 'client_credentials',
                'country' => 'MW',
                'currency' => 'MWK',
                'private_key' => 'key',
                'pin' => '1412',
            ],
        ]);
    }

    public function testUpdateLoanThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        $loan = LoanBuilder::builder()
            ->statusText('PROCESSED')
            ->authCode('AUTH-CODE')
            ->message('Test')
            ->loanId('LOAN-123')
            ->loanType('OVERDRAFT')
            ->msisdn('991234567')
            ->partnerCode('PARTNER-001')
            ->amount(5000)
            ->fees(100)
            ->outstandingAmount(4900)
            ->dueDate('2025-12-31')
            ->id();

        LifecycleManager::updateLoan($loan);
    }

    public function testUpdateLoanRejectsZeroAmount(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Amount, Fees and Outstanding Amount cannot be 0');

        $loan = LoanBuilder::builder()
            ->statusText('PROCESSED')
            ->authCode('AUTH-CODE')
            ->message('Test')
            ->loanId('LOAN-123')
            ->loanType('OVERDRAFT')
            ->partnerCode('PARTNER-001')
            ->amount(0)
            ->fees(100)
            ->outstandingAmount(4900)
            ->dueDate('2025-12-31')
            ->id();

        LifecycleManager::updateLoan($loan);
    }

    public function testUpdateLoanRejectsZeroFees(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Amount, Fees and Outstanding Amount cannot be 0');

        $loan = LoanBuilder::builder()
            ->statusText('PROCESSED')
            ->authCode('AUTH-CODE')
            ->message('Test')
            ->loanId('LOAN-123')
            ->loanType('OVERDRAFT')
            ->partnerCode('PARTNER-001')
            ->amount(5000)
            ->fees(0)
            ->outstandingAmount(4900)
            ->dueDate('2025-12-31')
            ->id();

        LifecycleManager::updateLoan($loan);
    }

    public function testUpdateLoanRejectsZeroOutstanding(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('Amount, Fees and Outstanding Amount cannot be 0');

        $loan = LoanBuilder::builder()
            ->statusText('PROCESSED')
            ->authCode('AUTH-CODE')
            ->message('Test')
            ->loanId('LOAN-123')
            ->loanType('OVERDRAFT')
            ->partnerCode('PARTNER-001')
            ->amount(5000)
            ->fees(100)
            ->outstandingAmount(0)
            ->dueDate('2025-12-31')
            ->id();

        LifecycleManager::updateLoan($loan);
    }

    public function testUpdateLoanRejectsUnsupportedLoanType(): void
    {
        $this->expectException(AirtelServiceException::class);
        $this->expectExceptionMessage('not supported');

        $loan = LoanBuilder::builder()
            ->statusText('PROCESSED')
            ->authCode('AUTH-CODE')
            ->message('Test')
            ->loanId('LOAN-123')
            ->loanType('INVALID')
            ->partnerCode('PARTNER-001')
            ->amount(5000)
            ->fees(100)
            ->outstandingAmount(4900)
            ->dueDate('2025-12-31')
            ->id();

        LifecycleManager::updateLoan($loan);
    }

    public function testApplyThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        $loan = LoanBuilder::builder()
            ->statusText('PROCESSED')
            ->authCode('AUTH-CODE')
            ->message('Test')
            ->loanId('LOAN-123')
            ->loanType('OVERDRAFT')
            ->msisdn('991234567')
            ->partnerCode('PARTNER-001')
            ->amount(5000)
            ->fees(100)
            ->outstandingAmount(4900)
            ->dueDate('2025-12-31')
            ->id();

        LifecycleManager::apply($loan);
    }

    public function testRepayThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        $repayment = LoanBuilder::builder()
            ->statusText('PROCESSED')
            ->authCode('AUTH-CODE')
            ->message('Repayment')
            ->loanId('LOAN-123')
            ->partnerCode('PARTNER-001')
            ->amountPaid(5000)
            ->principleAmountPaid(4900)
            ->feesPaid(100)
            ->totalOutstanding(0)
            ->transactionId('TXN-001')
            ->isCleared(true)
            ->buildForRepayment();

        LifecycleManager::repay($repayment);
    }

    public function testOptInThrowsWhenNotAuthenticated(): void
    {
        $this->expectException(AirtelServiceException::class);

        LifecycleManager::optIn('991234567', 'PARTNER-001', 'OVERDRAFT', 'INDIVIDUAL');
    }
}
