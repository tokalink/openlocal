<?php

namespace App\Services\LLM\Adapters;

use App\Services\LLM\Contracts\LLMProviderInterface;
use Illuminate\Support\Facades\Http;

class VllmAdapter implements LLMProviderInterface
{
    protected string $baseUrl;
    protected string $apiKey;

    public function __construct(string $baseUrl, ?string $apiKey = null)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey ?? '';
    }

    protected function client()
    {
        $client = Http::withHeaders([
            'Accept' => 'application/json',
        ]);

        if (!empty($this->apiKey)) {
            $client->withToken($this->apiKey);
        }

        return $client;
    }

    public function chatCompletions(array $payload)
    {
        $payload['model'] = str_replace('vllm/', '', $payload['model']);
        return $this->client()->post("{$this->baseUrl}/chat/completions", $payload);
    }

    public function embeddings(array $payload)
    {
        $payload['model'] = str_replace('vllm/', '', $payload['model']);
        return $this->client()->post("{$this->baseUrl}/embeddings", $payload);
    }

    public function models(): array
    {
        $response = $this->client()->get("{$this->baseUrl}/models");
        
        if ($response->successful()) {
            $data = $response->json();
            if (isset($data['data']) && is_array($data['data'])) {
                foreach ($data['data'] as &$model) {
                    // Prefix model ids with 'vllm/' to distinguish from Ollama
                    if (!str_starts_with($model['id'], 'vllm/')) {
                        $model['id'] = 'vllm/' . $model['id'];
                    }
                }
                return $data['data'];
            }
        }
        return [];
    }
}
