<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use App\Config;
use Throwable;

final class LlmRouter
{
    /** @param array<string, ProviderInterface> $providers */
    public function __construct(private readonly CircuitStore $circuits, private readonly array $providers)
    {
    }

    public function isMock(): bool
    {
        return $this->providers === [];
    }

    public function complete(string $systemPrompt, array $messages): array
    {
        $order = array_filter(array_map('trim', explode(',', Config::get('PROVIDER_ORDER', 'groq,gemini,openrouter') ?? '')));
        foreach ($order as $name) {
            $provider = $this->providers[$name] ?? null;
            if ($provider === null || $this->circuits->isOpen($name)) {
                continue;
            }
            $attempts = max(1, Config::int('LLM_MAX_RETRIES', 1));
            for ($attempt = 0; $attempt < $attempts; $attempt++) {
                try {
                    $text = $provider->complete($systemPrompt, $messages, Config::int('LLM_MAX_TOKENS', 600));
                    $this->circuits->recordSuccess($name);
                    return ['text' => $text, 'provider' => $name];
                } catch (Throwable $error) {
                    $this->circuits->recordFailure($name);
                    error_log('Jugnu provider ' . $name . ' failed: ' . get_class($error));
                    if ($error instanceof ProviderException && $error->status === 429 && $attempt + 1 < $attempts) {
                        usleep((int) min(4_000_000, 250_000 * (2 ** $attempt)));
                        continue;
                    }
                    break;
                }
            }
        }
        return ['text' => null, 'provider' => null];
    }

}
