<?php

namespace App\Services\LLM;

use App\Services\LLM\Contracts\LLMProviderInterface;
use App\Services\LLM\Adapters\OllamaAdapter;
use App\Services\LLM\Adapters\VllmAdapter;
use InvalidArgumentException;

use App\Models\AiModel;
use Exception;

class LLMManager
{
    /**
     * Resolve the requested model name to an AiModel configuration.
     * Searches by the 'name' (masked name) field.
     * 
     * @param string|null $requestedName
     * @return AiModel
     * @throws Exception
     */
    public function resolveModel(?string $requestedName = null): AiModel
    {
        if (!$requestedName) {
            throw new Exception("Model name is required.");
        }

        // Clean up prefixes if they are still sent by the user
        $requestedName = str_replace(['ollama/', 'vllm/'], '', $requestedName);

        // Cari berdasarkan kolom 'name' (Masked Name)
        $aiModel = AiModel::where('name', $requestedName)
            ->where('is_active', true)
            ->first();

        if (!$aiModel) {
            throw new Exception("Model '{$requestedName}' is not configured or not active in the gateway.");
        }

        return $aiModel;
    }

    /**
     * Get the appropriate LLM provider based on the AiModel configuration.
     * 
     * @param AiModel $aiModel
     * @return LLMProviderInterface
     * @throws Exception
     */
    public function provider(AiModel $aiModel): LLMProviderInterface
    {
        switch (strtolower($aiModel->provider)) {
            case 'ollama':
                return new OllamaAdapter($aiModel->host_url, $aiModel->api_key);
            case 'vllm':
                return new VllmAdapter($aiModel->host_url, $aiModel->api_key);
            // More adapters can be added here in the future (e.g. 'openai', 'zai')
            default:
                throw new Exception("Provider '{$aiModel->provider}' is not supported yet.");
        }
    }

    /**
     * Helper to get ALL active models configured in the database.
     * Returns the masked name as the ID.
     */
    public function allModels(): array
    {
        $models = AiModel::where('is_active', true)->get();
        $formatted = [];

        foreach ($models as $dbModel) {
            $formatted[] = [
                'id' => $dbModel->name, // Return the masked name as ID
                'object' => 'model',
                'created' => $dbModel->created_at ? $dbModel->created_at->timestamp : time(),
                'owned_by' => 'organization', // Maskming the provider as well, up to you.
                'name' => $dbModel->name,
            ];
        }

        return $formatted;
    }
}
