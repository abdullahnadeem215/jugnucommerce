<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use App\Config;

final class OpenAiCompatibleProvider implements ProviderInterface
{
    public function __construct(
        private readonly string $provider,
        private readonly string $endpoint,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly int $timeout
    ) {
    }

    public function name(): string
    {
        return $this->provider;
    }

    public function complete(string $systemPrompt, array $messages, int $maxTokens): string
    {
        $conversation = array_merge([['role' => 'system', 'content' => $systemPrompt]], $messages);
        $body = json_encode([
            'model' => $this->model,
            'messages' => $conversation,
            'max_tokens' => $maxTokens,
            'temperature' => 0.4,
        ], JSON_THROW_ON_ERROR);
        $handle = curl_init($this->endpoint);
        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->apiKey, 'Content-Type: application/json'],
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => min(8, $this->timeout),
        ];
        $caBundle = Config::get('CURL_CA_BUNDLE');
        if ($caBundle !== null) {
            $options[CURLOPT_CAINFO] = $caBundle;
        }
        curl_setopt_array($handle, $options);
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);
        if (!is_string($response)) {
            throw new ProviderException('Network error: ' . $curlError);
        }
        if ($status < 200 || $status >= 300) {
            throw new ProviderException('Provider returned an unsuccessful status.', $status);
        }
        $data = json_decode($response, true);
        $text = $data['choices'][0]['message']['content'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new ProviderException('Provider returned an empty or invalid response.', $status);
        }
        return $text;
    }
}
