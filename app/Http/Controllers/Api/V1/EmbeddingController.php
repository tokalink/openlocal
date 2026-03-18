<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Http\Requests\Api\V1\EmbeddingRequest;
use App\Services\LLM\LLMManager;

class EmbeddingController extends Controller
{
    public function store(EmbeddingRequest $request, LLMManager $llm)
    {
        $payload = $request->validated();
        
        try {
            $aiModel = $llm->resolveModel($payload['model'] ?? null);
            $provider = $llm->provider($aiModel);

            // Override the masked name with the real model name for the backend provider
            $payload['model'] = $aiModel->model_name;

            $response = $provider->embeddings($payload);
            $body = (string) $response->getBody();

            $data = json_decode($body, true);
            if (is_array($data) && isset($data['model'])) {
                $data['model'] = $aiModel->name;
                $body = json_encode($data);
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
