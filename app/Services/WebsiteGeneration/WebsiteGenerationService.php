<?php

namespace App\Services\WebsiteGeneration;

use App\Models\Business;
use App\Models\BusinessWebsite;
use Illuminate\Support\Facades\Http;
use Throwable;

class WebsiteGenerationService
{
    /**
     * Create a multi-page draft using owner-entered details and approved evidence only.
     * External search results are deliberately excluded from this first prototype.
     */
    public function generate(Business $business): BusinessWebsite
    {
        $profile = $this->approvedProfile($business);
        $pages = $this->templatePages($profile);
        $source = 'template_fallback';

        $aiPages = $this->tryGeminiCopy($profile);
        if ($aiPages !== null) {
            // AI may improve wording, but service names and contact details always
            // remain grounded in the approved source data assembled above.
            foreach (['home', 'about', 'services', 'contact'] as $page) {
                foreach (['headline', 'intro', 'body'] as $field) {
                    if (isset($aiPages[$page][$field]) && is_string($aiPages[$page][$field])) {
                        $value = trim($aiPages[$page][$field]);
                        if ($value !== '') {
                            $pages[$page][$field] = mb_substr($value, 0, 900);
                        }
                    }
                }
            }
            $source = 'gemini';
        }

        $content = [
            'site_name' => $profile['business_name'],
            'theme' => $this->themeFor($profile['category']),
            'layout' => $this->layoutForProfile($profile),
            'layout_variant' => $this->layoutVariantForProfile($profile),
            'pages' => $pages,
            'source_note' => 'Draft built from owner-provided information and owner-approved documents/links. Unreviewed external search findings are excluded.',
        ];

        return BusinessWebsite::updateOrCreate(
            ['business_id' => $business->id],
            [
                'status' => 'draft',
                'generation_source' => $source,
                'content' => $content,
                'generated_at' => now(),
            ]
        );
    }

    /** Choose a page structure from the business category and owner profile. */
    private function layoutForProfile(array $profile): string
    {
        $category = mb_strtolower(trim((string) ($profile['category'] ?? '')));
        $all = mb_strtolower(implode(' ', array_filter([
            $profile['business_name'] ?? '',
            $profile['category'] ?? '',
            $profile['description'] ?? '',
        ])));

        // Prefer an explicit category match, then use the full owner-provided profile.
        $matches = static fn (string $pattern, string $text): bool => preg_match($pattern, $text) === 1;

        if ($matches('/\b(healthcare|health|clinic|hospital|medical|medicine|medicines|doctor|dental|pharma|pharmacy|diagnostic|physio|wellness)\b/u', $category)
            || $matches('/\b(healthcare|clinic|hospital|medical|medicine|medicines|doctor|dental|pharma|pharmacy|diagnostic|physio|wellness)\b/u', $all)) {
            return 'healthcare';
        }
        if ($matches('/\b(restaurant|food|cafe|caf[eé]|bakery|catering|diner|eatery|takeaway|kitchen)\b/u', $category)
            || $matches('/\b(restaurant|cafe|caf[eé]|bakery|catering|diner|eatery|takeaway)\b/u', $all)) {
            return 'restaurant';
        }
        if ($matches('/\b(creative|advertis\w*|design|agency|marketing|branding|photography|media|studio|digital)\b/u', $category)
            || $matches('/\b(creative agency|advertising agency|advertise|graphic design|branding|photography studio|marketing agency)\b/u', $all)) {
            return 'creative';
        }
        if ($matches('/\b(manufactur\w*|factory|industrial|steel|metal|fabricat\w*|machinery|engineering|production|furniture|supplier|wholesale)\b/u', $category)
            || $matches('/\b(manufactur\w*|factory|industrial|steel|metal|fabricat\w*|machinery|engineering|production|custom furniture|steel furniture)\b/u', $all)) {
            return 'manufacturer';
        }

        return 'general';
    }

    /** Keep a stable variation per business so sites in the same category aren't identical. */
    private function layoutVariantForProfile(array $profile): int
    {
        $identity = mb_strtolower(trim((string) ($profile['business_name'] ?? '')) . '|' . trim((string) ($profile['category'] ?? '')));
        return (abs(crc32($identity)) % 2) + 1;
    }

    /** Select a visual direction from the owner's business category. */
    private function themeFor(string $category): string
    {
        $category = mb_strtolower(trim($category));

        return match (true) {
            str_contains($category, 'steel'),
            str_contains($category, 'metal'),
            str_contains($category, 'fabricat'),
            str_contains($category, 'engineering'),
            str_contains($category, 'manufactur') => 'industrial',
            str_contains($category, 'food'),
            str_contains($category, 'restaurant'),
            str_contains($category, 'cafe'),
            str_contains($category, 'bakery') => 'warm',
            str_contains($category, 'health'),
            str_contains($category, 'medical'),
            str_contains($category, 'pharma'),
            str_contains($category, 'clinic') => 'health',
            str_contains($category, 'advert'),
            str_contains($category, 'market'),
            str_contains($category, 'design'),
            str_contains($category, 'creative') => 'creative',
            default => 'modern_indigo',
        };
    }

