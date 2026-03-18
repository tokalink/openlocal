<?php

namespace App\Services\VectorDb;

use App\Services\LLM\LLMManager;
use Illuminate\Support\Facades\Log;

class RetrievalService
{
    protected QdrantService $qdrant;
    protected LLMManager $llm;

    public function __construct(QdrantService $qdrant, LLMManager $llm)
    {
        $this->qdrant = $qdrant;
        $this->llm = $llm;
    }

    /**
     * Intercept the messages, perform RAG if needed, and return the modified messages array.
     */
    public function augmentMessages(array $messages, string $embeddingModel = 'nomic-embed-text'): array
    {
        $tenantId = request()->attributes->get('api_key_id');
        
        // 1. Get the last user message to use as the search query
        $lastUserMessage = '';
        foreach (array_reverse($messages) as $message) {
            if ($message['role'] === 'user') {
                $lastUserMessage = $message['content'];
                break;
            }
        }

        if (empty($lastUserMessage)) {
            Log::debug("RAG: No user message found to search.");
            return $messages;
        }

        // 2. Get embeddings for the query
        try {
            $aiModel = $this->llm->resolveModel($embeddingModel);
            $provider = $this->llm->provider($aiModel);

            $response = $provider->embeddings([
                'model' => $aiModel->model_name,
                'input' => $lastUserMessage
            ]);

            $embeddingData = $response->json();
            $vector = $embeddingData['embedding'] ?? ($embeddingData['data'][0]['embedding'] ?? null);

            if (!$vector) {
                Log::warning("RAG: Failed to extract vector from embedding response.");
                return $messages;
            }
        } catch (\Exception $e) {
            Log::error("RAG Embedding failed: " . $e->getMessage());
            return $messages;
        }

        // 3. Search Qdrant DB
        $collectionName = "tenant_{$tenantId}_knowledge_base";
        Log::info("RAG Search Query: '{$lastUserMessage}' on collection '{$collectionName}'");
        
        if ($tenantId) {
            $this->qdrant->setCollectionName($collectionName);
        }

        $searchResults = $this->qdrant->search($vector, limit: 10);
        
        $contextTexts = [];
        if (isset($searchResults['result'])) {
            foreach ($searchResults['result'] as $result) {
                Log::debug("RAG Score Hit", [
                    'score' => $result['score'],
                    'text' => substr($result['payload']['text'] ?? '', 0, 100)
                ]);

                // Temporary low threshold to see if anything is coming back
                if ($result['score'] > 0.35) { 
                    $contextTexts[] = $result['payload']['text'] ?? '';
                }
            }
        }

        if (empty($contextTexts)) {
            Log::info("RAG: No relevant context found above threshold.");
            return $messages;
        }

        // 4. Augment the System Prompt
        $contextString = implode("\n\n---\n\n", $contextTexts);
        $ragPrompt = "Anda adalah AI Assistant yang memiliki akses ke basis pengetahuan perusahaan. Gunakan KONTEKS berikut untuk menjawab pertanyaan pengguna secara akurat. Jika informasi tidak ada di konteks, jawablah bahwa Anda tidak tahu berdasarkan dokumen yang disediakan.\n\nKONTEKS:\n" . $contextString;

        $hasSystemPrompt = false;
        foreach ($messages as &$msg) {
            if ($msg['role'] === 'system') {
                $msg['content'] = $ragPrompt . "\n\nOriginal System Instructions:\n" . $msg['content'];
                $hasSystemPrompt = true;
                break;
            }
        }

        if (!$hasSystemPrompt) {
            array_unshift($messages, [
                'role' => 'system',
                'content' => $ragPrompt
            ]);
        }

        Log::info("RAG: Final augmented message count: " . count($messages));
        
        return $messages;
    }
}
