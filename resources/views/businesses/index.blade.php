<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | AI Builds My Website</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
<main class="mx-auto max-w-6xl px-5 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><p class="text-sm font-semibold text-indigo-400">AI BUILDS MY WEBSITE</p><h1 class="mt-2 text-3xl font-bold">Your businesses</h1><p class="mt-2 text-slate-400">Manage profiles, source links and research.</p></div>
        <a href="{{ route('businesses.create') }}" class="rounded-lg bg-indigo-600 px-5 py-3 font-semibold hover:bg-indigo-500">+ Add business</a>
    </div>
    @if (session('success'))<div class="mt-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-emerald-300">{{ session('success') }}</div>@endif
    @if (session('warning'))<div class="mt-6 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-amber-200">{{ session('warning') }}</div>@endif
    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5"><p class="text-sm text-slate-400">Total businesses</p><p class="mt-2 text-3xl font-bold">{{ $businesses->count() }}</p></div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5"><p class="text-sm text-slate-400">Source links</p><p class="mt-2 text-3xl font-bold">{{ $businesses->sum('sources_count') }}</p></div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5"><p class="text-sm text-slate-400">Uploaded files</p><p class="mt-2 text-3xl font-bold">{{ $businesses->sum('documents_count') }}</p></div>
    </div>
    <div class="mt-8 space-y-4">
        @forelse ($businesses as $business)
            <article class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <div class="flex flex-wrap items-start justify-between gap-4"><div><h2 class="text-xl font-semibold">{{ $business->business_name }}</h2><p class="mt-1 text-sm text-slate-400">{{ $business->city }} @if($business->category) · {{ $business->category }} @endif</p></div><span class="rounded-full bg-amber-400/10 px-3 py-1 text-xs text-amber-300">{{ ucfirst($business->status) }}</span></div>
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4"><div class="flex flex-wrap gap-5 text-sm text-slate-400"><span>{{ $business->sources_count }} source links</span><span>{{ $business->documents_count }} uploaded files</span><span>Created {{ $business->created_at->format('d M Y') }}</span></div><a href="{{ route('businesses.show', $business) }}" class="rounded-lg border border-indigo-500/50 px-4 py-2 text-sm font-medium text-indigo-300 hover:bg-indigo-500/10">View research →</a></div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-700 bg-slate-900/50 px-6 py-16 text-center"><h2 class="text-xl font-semibold">No businesses yet</h2><p class="mt-2 text-slate-400">Add your first business to begin.</p><a href="{{ route('businesses.create') }}" class="mt-5 inline-block rounded-lg bg-indigo-600 px-5 py-3 font-semibold">Add your first business</a></div>
        @endforelse
    </div>
</main>
</body></html>
