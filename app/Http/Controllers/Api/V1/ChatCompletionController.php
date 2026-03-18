<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Http\Requests\Api\V1\ChatCompletionRequest;
use App\Services\LLM\LLMManager;
use App\Services\VectorDb\RetrievalService;

class ChatCompletionController extends Controller
{
    public function store(ChatCompletionRequest $request, LLMManager $llm, RetrievalService $retrieval)
    {
        $payload = $request->validated();
        
        // --- RAG INTERCEPTION ---
        // Augment the messages with context from VectorDB
        $payload['messages'] = $retrieval->augmentMessages($payload['messages']);
        // ------------------------

        try {
            $aiModel = $llm->resolveModel($payload['model'] ?? null);
            $provider = $llm->provider($aiModel);
            
            // Override the masked name with the real model name for the backend provider
            $payload['model'] = $aiModel->model_name;

            $response = $provider->chatCompletions($payload);
            $body = (string) $response->getBody();

            // Mask the model name back to the alias requested by the user
            if (!empty($payload['stream'])) {
                // For SSE streams, replace it via string manipulation since it's a stream of chunks
                $body = str_replace('"model":"' . $aiModel->model_name . '"', '"model":"' . $aiModel->name . '"', $body);
            } else {
                $data = json_decode($body, true);
                if (is_array($data) && isset($data['model'])) {
                    $data['model'] = $aiModel->name;
                    $body = json_encode($data);
                }
            }

            return response(
                $body, 
                $response->status(),
                ['Content-Type' => $response->header('Content-Type') ?: 'application/json']
            );
        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'message' => $e->getMessage(),
                    'type' => 'invalid_request_error',
                    'param' => 'model',
                    'code' => 'model_not_found'
                ]
            ], 404);
        }
    }
}
