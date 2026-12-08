@php
    $content = $website->content ?? [];
    $pages = $content['pages'] ?? [];
    $home = $pages['home'] ?? [];
    $about = $pages['about'] ?? [];
    $services = $pages['services'] ?? [];
    $contact = $pages['contact'] ?? [];
    $details = $contact['details'] ?? [];
    $social = $contact['social'] ?? [];
    $serviceNames = [];
    foreach (array_merge($services['items'] ?? [], $services['products'] ?? []) as $item) {
        $serviceNames[] = is_array($item) ? ($item['name'] ?? $item['label'] ?? '') : $item;
    }
    $portfolio = $content['portfolio'] ?? [];
    $theme = $content['theme'] ?? 'modern_indigo';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit {{ $content['site_name'] ?? $business->business_name }} | Website Builder</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f6fb;color:#172033;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif}.top{background:#111827;color:white;padding:13px 24px;display:flex;justify-content:space-between;align-items:center;gap:14px}.top a{color:#dbe4ff}.wrap{max-width:1240px;margin:28px auto;padding:0 20px}.heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:22px}.heading h1{margin:0;font-size:28px;letter-spacing:-.04em}.muted{color:#667085;font-size:14px}.layout{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(300px,.85fr);gap:22px;align-items:start}.panel{background:#fff;border:1px solid #e3e8f1;border-radius:18px;padding:22px;box-shadow:0 12px 36px rgba(20,30,60,.05);margin-bottom:16px}.panel h2{margin:0 0 5px;font-size:18px}.panel p.help{margin:0 0 17px;color:#667085;font-size:13px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}.field{margin-bottom:13px}.field:last-child{margin-bottom:0}label{display:block;font-weight:700;font-size:12px;margin-bottom:7px;color:#344054}input,textarea,select{width:100%;border:1px solid #d7deea;background:#fff;border-radius:10px;padding:11px 12px;font:inherit;font-size:14px;color:#172033}textarea{min-height:96px;resize:vertical;line-height:1.5}.wide{grid-column:1/-1}.hint{font-size:11px;color:#7b8495;margin-top:5px}.btn{border:0;border-radius:10px;padding:12px 17px;background:#514fe5;color:white;font-weight:800;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.btn.secondary{background:#fff;color:#344054;border:1px solid #d7deea}.actions{display:flex;gap:10px;flex-wrap:wrap}.preview{position:sticky;top:18px}.mock{border:1px solid #e0e6f0;border-radius:16px;overflow:hidden;background:#fff}.mockbar{height:38px;background:#111827;color:#dbe4ff;font-size:11px;padding:12px 14px}.mocknav{padding:15px 18px;border-bottom:1px solid #edf0f5;font-size:13px;font-weight:800}.mockhero{padding:34px 22px;background:linear-gradient(135deg,#fff,#f0efff)}.mockhero small{color:#514fe5;font-weight:900;text-transform:uppercase;letter-spacing:.1em}.mockhero h2{font-size:31px;line-height:1.08;letter-spacing:-.05em;margin:13px 0}.mockhero p{color:#667085;line-height:1.6;font-size:13px}.mockcards{display:grid;grid-template-columns:1fr 1fr;gap:9px;padding:16px}.mockcard{border:1px solid #e5e9f1;border-radius:12px;padding:12px;font-size:12px;font-weight:700}.thumbs{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.thumb{border:1px solid #e3e8f1;border-radius:12px;overflow:hidden}.thumb img{width:100%;height:95px;object-fit:cover;display:block}.thumb label{padding:8px;display:flex;gap:6px;align-items:center;font-size:11px}.thumb input{width:auto}.alert{padding:12px 14px;border-radius:10px;background:#ecfdf3;color:#067647;margin-bottom:15px;font-size:13px}.error{color:#b42318;font-size:12px;margin-top:5px}.filebox{padding:14px;border:1px dashed #bdc7d7;border-radius:12px;background:#fafbfe}@media(max-width:900px){.layout{grid-template-columns:1fr}.preview{position:static;order:-1}.grid{grid-template-columns:1fr}.wide{grid-column:auto}.thumbs{grid-template-columns:repeat(2,1fr)}}
    </style>
