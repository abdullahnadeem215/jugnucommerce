<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use App\Config;

final class GeminiProvider implements ProviderInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly int $timeout
    ) {
    }

    public function name(): string
    {
        return 'gemini';
    }

    public function complete(string $systemPrompt, array $messages, int $maxTokens): string
    {
        $contents = [];
        foreach ($messages as $message) {
            $role = $message['role'] === 'assistant' ? 'model' : 'user';
            $contents[] = ['role' => $role, 'parts' => [['text' => $message['content']]]];
        }
        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($this->model)
            . ':generateContent?key=' . rawurlencode($this->apiKey);
        $handle = curl_init($endpoint);
        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents' => $contents,
                'generationConfig' => ['maxOutputTokens' => $maxTokens, 'temperature' => 0.4],
            ], JSON_THROW_ON_ERROR),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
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
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new ProviderException('Provider returned an empty or invalid response.', $status);
        }
        return $text;
    }
}
