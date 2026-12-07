<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use RuntimeException;

final class ProviderException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null)
    {
        parent::__construct($message);
    }
}
