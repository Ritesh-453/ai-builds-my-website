<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $business->business_name }} | Research</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
<main class="mx-auto max-w-6xl px-5 py-10">
    <a href="{{ route('businesses.index') }}" class="text-sm text-indigo-300">← Dashboard</a>
    <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
        <div><p class="text-sm font-semibold text-indigo-400">BUSINESS RESEARCH</p><h1 class="mt-2 text-3xl font-bold">{{ $business->business_name }}</h1><p class="mt-2 text-slate-400">{{ $business->city }} @if($business->category) · {{ $business->category }} @endif</p></div>
        <form method="POST" action="{{ route('businesses.research', $business) }}">@csrf<button class="rounded-lg bg-indigo-600 px-5 py-3 font-semibold hover:bg-indigo-500">Run research →</button></form>
        <a href="{{ route('businesses.website.show', $business) }}"
        class="rounded-lg bg-emerald-600 px-5 py-3 font-semibold text-white hover:bg-emerald-500">
            Website Builder →
</a>
    </div>
    @if (session('success'))<div class="mt-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-emerald-300">{{ session('success') }}</div>@endif
    @if (session('warning'))<div class="mt-6 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-amber-200">{{ session('warning') }}</div>@endif

    @php($latestRun = $business->researchRuns->first())
    @if($latestRun)
        <section class="mt-8 rounded-2xl border border-slate-800 bg-slate-900 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-semibold">Latest research report</h2><span class="rounded-full bg-slate-800 px-3 py-1 text-xs">{{ strtoupper($latestRun->status) }}</span></div>
            @if($latestRun->summary)<div class="prose prose-invert mt-5 max-w-none whitespace-pre-wrap text-sm leading-7">{{ $latestRun->summary }}</div>@else<p class="mt-4 text-sm text-slate-400">No web research summary was returned.</p>@endif
            @if($latestRun->citations)<h3 class="mt-6 font-semibold">Web citations</h3><ul class="mt-2 space-y-2">@foreach($latestRun->citations as $citation)<li><a class="break-all text-sm text-indigo-300 underline" href="{{ $citation['url'] }}" target="_blank" rel="noopener noreferrer">{{ $citation['title'] ?? $citation['url'] }}</a></li>@endforeach</ul>@endif
            @if($latestRun->error_message)<div class="mt-5 whitespace-pre-wrap rounded-lg bg-amber-500/10 p-4 text-sm text-amber-200">{{ $latestRun->error_message }}</div>@endif
        </section>
    @endif

    @php($facts = $business->facts()->latest()->get())
    <section class="mt-8 rounded-2xl border border-slate-800 bg-slate-900 p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-indigo-400">STEP 4</p>
                <h2 class="mt-1 text-xl font-semibold">Fact verification</h2>
                <p class="mt-1 text-sm text-slate-400">Review individual claims and their evidence before using them on a website.</p>
            </div>
            <form method="POST" action="{{ route('businesses.facts.extract', $business) }}">
                @csrf
                <button class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold hover:bg-indigo-500">Extract facts for review →</button>
            </form>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-800 bg-slate-950 p-4"><p class="text-xs text-slate-400">Needs review</p><p class="mt-1 text-2xl font-bold">{{ $facts->where('review_status', 'needs_review')->count() }}</p></div>
            <div class="rounded-xl border border-slate-800 bg-slate-950 p-4"><p class="text-xs text-slate-400">Confirmed</p><p class="mt-1 text-2xl font-bold text-emerald-300">{{ $facts->where('review_status', 'confirmed')->count() }}</p></div>
            <div class="rounded-xl border border-slate-800 bg-slate-950 p-4"><p class="text-xs text-slate-400">Conflicting fields</p><p class="mt-1 text-2xl font-bold text-amber-300">{{ $facts->where('is_conflicting', true)->pluck('fact_key')->unique()->count() }}</p></div>
        </div>

        <p class="mt-4 text-xs text-slate-500">AI extraction confidence measures how clearly a value was read; it is not proof that the claim is true. Only the business owner can confirm a fact.</p>

        <div class="mt-5 space-y-4">
            @forelse($facts as $fact)
                <article class="rounded-xl border {{ $fact->is_conflicting ? 'border-amber-500/50' : 'border-slate-800' }} bg-slate-950 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold">{{ $fact->label }}</h3>
                            <p class="mt-1 text-sm text-slate-300">{{ $fact->display_value }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            @if($fact->is_conflicting)<span class="rounded-full bg-amber-500/15 px-3 py-1 text-amber-300">Conflict detected</span>@endif
                            @if($fact->review_status === 'confirmed')<span class="rounded-full bg-emerald-500/15 px-3 py-1 text-emerald-300">Owner confirmed</span>
                            @elseif($fact->review_status === 'rejected')<span class="rounded-full bg-slate-700 px-3 py-1 text-slate-300">Rejected</span>
                            @else<span class="rounded-full bg-indigo-500/15 px-3 py-1 text-indigo-300">Needs review</span>@endif
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                        <span>Source: {{ $fact->source_label ?: $fact->source_kind }}</span>
                        <span>Type: {{ str_replace('_', ' ', $fact->source_kind) }}</span>
                        @if(!is_null($fact->extraction_confidence))<span>Extraction confidence: {{ number_format($fact->extraction_confidence * 100) }}%</span>@endif
                    </div>
                    @if($fact->source_url)<a href="{{ $fact->source_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 block break-all text-xs text-indigo-300 underline">{{ $fact->source_url }}</a>@endif
                    @if($fact->evidence)<details class="mt-3"><summary class="cursor-pointer text-xs text-indigo-300">View supporting evidence</summary><p class="mt-2 whitespace-pre-wrap text-xs leading-5 text-slate-400">{{ $fact->evidence }}</p></details>@endif
                    @if($fact->review_note)<p class="mt-2 text-xs text-slate-400">Review note: {{ $fact->review_note }}</p>@endif

                    @if($fact->review_status !== 'rejected')
                        <div class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-800 pt-4">
                            <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}" class="flex min-w-[240px] flex-1 flex-wrap gap-2">
                                @csrf
                                <input type="hidden" name="decision" value="confirm">
                                <input type="text" name="confirmed_value" value="{{ $fact->display_value }}" required maxlength="5000" aria-label="Confirmed value" class="min-w-[200px] flex-1 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                                <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold hover:bg-emerald-600">Confirm value</button>
                            </form>
                            @if($fact->review_status !== 'confirmed')
                                <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}">
                                    @csrf<input type="hidden" name="decision" value="reject">
                                    <button class="rounded-lg border border-slate-700 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">Reject</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-700 p-8 text-center">
                    <p class="font-medium">No facts extracted yet</p>
                    <p class="mt-1 text-sm text-slate-400">Run research first, then select “Extract facts for review”.</p>
                </div>
            @endforelse
        </div>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6"><h2 class="text-xl font-semibold">Uploaded files</h2><div class="mt-4 space-y-4">
            @forelse($business->documents as $document)
                <div class="border-b border-slate-800 pb-4 last:border-0"><div class="flex flex-wrap justify-between gap-2"><p class="font-medium">{{ $document->original_name }}</p><span class="text-xs text-slate-400">{{ $document->processing_status }}</span></div>
                @if($document->error_message)<p class="mt-2 text-sm text-amber-300">{{ $document->error_message }}</p>@endif
                @if($document->extracted_text)<details class="mt-2"><summary class="cursor-pointer text-sm text-indigo-300">View extracted text</summary><pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap text-xs text-slate-300">{{ $document->extracted_text }}</pre></details>@elseif($document->file_type === 'photo')<p class="mt-2 text-xs text-slate-400">Private image asset retained. {{ $document->extraction_metadata['visual_analysis_note'] ?? 'Visual description is unavailable for this file.' }}</p>@endif
                </div>
            @empty<p class="text-sm text-slate-400">No files uploaded.</p>@endforelse
        </div></section>

        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-6"><h2 class="text-xl font-semibold">Business sources</h2><div class="mt-4 space-y-4">
            @forelse($business->sources as $source)
                <div class="border-b border-slate-800 pb-4 last:border-0"><div class="flex flex-wrap justify-between gap-2"><p class="font-medium">{{ $source->label ?: ucfirst(str_replace('_', ' ', $source->type)) }}</p><span class="text-xs text-slate-400">{{ $source->access_status }}</span></div><a href="{{ $source->url }}" target="_blank" rel="noopener noreferrer" class="mt-1 block break-all text-xs text-indigo-300">{{ $source->url }}</a>
                @if($source->error_message)<p class="mt-2 text-sm text-amber-300">{{ $source->error_message }}</p>@endif
                @if($source->content_excerpt)<details class="mt-2"><summary class="cursor-pointer text-sm text-indigo-300">View extracted page text</summary><pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap text-xs text-slate-300">{{ $source->content_excerpt }}</pre></details>@endif
                </div>
            @empty<p class="text-sm text-slate-400">No source links added.</p>@endforelse
        </div></section>
    </div>
</main>
</body></html>
