<?php

namespace App\Services\VectorDb;

use App\Services\LLM\LLMManager;
use Illuminate\Support\Str;

class IngestionService
{
    protected QdrantService $qdrant;
    protected LLMManager $llm;

    public function __construct(QdrantService $qdrant, LLMManager $llm)
    {
        $this->qdrant = $qdrant;
        $this->llm = $llm;
    }

    public function ingest(string $text, string $source = 'system', string $model = 'nomic-embed-text') // Using nomic as default local emb
    {
        // Resolve tenant collection name from request middleware
        $tenantId = request()->attributes->get('api_key_id');
        if ($tenantId) {
            $this->qdrant->setCollectionName("tenant_{$tenantId}_knowledge_base");
        }

        // 1. Chunk text
        $chunks = TextChunker::chunk($text, 250, 50); // Smaller chunks for better precise text RAG

        // 2. Prepare Vector DB
        // Determine vector size. Nomic is 768. OpenAI is 1536. 
        // We'll hardcode 768 for ollama/nomic-embed-text for now.
        $this->qdrant->ensureCollectionExists(768, 'Cosine');

        $points = [];
        try {
            // Provide the masked model name to find it in the AiModel DB
            $aiModel = $this->llm->resolveModel($model); 
            $provider = $this->llm->provider($aiModel);

            foreach ($chunks as $idx => $chunk) {
                // 3. Get Embeddings using the real model_name
                $response = $provider->embeddings([
                    'model' => $aiModel->model_name,
                    'input' => $chunk
                ]);
                
                $embeddingData = $response->json();
                $vector = $embeddingData['embedding'] ?? ($embeddingData['data'][0]['embedding'] ?? null);

                // Handle Ollama's direct `/api/embeddings` vs `/v1/embeddings` differences.
                if (isset($embeddingData['data'][0]['embedding'])) {
                    $vector = $embeddingData['data'][0]['embedding'];
                }

                if ($vector) {
                    // 4. Format point for Qdrant
                    $points[] = [
                        'id' => Str::uuid()->toString(),
                        'vector' => $vector,
                        'payload' => [
                            'text' => $chunk,
                            'source' => $source,
                            'chunk_index' => $idx
                        ]
                    ];
                }
            }
        } catch (\Exception $e) {
            // Log or handle embedding provider missing
            \Illuminate\Support\Facades\Log::error("Ingestion failed: " . $e->getMessage());
        }

        // 5. Save to Vector DB
        if (!empty($points)) {
            $this->qdrant->upsert($points);
        }

        return count($points);
    }
}
