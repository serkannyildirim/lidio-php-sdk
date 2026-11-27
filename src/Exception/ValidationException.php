<?php

declare(strict_types=1);

namespace Lidio\Exception;

/**
 * A request object is invalid and was not sent to Lidio.
 */
class ValidationException extends LidioException
{
    /** @var string[] */
    private array $errors;

    /**
     * @param string[] $errors
     */
    public function __construct(array $errors)
    {
        $this->errors = array_values($errors);
        parent::__construct('Invalid Lidio request: ' . implode(' ', $this->errors));
    }

    /**
     * @return string[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