</head>
<body>
<div class="top"><strong>WEBSITE EDITOR · {{ $business->business_name }}</strong><a href="{{ route('businesses.website.show', $business) }}">← Back to website preview</a></div>
<div class="wrap">
    <div class="heading"><div><h1>Edit your website</h1><p class="muted">Change the content, contact details, visual theme and portfolio images. Your changes remain a draft.</p></div></div>
    @if(session('success'))<div class="alert">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert" style="background:#fef3f2;color:#b42318">Please correct the highlighted form errors and save again.</div>@endif
    <div class="layout">
        <form method="POST" action="{{ route('businesses.website.update', $business) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <section class="panel">
                <h2>Brand and design</h2><p class="help">Set the displayed business name and overall website theme.</p>
                <div class="grid">
                    <div class="field"><label for="site_name">Website name</label><input id="site_name" name="site_name" value="{{ old('site_name', $content['site_name'] ?? $business->business_name) }}" data-live="site_name" required></div>
                    <div class="field"><label for="theme">Website theme</label><select id="theme" name="theme"><option value="modern_indigo" @selected(old('theme', $theme)==='modern_indigo')>Modern indigo</option><option value="industrial" @selected(old('theme', $theme)==='industrial')>Industrial</option><option value="warm" @selected(old('theme', $theme)==='warm')>Warm</option><option value="health" @selected(old('theme', $theme)==='health')>Healthcare</option><option value="creative" @selected(old('theme', $theme)==='creative')>Creative</option></select></div>
                </div>
            </section>
            <section class="panel">
                <h2>Home page</h2><p class="help">The first content visitors see when they open your website.</p>
                <div class="field"><label for="home_eyebrow">Small category label</label><input id="home_eyebrow" name="home_eyebrow" value="{{ old('home_eyebrow', $home['eyebrow'] ?? $business->category) }}"></div>
                <div class="field"><label for="home_headline">Main headline</label><input id="home_headline" name="home_headline" value="{{ old('home_headline', $home['headline'] ?? ('Welcome to '.$business->business_name)) }}" data-live="headline" required></div>
                <div class="field"><label for="home_intro">Introduction</label><textarea id="home_intro" name="home_intro" data-live="intro" required>{{ old('home_intro', $home['intro'] ?? $business->description) }}</textarea></div>
            </section>
            <section class="panel">
                <h2>About page</h2><p class="help">Describe the business using information you can stand behind.</p>
                <div class="field"><label for="about_headline">Heading</label><input id="about_headline" name="about_headline" value="{{ old('about_headline', $about['headline'] ?? ('About '.$business->business_name)) }}" required></div>
                <div class="field"><label for="about_intro">Short introduction</label><textarea name="about_intro" id="about_intro">{{ old('about_intro', $about['intro'] ?? '') }}</textarea></div>
                <div class="field"><label for="about_body">About the business</label><textarea name="about_body" id="about_body">{{ old('about_body', $about['body'] ?? $business->description) }}</textarea></div>
            </section>
            <section class="panel">
                <h2>Services and products</h2><p class="help">Enter one service or product per line. Remove an item by deleting its line.</p>
                <div class="field"><label for="services_headline">Section heading</label><input name="services_headline" id="services_headline" value="{{ old('services_headline', $services['headline'] ?? 'Our services') }}" required></div>
                <div class="field"><label for="services_intro">Short description</label><textarea name="services_intro" id="services_intro">{{ old('services_intro', $services['intro'] ?? '') }}</textarea></div>
                <div class="field"><label for="service_items_text">Services / products</label><textarea name="service_items_text" id="service_items_text" placeholder="Example:&#10;Custom fabrication&#10;Product design">{{ old('service_items_text', implode("\n", array_filter($serviceNames))) }}</textarea></div>
            </section>
            <section class="panel">
                <h2>Contact details</h2><p class="help">Only populated details will appear on the contact page.</p>
                <div class="grid">
                    <div class="field"><label for="contact_headline">Contact heading</label><input name="contact_headline" id="contact_headline" value="{{ old('contact_headline', $contact['headline'] ?? 'Get in touch') }}" required></div>
                    <div class="field"><label for="contact_phone">Phone</label><input name="contact_phone" id="contact_phone" value="{{ old('contact_phone', $details['Phone'] ?? '') }}"></div>
                    <div class="field"><label for="contact_email">Email</label><input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email', $details['Email'] ?? '') }}"></div>
                    <div class="field"><label for="contact_website">Website URL</label><input type="url" name="contact_website" id="contact_website" value="{{ old('contact_website', $details['Website'] ?? '') }}"></div>
                    <div class="field wide"><label for="contact_address">Address</label><input name="contact_address" id="contact_address" value="{{ old('contact_address', $details['Address'] ?? '') }}"></div>
                    <div class="field wide"><label for="contact_intro">Contact introduction</label><textarea name="contact_intro" id="contact_intro">{{ old('contact_intro', $contact['intro'] ?? 'Use the contact details below to reach the business.') }}</textarea></div>
                </div>
                <h3 style="font-size:14px;margin:18px 0 10px">Social links</h3>
                <div class="grid">
                    <div class="field"><label>Instagram URL</label><input type="url" name="social_instagram" value="{{ old('social_instagram', $social['Instagram'] ?? '') }}"></div>
                    <div class="field"><label>Facebook URL</label><input type="url" name="social_facebook" value="{{ old('social_facebook', $social['Facebook'] ?? '') }}"></div>
                    <div class="field"><label>LinkedIn URL</label><input type="url" name="social_linkedin" value="{{ old('social_linkedin', $social['Linkedin'] ?? '') }}"></div>
                    <div class="field"><label>YouTube URL</label><input type="url" name="social_youtube" value="{{ old('social_youtube', $social['YouTube'] ?? '') }}"></div>
                </div>
            </section>
            <section class="panel">
                <h2>Portfolio gallery</h2><p class="help">Choose up to eight images to display publicly in the website draft. Only selected images are shown.</p>
                @if(count($portfolio))
                    <div class="thumbs" style="margin-bottom:16px">
                        @foreach($portfolio as $path)
                            <div class="thumb"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public_assets')->url($path) }}" alt="Portfolio image"><label><input type="checkbox" name="remove_portfolio[]" value="{{ $path }}"> Remove image</label></div>
                        @endforeach
                    </div>
                @endif
                <div class="filebox"><label for="portfolio_images">Add portfolio images</label><input type="file" id="portfolio_images" name="portfolio_images[]" accept="image/jpeg,image/png,image/webp" multiple><div class="hint">JPG, PNG or WebP · 5 MB maximum per image · 8 images total</div></div>
                @error('portfolio_images.*')<div class="error">{{ $message }}</div>@enderror
            </section>
            <div class="panel actions"><button class="btn" type="submit">Save website changes</button><a class="btn secondary" href="{{ route('businesses.website.show', $business) }}">Cancel and preview</a></div>
        </form>
        <aside class="preview">
            <section class="panel"><h2>Live content preview</h2><p class="help">Headline and introduction update as you type. Save to apply all changes to the full website.</p>
                <div class="mock" id="live-preview"><div class="mockbar">Website draft preview · Not published</div><div class="mocknav" data-preview-name>{{ $content['site_name'] ?? $business->business_name }}</div><div class="mockhero"><small>{{ $home['eyebrow'] ?? $business->category }}</small><h2 data-preview-headline>{{ $home['headline'] ?? ('Welcome to '.$business->business_name) }}</h2><p data-preview-intro>{{ $home['intro'] ?? $business->description }}</p></div><div class="mockcards"><div class="mockcard">About</div><div class="mockcard">Services</div><div class="mockcard">Portfolio</div><div class="mockcard">Contact</div></div></div>
            </section>
            <section class="panel"><h2>Before publishing</h2><p class="help" style="margin-top:8px">Review all text, contact details and selected images. Your saved changes remain a private draft until Step 7 publishing is implemented.</p></section>
        </aside>
    </div>
</div>
<script>
(() => {
    const bind = (inputId, targetSelector) => {
        const input = document.getElementById(inputId);
        const target = document.querySelector(targetSelector);
        if (!input || !target) return;
        input.addEventListener('input', () => { target.textContent = input.value; });
    };
    bind('site_name', '[data-preview-name]');
    bind('home_headline', '[data-preview-headline]');
    bind('home_intro', '[data-preview-intro]');
})();
</script>
</body>
</html>
