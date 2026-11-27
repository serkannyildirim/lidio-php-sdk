<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

final class ThreeDSecureMode
{
    public const NONE = 'None';
    public const OPTIONAL = 'Optional';
    public const MANDATORY = 'Mandatory';

    private function __construct()
    {
    }
}
