<?php
declare(strict_types=1);

namespace App\Core;

class HttpException extends \RuntimeException
{
    public function __construct(
        public int $status,
        string $message,
        public string $errorCode = 'error',
        public array $fields = []
    ) {
        parent::__construct($message, $status);
    }
}
