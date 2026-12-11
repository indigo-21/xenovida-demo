<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A Tanita file that cannot be imported. Carries a user-facing message and, for format problems,
 * the list of required columns that are missing.
 */
class TanitaImportException extends RuntimeException
{
    /**
     * @param  list<string>  $missing
     */
    public function __construct(string $message, public readonly array $missing = [])
    {
        parent::__construct($message);
    }
}
