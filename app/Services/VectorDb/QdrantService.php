<?php

namespace App\Services\VectorDb;

use Illuminate\Support\Facades\Http;
use Exception;

class QdrantService
{
    protected string $url;
    protected string $apiKey;
    protected string $collectionName;

    public function __construct()
    {
        $this->url = config('services.qdrant.url', env('QDRANT_URL', 'http://127.0.0.1:6333'));
        $this->apiKey = config('services.qdrant.key', env('QDRANT_API_KEY', ''));
        $this->collectionName = env('QDRANT_COLLECTION', 'knowledge_base'); // Default fallback
    }

    /**
     * Set the collection name to isolate data (e.g., for multi-tenancy).
     *
     * @param string $collectionName
     * @return $this
     */
    public function setCollectionName(string $collectionName): self
    {
        $this->collectionName = $collectionName;
        return $this;
    }

    protected function client()
    {
        $client = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        if (!empty($this->apiKey)) {
            $client->withHeader('api-key', $this->apiKey);
        }

        return $client;
    }

    /**
     * Ensure the collection exists, create it if not.
     */
    public function ensureCollectionExists(int $vectorSize = 1536, string $distance = 'Cosine')
    {
        $response = $this->client()->get("{$this->url}/collections/{$this->collectionName}");
        
        if ($response->status() === 404 || !$response->successful()) {
            // Create collection
            $this->client()->put("{$this->url}/collections/{$this->collectionName}", [
                'vectors' => [
                    'size' => $vectorSize,
                    'distance' => $distance,
                ]
            ]);
        }
    }

    /**
     * Upsert points (vectors + payloads) into Qdrant.
     */
    public function upsert(array $points)
    {
        return $this->client()->put("{$this->url}/collections/{$this->collectionName}/points", [
            'points' => $points
        ])->json();
    }

    /**
     * Search for similar vectors.
     */
    public function search(array $vector, int $limit = 3)
    {
        $response = $this->client()->post("{$this->url}/collections/{$this->collectionName}/points/search", [
            'vector' => $vector,
            'limit' => $limit,
            'with_payload' => true,
        ]);

        return $response->json();
    }
}
