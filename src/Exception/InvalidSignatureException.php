<?php

declare(strict_types=1);

namespace Lidio\Exception;

/**
 * A notification's "ParametersHash" header is missing or does not match the request body.
 * The notification must be rejected.
 */
class InvalidSignatureException extends LidioException
{
}
