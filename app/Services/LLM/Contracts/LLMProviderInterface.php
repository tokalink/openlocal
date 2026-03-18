<?php

namespace App\Services\LLM\Contracts;

use Illuminate\Http\Client\Response;

interface LLMProviderInterface
{
    /**
     * Send a chat completion request to the LLM backend.
     * 
     * @param array $payload The OpenAI-compatible request payload
     * @return Response|array The response from the backend
     */
    public function chatCompletions(array $payload);

    /**
     * Get embeddings from the LLM backend.
     * 
     * @param array $payload
     * @return Response|array
     */
    public function embeddings(array $payload);

    /**
     * List available models from the backend.
     * 
     * @return array
     */
    public function models(): array;
}
