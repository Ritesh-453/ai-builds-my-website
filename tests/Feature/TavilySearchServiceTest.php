<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Services\Research\TavilySearchService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TavilySearchServiceTest extends TestCase
{
    public function test_it_returns_only_valid_http_search_sources(): void
    {
        config(['services.tavily.api_key' => 'test-key']);
        Http::fake([
            'https://api.tavily.com/search' => Http::response([
                'results' => [
                    ['title' => 'Official result', 'url' => 'https://example.com/about', 'content' => 'Relevant company information.', 'score' => 0.91],
                    ['title' => 'Unsafe scheme', 'url' => 'javascript:alert(1)', 'content' => 'ignore'],
                ],
            ], 200),
        ]);

        $business = new Business(['business_name' => 'Example Metals', 'city' => 'Mumbai', 'category' => 'Fabrication']);
        $result = app(TavilySearchService::class)->search($business);

        $this->assertTrue($result['success']);
        $this->assertCount(1, $result['results']);
        $this->assertSame('https://example.com/about', $result['results'][0]['url']);
    }

    public function test_it_reports_a_missing_tavily_key_without_claiming_to_search(): void
    {
        config(['services.tavily.api_key' => '']);
        $business = new Business(['business_name' => 'Example Metals', 'city' => 'Mumbai']);
        $result = app(TavilySearchService::class)->search($business);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('TAVILY_API_KEY', $result['error']);
    }
}