    private function approvedProfile(Business $business): array
    {
        $facts = $business->facts()
            ->where('review_status', 'confirmed')
            ->whereIn('source_kind', ['owner_input', 'document', 'owner_link'])
            ->where(function ($query) {
                $query->whereNull('is_conflicting')->orWhere('is_conflicting', false);
            })
            ->get();

        $values = [];
        foreach ($facts as $fact) {
            $key = strtolower(trim((string) $fact->fact_key));
            $value = trim((string) ($fact->confirmed_value ?: $fact->value));
            if ($key === '' || $value === '') {
                continue;
            }
            $values[$key][] = $value;
        }

        $first = static fn (array $keys): ?string => self::firstValue($values, $keys);
        $services = $this->uniqueValues($values, ['service', 'services', 'offering', 'offerings']);
        $products = $this->uniqueValues($values, ['product', 'products']);
        $contact = [];
        foreach ([
            'Phone' => ['phone', 'phone_number', 'mobile'],
            'Email' => ['email', 'email_address'],
            'Address' => ['address', 'business_address'],
            'Website' => ['website', 'website_url'],
        ] as $label => $keys) {
            $value = $first($keys);
            if ($value) {
                $contact[$label] = $value;
            }
        }

        $social = [];
        foreach (['instagram', 'facebook', 'linkedin', 'youtube', 'tiktok', 'x', 'google_business'] as $platform) {
            $value = $first([$platform.'_url']);
            if ($value) {
                $social[ucfirst(str_replace('_', ' ', $platform))] = $value;
            }
        }

        return [
            'business_name' => trim((string) $business->business_name) ?: 'Business',
            'city' => trim((string) $business->city),
            'category' => trim((string) $business->category),
            'description' => trim((string) $business->description),
            'services' => $services,
            'products' => $products,
            'contact' => $contact,
            'social' => $social,
        ];
    }

    private static function firstValue(array $values, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (! empty($values[$key][0])) {
                return $values[$key][0];
            }
        }
        return null;
    }

    private function uniqueValues(array $values, array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            foreach ($values[$key] ?? [] as $value) {
                if (! in_array($value, $result, true)) {
                    $result[] = $value;
                }
            }
        }
        return array_slice($result, 0, 20);
    }

    private function templatePages(array $profile): array
    {
        $name = $profile['business_name'];
        $description = $profile['description'];
        $location = trim(implode(', ', array_filter([$profile['city']])));
        $category = $profile['category'];
        $intro = $description !== ''
            ? $description
            : 'Explore the business information and contact details provided by the owner.';

        return [
            'home' => [
                'label' => 'Home',
                'eyebrow' => $category !== '' ? $category : 'Business website',
                'headline' => 'Welcome to '.$name,
                'intro' => $intro,
                'location' => $location,
            ],
            'about' => [
                'label' => 'About',
                'headline' => 'About '.$name,
                'body' => $description !== ''
                    ? $description
                    : 'More information about this business will be added when the owner provides it.',
                'intro' => $location !== '' ? 'Based in '.$location.'.' : 'Business information supplied by the owner.',
            ],
            'services' => [
                'label' => 'Services',
                'headline' => 'What we offer',
                'intro' => 'The following offerings are included only when supported by owner-approved information.',
                'items' => array_map(static fn ($item) => ['name' => $item], $profile['services']),
                'products' => array_map(static fn ($item) => ['name' => $item], $profile['products']),
                'empty_message' => 'Service details have not been confirmed yet. Contact the business for more information.',
            ],
            'contact' => [
                'label' => 'Contact',
                'headline' => 'Get in touch',
                'intro' => 'Use the contact details shared by the business owner.',
                'details' => $profile['contact'],
                'social' => $profile['social'],
                'empty_message' => 'Contact details have not been provided yet.',
            ],
        ];
    }

    private function tryGeminiCopy(array $profile): ?array
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            return null;
        }

        $prompt = "You are writing concise draft website copy. Return JSON only.\n"
            ."Create copy for exactly four pages: home, about, services, contact.\n"
            ."Only rephrase the supplied facts. Do not add services, products, achievements, guarantees, prices, years, client names, certifications, statistics, addresses, phone numbers, or claims that are not present.\n"
            ."Keep all business-specific statements factual and conservative. If details are missing, use neutral wording.\n"
            ."Return this shape: {\"pages\":{\"home\":{\"headline\":\"...\",\"intro\":\"...\"},\"about\":{\"headline\":\"...\",\"body\":\"...\"},\"services\":{\"headline\":\"...\",\"intro\":\"...\"},\"contact\":{\"headline\":\"...\",\"intro\":\"...\"}}}\n"
            ."Approved business information:\n".json_encode($profile, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        try {
            $response = Http::acceptJson()
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->connectTimeout(10)
                ->timeout(35)
                ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                    'model' => config('services.gemini.model', 'gemini-3.5-flash-lite'),
                    'input' => $prompt,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();
            $texts = [];
            foreach (($payload['steps'] ?? []) as $step) {
                if (($step['type'] ?? '') !== 'model_output') {
                    continue;
                }
                foreach (($step['content'] ?? []) as $block) {
                    if (($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null)) {
                        $texts[] = $block['text'];
                    }
                }
            }
            if ($texts === [] && is_string($payload['output_text'] ?? null)) {
                $texts[] = $payload['output_text'];
            }
            $text = trim(implode("\n", $texts));
            $text = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $text) ?? $text;
            $decoded = json_decode($text, true);
            if (! is_array($decoded)) {
                $start = strpos($text, '{');
                $end = strrpos($text, '}');
                if ($start !== false && $end !== false && $end > $start) {
                    $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
                }
            }
            $pages = $decoded['pages'] ?? null;
            if (! is_array($pages)) {
                return null;
            }
            foreach (['home', 'about', 'services', 'contact'] as $required) {
                if (! isset($pages[$required]) || ! is_array($pages[$required])) {
                    return null;
                }
            }
            return $pages;
        } catch (Throwable) {
            return null;
        }
    }
}
