<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessController extends Controller
{
    public function index()
    {
        $businesses = Business::withCount(['sources', 'documents'])->latest()->get();
        return view('businesses.index', compact('businesses'));
    }

    public function create()
    {
        return view('businesses.create');
    }

    public function show(Business $business)
    {
        $business->load([
            'sources' => fn ($query) => $query->latest(),
            'documents' => fn ($query) => $query->latest(),
            'researchRuns' => fn ($query) => $query->latest(),
        ]);

        return view('businesses.show', compact('business'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'website_url' => ['nullable', 'url', 'max:2048'],
            'google_business_url' => ['nullable', 'url', 'max:2048'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'url', 'max:2048'],
            'files' => ['sometimes', 'nullable', 'array', 'max:10'],
            'files.*' => ['nullable', 'file', 'max:20480', 'mimes:pdf,csv,xls,xlsx,jpg,jpeg,png,webp'],
        ]);

        $business = DB::transaction(function () use ($data, $request) {
            $business = Business::create([
                'business_name' => $data['business_name'],
                'city' => $data['city'],
                'category' => $data['category'] ?? null,
                'description' => $data['description'] ?? null,
                'website_url' => $data['website_url'] ?? null,
                'google_business_url' => $data['google_business_url'] ?? null,
            ]);

            $directSources = [
                'website' => ['Website', $data['website_url'] ?? null],
                'google_business' => ['Google Business', $data['google_business_url'] ?? null],
            ];
            $platforms = [
                'instagram' => 'Instagram', 'facebook' => 'Facebook',
                'linkedin' => 'LinkedIn', 'youtube' => 'YouTube',
                'tiktok' => 'TikTok', 'x' => 'X',
            ];
            foreach ($platforms as $key => $label) {
                $directSources[$key] = [$label, $data['social_links'][$key] ?? null];
            }

            foreach ($directSources as $type => [$label, $url]) {
                if (filled($url)) {
                    $business->sources()->create([
                        'type' => $type, 'label' => $label,
                        'url' => $url, 'access_status' => 'pending',
                    ]);
                }
            }

            foreach ($request->file('files', []) as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                $fileType = match (true) {
                    in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) => 'photo',
                    in_array($extension, ['csv', 'xls', 'xlsx'], true) => 'price_list',
                    default => 'document',
                };
                $path = $file->store("businesses/{$business->id}", 'private');
                $business->documents()->create([
                    'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'stored_path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                    'file_type' => $fileType,
                    'processing_status' => 'pending',
                ]);
            }

            return $business;
        });

        return redirect()->route('businesses.show', $business)
            ->with('success', 'Business profile saved successfully. You can now run research.');
    }
}
