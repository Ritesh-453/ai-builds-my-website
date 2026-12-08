<?php

namespace App\Services\Extraction;

use App\Models\BusinessDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GeminiImageAnalysisService
{
    public function describe(BusinessDocument $document): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            return ['success' => false, 'text' => null, 'error' => 'Gemini API key is missing; image retained without visual analysis.'];
        }

        $path = Storage::disk('local')->path($document->stored_path);
        if (! is_file($path)) {
            return ['success' => false, 'text' => null, 'error' => 'Stored image is missing.'];
        }
        if (filesize($path) > 4 * 1024 * 1024) {
            return ['success' => false, 'text' => null, 'error' => 'Image exceeds the 4 MB visual-analysis limit; original asset is retained.'];
        }

        $mime = strtolower($document->mime_type ?: '');
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return ['success' => false, 'text' => null, 'error' => 'Image format is not supported for visual analysis; original asset is retained.'];
        }

        try {
            $bytes = file_get_contents($path);
            if ($bytes === false) {
                return ['success' => false, 'text' => null, 'error' => 'Could not read image bytes.'];
            }

            $response = Http::acceptJson()
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->timeout(60)
                ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                    'model' => config('services.gemini.model', 'gemini-3.8-flash'),
                    'input' => [
                        ['type' => 'text', 'text' => 'Describe only what is visibly present in this business image. Identify visible products, objects, environment and clearly legible text. Do not guess the business identity, location, quality, prices or claims. Mark uncertain text as unreadable. Keep the description concise.'],
                        ['type' => 'image', 'data' => base64_encode($bytes), 'mime_type' => $mime],
                    ],
                ]);

            if (! $response->successful()) {
                return ['success' => false, 'text' => null, 'error' => 'Gemini image analysis returned HTTP '.$response->status().'.'];
            }

            $payload = $response->json();
            $text = trim((string) ($payload['output_text'] ?? ''));
            if ($text === '') {
                foreach (($payload['steps'] ?? []) as $step) {
                    if (($step['type'] ?? '') === 'model_output') {
                        foreach (($step['content'] ?? []) as $block) {
                            if (($block['type'] ?? '') === 'text') {
                                $text .= (string) ($block['text'] ?? '')."\n";
                            }
                        }
                    }
                }
            }

            $text = trim($text);
            return $text === ''
                ? ['success' => false, 'text' => null, 'error' => 'Gemini returned no image description.']
                : ['success' => true, 'text' => mb_substr($text, 0, 5000), 'error' => null];
        } catch (Throwable $exception) {
            return ['success' => false, 'text' => null, 'error' => 'Image analysis failed: '.$exception->getMessage()];
        }
    }
}
