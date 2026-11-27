<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * Values of "paymentResult" (GetHostedPaymentStatus, notifications) and of the "Result"
 * query parameter on the return URL.
 */
final class PaymentResult
{
    public const SUCCESS = 'Success';
    public const REFUSED = 'Refused';
    public const CARD_EXPIRED = 'CardExpired';
    public const CANCELLED = 'Cancelled';
    public const USER_AUTH_ERROR = 'UserAuthError';
    /** The acquirer result is unknown; the payment may or may not have succeeded. Check later. */
    public const UNEXPECTED_STATE = 'UnexpectedState';
    public const NEW_PROCESS = 'NewProcess';
    public const WAITING_FOR_APPROVAL = 'WaitingForApproval';
    /** IATAPay only. */
    public const PENDING = 'Pending';

    /** Results that are not final yet. */
    public const PENDING_RESULTS = [
        self::NEW_PROCESS,
        self::WAITING_FOR_APPROVAL,
        self::PENDING,
        self::UNEXPECTED_STATE,
    ];

    /** Final, unsuccessful results. */
    public const FAILED_RESULTS = [
        self::REFUSED,
        self::CARD_EXPIRED,
        self::CANCELLED,
        self::USER_AUTH_ERROR,
    ];

    private function __construct()
    {
    }
}
