<?php

declare(strict_types=1);

namespace Dickless;

class DicklessException extends \Exception
{
    private string $errorCode;

    public function __construct(string $message, string $errorCode)
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
