<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessWebsite;
use App\Services\WebsiteGeneration\WebsiteGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BusinessWebsiteController extends Controller
{
    public function show(Business $business): View
    {
        $website = BusinessWebsite::where('business_id', $business->id)->first();
        $page = (string) request()->query('page', 'home');
        if (! in_array($page, ['home', 'about', 'services', 'contact'], true)) {
            $page = 'home';
        }

        return view('business-websites.show', compact('business', 'website', 'page'));
    }

    public function generate(Business $business, WebsiteGenerationService $generator): RedirectResponse
    {
        $website = $generator->generate($business);
        $message = $website->generation_source === 'gemini'
            ? 'Website draft generated with Gemini copy and approved business information.'
            : 'Website draft generated using the safe template. Gemini was unavailable, so no unsupported AI claims were added.';

        return redirect()->route('businesses.website.show', $business)->with('success', $message);
    }

    public function edit(Business $business): View|RedirectResponse
    {
        $website = BusinessWebsite::where('business_id', $business->id)->first();
        if (! $website) {
            return redirect()->route('businesses.website.show', $business)
                ->with('warning', 'Generate a website draft before opening the editor.');
        }

        return view('business-websites.edit', compact('business', 'website'));
    }

    public function update(Request $request, Business $business): RedirectResponse
    {
        $website = BusinessWebsite::where('business_id', $business->id)->firstOrFail();

        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:160'],
            'theme' => ['required', 'in:modern_indigo,industrial,warm,health,creative'],
            'home_eyebrow' => ['nullable', 'string', 'max:100'],
            'home_headline' => ['required', 'string', 'max:180'],
            'home_intro' => ['required', 'string', 'max:1200'],
            'about_headline' => ['required', 'string', 'max:180'],
            'about_intro' => ['nullable', 'string', 'max:500'],
            'about_body' => ['nullable', 'string', 'max:3000'],
            'services_headline' => ['required', 'string', 'max:180'],
            'services_intro' => ['nullable', 'string', 'max:1000'],
            'service_items_text' => ['nullable', 'string', 'max:4000'],
            'contact_headline' => ['required', 'string', 'max:180'],
            'contact_intro' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'contact_website' => ['nullable', 'url', 'max:500'],
            'social_instagram' => ['nullable', 'url', 'max:500'],
            'social_facebook' => ['nullable', 'url', 'max:500'],
            'social_linkedin' => ['nullable', 'url', 'max:500'],
            'social_youtube' => ['nullable', 'url', 'max:500'],
            'portfolio_images' => ['sometimes', 'nullable', 'array', 'max:8'],
            'portfolio_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_portfolio' => ['sometimes', 'nullable', 'array', 'max:8'],
            'remove_portfolio.*' => ['string', 'max:500'],
        ]);

        $content = $website->content ?? [];
        $pages = $content['pages'] ?? [];
        $home = $pages['home'] ?? [];
        $about = $pages['about'] ?? [];
        $services = $pages['services'] ?? [];
        $contact = $pages['contact'] ?? [];

        $content['site_name'] = trim($validated['site_name']);
        $content['theme'] = $validated['theme'];
        $home['eyebrow'] = trim((string) ($validated['home_eyebrow'] ?? ''));
        $home['headline'] = trim($validated['home_headline']);
        $home['intro'] = trim($validated['home_intro']);
        $about['headline'] = trim($validated['about_headline']);
        $about['intro'] = trim((string) ($validated['about_intro'] ?? ''));
        $about['body'] = trim((string) ($validated['about_body'] ?? ''));
        $services['headline'] = trim($validated['services_headline']);
        $services['intro'] = trim((string) ($validated['services_intro'] ?? ''));
        $lines = preg_split('/\R/u', (string) ($validated['service_items_text'] ?? '')) ?: [];
        $serviceItems = array_values(array_unique(array_filter(array_map('trim', $lines), static fn ($value) => $value !== '')));
        $services['items'] = array_map(static fn ($name) => ['name' => $name], array_slice($serviceItems, 0, 30));
        $services['products'] = [];
        $services['empty_message'] = 'Service details have not been added yet. Contact the business for more information.';

        $contact['headline'] = trim($validated['contact_headline']);
        $contact['intro'] = trim((string) ($validated['contact_intro'] ?? ''));
        $contact['details'] = array_filter([
            'Phone' => trim((string) ($validated['contact_phone'] ?? '')),
            'Email' => trim((string) ($validated['contact_email'] ?? '')),
            'Address' => trim((string) ($validated['contact_address'] ?? '')),
            'Website' => trim((string) ($validated['contact_website'] ?? '')),
        ], static fn ($value) => $value !== '');
        $contact['social'] = array_filter([
            'Instagram' => trim((string) ($validated['social_instagram'] ?? '')),
            'Facebook' => trim((string) ($validated['social_facebook'] ?? '')),
            'Linkedin' => trim((string) ($validated['social_linkedin'] ?? '')),
            'YouTube' => trim((string) ($validated['social_youtube'] ?? '')),
        ], static fn ($value) => $value !== '');

        $pages['home'] = $home;
        $pages['about'] = $about;
        $pages['services'] = $services;
        $pages['contact'] = $contact;
        $content['pages'] = $pages;

        $portfolio = is_array($content['portfolio'] ?? null) ? $content['portfolio'] : [];
        $remove = $validated['remove_portfolio'] ?? [];
        foreach ($portfolio as $path) {
            if (in_array($path, $remove, true)) {
                Storage::disk('public_assets')->delete($path);
            }
        }
        $portfolio = array_values(array_filter($portfolio, static fn ($path) => ! in_array($path, $remove, true)));

        foreach ($request->file('portfolio_images', []) as $image) {
            if (count($portfolio) >= 8) {
                break;
            }
            $portfolio[] = $image->store('business-websites/'.$business->id, 'public_assets');
        }
        $content['portfolio'] = array_slice(array_values(array_unique($portfolio)), 0, 8);
        $content['last_edited_at'] = now()->toIso8601String();

        $wasPublished = $website->status === 'published';
        $website->content = $content;
        if ($wasPublished) {
            $website->status = 'draft';
            $website->published_at = null;
        }
        $website->save();

        $message = $wasPublished
            ? 'Changes saved as a draft. Publish the website again to make the updated version public.'
            : 'Website changes saved. Review the updated draft before publishing.';

        return redirect()->route('businesses.website.show', $business)->with('success', $message);
    }

    public function publish(Business $business): RedirectResponse
    {
        $website = BusinessWebsite::where('business_id', $business->id)->firstOrFail();
        $content = $website->content ?? [];
        if (empty($content['pages']['home']) || empty($content['site_name'])) {
            return redirect()->route('businesses.website.show', $business)
                ->with('warning', 'Generate and save a website draft before publishing.');
        }

        $slug = trim((string) $website->slug);
        if ($slug === '') {
            $base = Str::slug((string) ($content['site_name'] ?? $business->business_name));
            $base = Str::limit($base !== '' ? $base : 'business-'.$business->id, 145, '');
            $slug = $base;
            $suffix = 2;
            while (BusinessWebsite::where('slug', $slug)->where('id', '!=', $website->id)->exists()) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }
        }

        $website->slug = $slug;
        $website->status = 'published';
        $website->published_at = now();
        $website->save();

        return redirect()->route('businesses.website.show', $business)
            ->with('success', 'Website published successfully: '.route('public.websites.show', ['slug' => $website->slug]));
    }

    public function unpublish(Business $business): RedirectResponse
    {
        $website = BusinessWebsite::where('business_id', $business->id)->firstOrFail();
        $website->status = 'draft';
        $website->published_at = null;
        $website->save();

        return redirect()->route('businesses.website.show', $business)
            ->with('success', 'Website unpublished. Its public URL will no longer display the site.');
    }
}
