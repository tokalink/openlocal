<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ChatCompletionController;
use App\Http\Controllers\Api\V1\ModelController;
use App\Http\Controllers\Api\V1\EmbeddingController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

use App\Http\Controllers\Api\V1\IngestController;
use App\Http\Middleware\ApiKeyMiddleware;

Route::prefix('v1')->middleware([ApiKeyMiddleware::class, 'throttle:60,1'])->group(function () {
    Route::post('/chat/completions', [ChatCompletionController::class, 'store']);
    Route::get('/models', [ModelController::class, 'index']);
    Route::post('/embeddings', [EmbeddingController::class, 'store']);
    Route::post('/ingest', [IngestController::class, 'store']);
});
