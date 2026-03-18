<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\VectorDb\IngestionService;

class IngestController extends Controller
{
    public function store(Request $request, IngestionService $ingestion)
    {
        $request->validate([
            'model' => 'required|string', // The embedding model alias to use
            'text' => 'required|string',
            'source' => 'nullable|string',
        ]);

        try {
            // chunking & indexing text ke Vector DB
            $pointsCount = $ingestion->ingest(
                $request->input('text'),
                $request->input('source', 'api'),
                $request->input('model')
            );

            return response()->json([
                'status' => 'success',
                'message' => "Successfully ingested {$pointsCount} vector chunks into Qdrant.",
                'chunks_processed' => $pointsCount
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
