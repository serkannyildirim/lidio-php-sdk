<?php

declare(strict_types=1);

namespace Lidio\Exception;

/**
 * The request could not reach Lidio (DNS, TLS, timeout, connection refused, ...).
 * It is usually safe to retry the same request later.
 */
class ConnectionException extends LidioException
{
}
