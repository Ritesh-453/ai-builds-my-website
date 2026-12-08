<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Business | AI Builds My Website</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <main class="mx-auto max-w-5xl px-5 py-10">
        <a href="{{ route('businesses.index') }}"
           class="text-sm text-indigo-300 hover:text-indigo-200">
            ← Back to dashboard
        </a>

        <div class="mt-8 mb-8">
            <p class="text-sm font-semibold text-indigo-400">
                AI BUILDS MY WEBSITE
            </p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">
                Tell us about your business
            </h1>
            <p class="mt-2 text-slate-400">
                Add your business details, online presence and existing files.
                We'll use these as research sources.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-200">
                Please fix the following:
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('businesses.store') }}"
              method="POST" enctype="multipart/form-data"
              class="space-y-6">
            @csrf

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                <h2 class="text-lg font-semibold">Business information</h2>
                <p class="mt-1 text-sm text-slate-400">
                    Start with the basic details.
                </p>

                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm">Business name *</label>
                        <input name="business_name" required
                               value="{{ old('business_name') }}"
                               placeholder="e.g. Sunrise Bakery"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-4 py-3 text-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm">City *</label>
                        <input name="city" required value="{{ old('city') }}"
                               placeholder="e.g. Mumbai"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-4 py-3 text-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm">Business category</label>
                        <input name="category" value="{{ old('category') }}"
                               placeholder="e.g. Bakery, Restaurant, Clinic"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-4 py-3 text-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm">Business website</label>
                        <input type="url" name="website_url"
                               value="{{ old('website_url') }}"
                               placeholder="https://example.com"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-4 py-3 text-white">
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm">Business description</label>
                        <textarea name="description" rows="3"
                                  placeholder="Briefly describe your business..."
                                  class="w-full rounded-lg border border-slate-700 bg-slate-950 px-4 py-3 text-white">{{ old('description') }}</textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                <h2 class="text-lg font-semibold">Online presence</h2>
                <p class="mt-1 text-sm text-slate-400">
                    Add any links you have. All links are optional.
                </p>

                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    @foreach ([
                        'instagram' => 'Instagram',
                        'facebook' => 'Facebook',
                        'linkedin' => 'LinkedIn',
                        'youtube' => 'YouTube',
                        'tiktok' => 'TikTok',
                        'x' => 'X (Twitter)'
                    ] as $key => $label)
                        <div>
                            <label class="mb-2 block text-sm">{{ $label }}</label>
                            <input type="url" name="social_links[{{ $key }}]"
                                   value="{{ old('social_links.'.$key) }}"
                                   placeholder="https://..."
                                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-4 py-3 text-white">
                        </div>
                    @endforeach

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm">Google Business listing URL</label>
                        <input type="url" name="google_business_url"
                               value="{{ old('google_business_url') }}"
                               placeholder="Paste Google Maps or Business listing URL"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-4 py-3 text-white">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                <h2 class="text-lg font-semibold">Upload business files</h2>
                <p class="mt-1 text-sm text-slate-400">
                    Up to 10 files, 20 MB each. PDF, Excel, CSV and images.
                </p>

                <input type="file" name="files[]" multiple
                       accept=".pdf,.csv,.xls,.xlsx,.jpg,.jpeg,.png,.webp"
                       class="mt-5 block w-full rounded-lg border border-slate-700 bg-slate-950 p-4 text-sm text-slate-300">

                <p class="mt-3 text-xs text-slate-500">
                    Files are stored privately. Document extraction will be
                    handled in the research and extraction stage.
                </p>
            </section>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('businesses.index') }}"
                   class="text-sm text-slate-400 hover:text-white">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-7 py-3 font-semibold text-white hover:bg-indigo-500">
                    Save business details →
                </button>
            </div>
        </form>
    </main>
</body>
</html>
