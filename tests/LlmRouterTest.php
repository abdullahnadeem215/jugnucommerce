<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Jugnu\CircuitStore;
use App\Services\Jugnu\LlmRouter;
use App\Services\Jugnu\ProviderException;
use App\Services\Jugnu\ProviderInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LlmRouterTest extends TestCase
{
    private array $originalEnv = [];

    protected function setUp(): void
    {
        foreach (['PROVIDER_ORDER', 'LLM_MAX_RETRIES'] as $key) {
            $this->originalEnv[$key] = $_ENV[$key] ?? null;
        }
        $_ENV['PROVIDER_ORDER'] = 'first,second,third';
        $_ENV['LLM_MAX_RETRIES'] = '1';
    }

    protected function tearDown(): void
    {
        foreach ($this->originalEnv as $key => $value) {
            if ($value === null) unset($_ENV[$key]);
            else $_ENV[$key] = $value;
        }
    }

    public function testFailoverContinuesAfterRateLimitAndTimeout(): void
    {
        $circuits = new MemoryCircuitStore();
        $providers = [
            'first' => new TestProvider('first', static function (): never { throw new ProviderException('429', 429); }),
            'second' => new TestProvider('second', static function (): never { throw new RuntimeException('timeout'); }),
            'third' => new TestProvider('third', static fn(): string => 'Success'),
        ];
        $result = (new LlmRouter($circuits, $providers))->complete('system', [['role' => 'user', 'content' => 'hello']]);

        self::assertSame(['text' => 'Success', 'provider' => 'third'], $result);
        self::assertSame(['first', 'second'], $circuits->failures);
        self::assertSame(['third'], $circuits->successes);
    }

    public function testOpenCircuitIsSkipped(): void
    {
        $circuits = new MemoryCircuitStore();
        $circuits->open['first'] = true;
        $first = new TestProvider('first', static fn(): string => 'wrong provider');
        $second = new TestProvider('second', static fn(): string => 'answer');
        $_ENV['PROVIDER_ORDER'] = 'first,second';
        $result = (new LlmRouter($circuits, ['first' => $first, 'second' => $second]))->complete('system', []);

        self::assertSame('answer', $result['text']);
        self::assertSame(0, $first->calls);
        self::assertSame(1, $second->calls);
    }
}

final class MemoryCircuitStore implements CircuitStore
{
    public array $open = [];
    public array $failures = [];
    public array $successes = [];

    public function isOpen(string $provider): bool { return $this->open[$provider] ?? false; }
    public function recordSuccess(string $provider): void { $this->successes[] = $provider; }
    public function recordFailure(string $provider): void { $this->failures[] = $provider; }
}

final class TestProvider implements ProviderInterface
{
    public int $calls = 0;

    public function __construct(private readonly string $provider, private readonly \Closure $response)
    {
    }

    public function name(): string { return $this->provider; }

    public function complete(string $systemPrompt, array $messages, int $maxTokens): string
    {
        $this->calls++;
        return ($this->response)();
    }
}
