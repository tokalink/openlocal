<?php

namespace App\Services\LLM\Adapters;

use App\Services\LLM\Contracts\LLMProviderInterface;
use Illuminate\Support\Facades\Http;
use Log;

class OllamaAdapter implements LLMProviderInterface
{
    protected string $baseUrl;

    public function __construct(string $baseUrl, ?string $apiKey = null)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function chatCompletions(array $payload)
    {
        // Remove the prefix so Ollama recognizes the model name (e.g. 'ollama/llama3' -> 'llama3')
        $payload['model'] = str_replace('ollama/', '', $payload['model']);

        $response = Http::withHeaders([
            'Accept' => 'application/json',
        ])->post("{$this->baseUrl}/chat/completions", $payload);
        // replace model name in response
        // $response = $response->json();
        Log::info('OllamaAdapter chatCompletions', $response->json());
        return $response;
    }

    public function embeddings(array $payload)
    {
        $payload['model'] = str_replace('ollama/', '', $payload['model']);

        return Http::post("{$this->baseUrl}/embeddings", $payload);
    }

    public function models(): array
    {
        $response = Http::get("{$this->baseUrl}/models");

        if ($response->successful()) {
            $data = $response->json();
            // Prefix model ids with 'ollama/' so the gateway can route them later
            if (isset($data['data']) && is_array($data['data'])) {
                foreach ($data['data'] as &$model) {
                    $model['id'] = 'ollama/' . $model['id'];
                }
                return $data['data'];
            }
        }
        return [];
    }
}
