<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\LLM\LLMManager;

class ModelController extends Controller
{
    public function index(LLMManager $llm)
    {
        $models = $llm->allModels();

        return response()->json([
            'object' => 'list',
            'data' => $models
        ]);
    }
}
