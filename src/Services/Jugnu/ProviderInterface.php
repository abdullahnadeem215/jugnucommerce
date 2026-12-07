<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

interface ProviderInterface
{
    public function name(): string;

    /** @param array<int, array{role:string,content:string}> $messages */
    public function complete(string $systemPrompt, array $messages, int $maxTokens): string;
}
