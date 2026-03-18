<?php

namespace App\Services\VectorDb;

class TextChunker
{
    /**
     * Very basic text chunker splitting by word count or paragraphs.
     * In a real advanced RAG, we'd use LangChain-style RecursiveCharacterTextSplitter.
     */
    public static function chunk(string $text, int $chunkSize = 1000, int $overlap = 200): array
    {
        $chunks = [];
        $words = explode(' ', $text);
        $totalWords = count($words);
        
        $i = 0;
        while ($i < $totalWords) {
            $chunk = array_slice($words, $i, $chunkSize);
            $chunks[] = implode(' ', $chunk);
            $i += ($chunkSize - $overlap);
        }
        
        return $chunks;
    }
}
