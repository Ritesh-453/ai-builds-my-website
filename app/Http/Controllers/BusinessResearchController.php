<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\Extraction\DocumentExtractionService;
use App\Services\Extraction\GeminiImageAnalysisService;
use App\Services\Research\GeminiWebResearchService;
use App\Services\Research\PublicPageFetcher;
use App\Services\Research\TavilySearchService;
use Illuminate\Support\Facades\Log;
use Throwable;

class BusinessResearchController extends Controller
{
    public function run(
        Business $business,
        DocumentExtractionService $documents,
        PublicPageFetcher $pages,
        TavilySearchService $search,
        GeminiWebResearchService $gemini,
        GeminiImageAnalysisService $images
    ) {
        $business->load(['documents', 'sources']);
        $run = $business->researchRuns()->create([
            'status' => 'processing', 'started_at' => now(),
        ]);

        $context = [];
        $successCount = 0;
        $failures = [];

        foreach ($business->documents as $document) {
            $document->update(['processing_status' => 'processing', 'error_message' => null]);
            try {
                $result = $documents->extract($document);
                if ($document->file_type === 'photo') {
                    $visual = $images->describe($document);
                    if ($visual['success']) {
                        $result['text'] = $visual['text'];
                        $result['metadata']['visual_description'] = $visual['text'];
                        $result['status'] = 'completed';
                    } else {
                        $result['metadata']['visual_analysis_note'] = $visual['error'];
                    }
                }
                $document->update([
                    'extracted_text' => $result['text'],
                    'extraction_metadata' => $result['metadata'],
                    'processing_status' => $result['status'],
                    'error_message' => null,
                    'processed_at' => now(),
                ]);
                $successCount++;
                if (! empty($result['text'])) {
                    $context[] = "OWNER FILE: {$document->original_name}\n".$result['text'];
                }
            } catch (Throwable $exception) {
                $document->update([
                    'processing_status' => 'failed',
                    'error_message' => mb_substr($exception->getMessage(), 0, 2000),
                    'processed_at' => now(),
                ]);
                $failures[] = $document->original_name.': '.$exception->getMessage();
                Log::warning('Business document extraction failed', ['document_id' => $document->id, 'error' => $exception->getMessage()]);
            }
        }

        foreach ($business->sources->where('type', '!=', 'web_search') as $source) {
            $result = $pages->fetch($source->url);
            $source->update([
                'access_status' => $result['success'] ? 'accessed' : ($result['blocked'] ? 'blocked' : 'failed'),
                'content_excerpt' => $result['text'],
                'http_status' => $result['status'],
                'error_message' => $result['error'],
                'checked_at' => now(),
                'label' => $source->label ?: $result['title'],
            ]);
            if ($result['success']) {
                $successCount++;
                $context[] = "OWNER-PROVIDED PUBLIC PAGE: {$source->url}\nTitle: {$result['title']}\nDescription: ".($result['description'] ?? 'Not supplied')."\nText: {$result['text']}";
            } else {
                $failures[] = $source->url.': '.$result['error'];
            }
        }

        // Independent web search is performed by Tavily, not by Gemini grounding.
        $web = $search->search($business);
        $citations = [];
        if ($web['success']) {
            $citations = array_map(static function (array $row, int $index): array {
                return [
                    'id' => 'S'.($index + 1),
                    'title' => $row['title'],
                    'url' => $row['url'],
                    'excerpt' => $row['content'],
                    'score' => $row['score'],
                    'published_date' => $row['published_date'],
                ];
            }, $web['results'], array_keys($web['results']));

            foreach ($citations as $citation) {
                $business->sources()->updateOrCreate(
                    ['url' => $citation['url']],
                    [
                        'type' => 'web_search',
                        'label' => $citation['title'],
                        'access_status' => 'discovered',
                        'content_excerpt' => $citation['excerpt'],
                        'checked_at' => now(),
                        'error_message' => null,
                    ]
                );
            }
            if (count($citations) > 0) {
                $successCount++;
            } else {
                $failures[] = 'Tavily search returned no results for the business name and city. This does not prove that no public information exists.';
            }
        } else {
            $failures[] = $web['error'];
        }

        $research = $citations !== []
            ? $gemini->research($business, $context, $web['results'])
            : ['success' => false, 'text' => null, 'error' => 'No independent search results were available to summarize.'];

        if ($research['success']) {
            $successCount++;
        } else {
            $failures[] = $research['error'];
        }

        $status = $failures === [] ? 'completed' : ($successCount > 0 ? 'partial' : 'failed');
        $run->update([
            'status' => $status,
            'summary' => $research['text'],
            'citations' => $citations,
            'error_message' => $failures ? mb_substr(implode("\n", array_unique($failures)), 0, 4000) : null,
            'completed_at' => now(),
        ]);

        $message = match ($status) {
            'completed' => 'Research completed using independently retrieved web sources and owner-provided evidence.',
            'partial' => 'Research partially completed. Review extracted files, source access status and any unavailable research services.',
            default => 'Research could not complete. Check source availability and the Tavily/Gemini API configuration.',
        };

        return redirect()->route('businesses.show', $business)
            ->with($status === 'failed' ? 'warning' : 'success', $message);
    }
}
