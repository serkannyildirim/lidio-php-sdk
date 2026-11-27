<?php

declare(strict_types=1);

namespace Lidio\Exception;

/**
 * Base class for every exception thrown by this SDK.
 * Catch this type to handle all SDK errors in one place.
 */
class LidioException extends \RuntimeException
{
}
