<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * Values of "paymentList[].fraudControlInfo.fraudControlResult" seen in Lidio responses.
 * The field is empty when no fraud control service is configured for the merchant.
 */
final class FraudControlResult
{
    public const RISK_NOT_DETECTED = 'RiskNotDetected';
    public const IN_PROCESS = 'InProcess';
    public const RISK_DETECTED = 'RiskDetected';

    private function __construct()
    {
    }
}
