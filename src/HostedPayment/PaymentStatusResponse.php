<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * Response of "GetHostedPaymentStatus".
 *
 * Use this, not the return URL parameters or the notification body, as the source of truth:
 *
 *     if ($status->isPaid() && $status->matchesOrder($orderId, $amount, 'TRY')) { ... fulfil ... }
 *
 * @see https://developer.lidio.com/docs/api-documentation/fd04b063f7d32-get-hosted-payment-status
 */
final class PaymentStatusResponse extends PaymentDetails
{
    public const RESULT_SUCCESS = 'Success';
    public const RESULT_TRANSACTION_NOT_FOUND = 'TransactionNotFound';

    /** Result of the status query itself (Success, TransactionNotFound, InvalidCredential, SystemError). */
    public function getResult(): string
    {
        return (string) ($this->raw['result'] ?? '');
    }

    public function getResultDetail(): string
    {
        return (string) ($this->raw['resultDetail'] ?? '');
    }

    public function getResultMessage(): string
    {
        return (string) ($this->raw['resultMessage'] ?? '');
    }

    /** The status query succeeded (it says nothing about the payment itself). */
    public function isQuerySuccessful(): bool
    {
        return $this->getResult() === self::RESULT_SUCCESS;
    }

    public function isNotFound(): bool
    {
        return $this->getResult() === self::RESULT_TRANSACTION_NOT_FOUND;
    }

    /**
     * The payment is successful and was not rejected by fraud control.
     * A payment whose fraud check is still running is not considered paid; see isFraudCheckPending().
     */
    public function isPaid(): bool
    {
        return $this->isQuerySuccessful()
            && $this->getPaymentResult() === PaymentResult::SUCCESS
            && !$this->isAutoCancelledByFraudControl()
            && !in_array($this->getFraudControlResult(), [FraudControlResult::RISK_DETECTED, FraudControlResult::IN_PROCESS], true);
    }

    /** The bank approved the payment but the fraud check has not finished yet. */
    public function isFraudCheckPending(): bool
    {
        return $this->isQuerySuccessful()
            && $this->getPaymentResult() === PaymentResult::SUCCESS
            && $this->getFraudControlResult() === FraudControlResult::IN_PROCESS
            && !$this->isAutoCancelledByFraudControl();
    }

    /** The payment is not final yet (not started, waiting for 3D/OTP, pending, or unknown acquirer state). */
    public function isPending(): bool
    {
        return $this->isQuerySuccessful()
            && (in_array($this->getPaymentResult(), PaymentResult::PENDING_RESULTS, true) || $this->isFraudCheckPending());
    }

    /** The payment failed for good (refused, cancelled, authentication failed, or rejected by fraud control). */
    public function isFailed(): bool
    {
        if (!$this->isQuerySuccessful()) {
            return false;
        }

        return in_array($this->getPaymentResult(), PaymentResult::FAILED_RESULTS, true)
            || $this->isAutoCancelledByFraudControl()
            || ($this->getPaymentResult() === PaymentResult::SUCCESS && $this->getFraudControlResult() === FraudControlResult::RISK_DETECTED);
    }
}
