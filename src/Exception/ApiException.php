<?php

declare(strict_types=1);

namespace Lidio\Exception;

/**
 * Lidio answered, but the answer could not be used (not JSON, unexpected HTTP status, ...).
 *
 * Business results such as "InvalidPhone" or "Refused" are NOT exceptions; they are returned
 * in the response objects so that you can show them to the user.
 */
class ApiException extends LidioException
{
    private int $httpStatus;
    private string $responseBody;

    public function __construct(string $message, int $httpStatus, string $responseBody, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->httpStatus = $httpStatus;
        $this->responseBody = $responseBody;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getResponseBody(): string
    {
        return $this->responseBody;
    }
}
