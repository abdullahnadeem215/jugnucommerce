<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

interface CircuitStore
{
    public function isOpen(string $provider): bool;

    public function recordSuccess(string $provider): void;

    public function recordFailure(string $provider): void;
}
