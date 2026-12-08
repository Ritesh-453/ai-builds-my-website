<?php

namespace App\Services\Research;

use App\Models\Business;
use Illuminate\Support\Facades\Http;
use Throwable;

class TavilySearchService
{
    public function search(Business $business): array
    {
        $apiKey = (string) config('services.tavily.api_key');
        if ($apiKey === '') {
            return ['success' => false, 'results' => [], 'error' => 'TAVILY_API_KEY is missing. Add it to .env to enable independent web search.'];
        }

        $query = '"'.trim($business->business_name).'" '.trim($business->city);
        if (filled($business->category)) {
            $query .= ' '.trim($business->category);
        }

        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->post('https://api.tavily.com/search', [
                    'api_key' => $apiKey,
                    'query' => $query,
                    'topic' => 'general',
                    'search_depth' => 'basic',
                    'max_results' => 5,
                    'include_answer' => false,
                    'include_raw_content' => false,
                    'include_images' => false,
                ]);

            if (! $response->successful()) {
                return ['success' => false, 'results' => [], 'error' => 'Tavily Search returned HTTP '.$response->status().': '.mb_substr($response->body(), 0, 500)];
            }

            $results = [];
            foreach (($response->json('results') ?? []) as $row) {
                $url = $row['url'] ?? null;
                if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
                    continue;
                }
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                if (! in_array($scheme, ['http', 'https'], true)) {
                    continue;
                }
                $results[] = [
                    'title' => mb_substr((string) ($row['title'] ?? parse_url($url, PHP_URL_HOST)), 0, 255),
                    'url' => $url,
                    'content' => mb_substr(trim((string) ($row['content'] ?? '')), 0, 1800),
                    'score' => isset($row['score']) ? (float) $row['score'] : null,
                    'published_date' => $row['published_date'] ?? null,
                ];
            }

            return ['success' => true, 'results' => array_slice($results, 0, 6), 'query' => $query, 'error' => null];
        } catch (Throwable $exception) {
            return ['success' => false, 'results' => [], 'error' => 'Tavily request failed: '.$exception->getMessage()];
        }
    }
}
