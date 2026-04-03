<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class DeepSeekClient
{
    public function chat(array $messages, string $model, array $options = []): array
    {
        $apiKey = (string) config('services.deepseek.api_key');
        $baseUrl = rtrim((string) config('services.deepseek.base_url'), '/');

        if ($apiKey === '') {
            throw new RuntimeException('No existe DEEPSEEK_API_KEY en configuración.');
        }

        $payload = [
            'model'       => $model,
            'messages'    => $messages,
            'temperature' => $options['temperature'] ?? 0.2,
            'max_tokens'  => $options['max_tokens'] ?? 1400,
            'stream'      => false,
        ];

        $response = Http::baseUrl($baseUrl)
            ->withToken($apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout(120)
            ->post('/chat/completions', $payload);

        if (! $response->successful()) {
            throw new RuntimeException(
                'DeepSeek respondió con error: HTTP '.$response->status().' - '.$response->body()
            );
        }

        return $response->json();
    }
}