@php
    $siteContent = $website?->content ?? [];
    $siteName = $siteContent['site_name'] ?? $business->business_name;
    $pages = $siteContent['pages'] ?? [];
    $portfolioImages = $siteContent['portfolio'] ?? [];
    $home = $pages['home'] ?? [];
    $about = $pages['about'] ?? [];
    $services = $pages['services'] ?? [];
    $contact = $pages['contact'] ?? [];
    $theme = $siteContent['theme'] ?? 'modern_indigo';
    $page = in_array($page, ['home', 'about', 'services', 'contact'], true) ? $page : 'home';
    $details = $contact['details'] ?? [];
    $social = $contact['social'] ?? [];
    $phone = $details['Phone'] ?? null;
    $email = $details['Email'] ?? null;
    $address = $details['Address'] ?? null;
    $phoneDigits = $phone ? preg_replace('/\D+/', '', (string) $phone) : '';
    $whatsApp = ($phone && str_starts_with(trim((string) $phone), '+') && strlen($phoneDigits) >= 10)
        ? 'https://wa.me/'.$phoneDigits : null;
    $serviceItems = array_merge($services['items'] ?? [], $services['products'] ?? []);
    $serviceItems = array_values(array_filter(array_map(static function ($item) {
        if (is_string($item)) return trim($item);
        if (is_array($item)) return trim((string) ($item['name'] ?? $item['label'] ?? ''));
        return '';
    }, $serviceItems)));
    $location = trim((string) ($home['location'] ?? $business->city ?? ''));
    $heroHeadline = $home['headline'] ?? ('Welcome to '.$siteName);
    $heroIntro = $home['intro'] ?? ($business->description ?: 'Explore the information shared by this business.');
    $navItems = ['home' => 'Home', 'about' => 'About', 'services' => 'Services', 'contact' => 'Contact'];
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $siteName) ?: 'BU', 0, 2));
    $categoryLabel = trim((string) ($business->category ?? ''));
    $layoutText = mb_strtolower(implode(' ', array_filter([$business->business_name, $business->category, $business->description])));
    $layout = $siteContent['layout'] ?? null;
        if (! in_array($layout, ['manufacturer', 'healthcare', 'restaurant', 'creative', 'general'], true)) {
            $layoutText = mb_strtolower(implode(' ', array_filter([
                $business->business_name,
                $business->category,
                $business->description,
            ])));
            $layout = 'general';
            if (preg_match('/\b(healthcare|clinic|hospital|medical|medicine|medicines|doctor|dental|pharma|pharmacy|diagnostic|physio|wellness)\b/u', $layoutText) === 1) {
                $layout = 'healthcare';
            } elseif (preg_match('/\b(restaurant|food|cafe|caf[eé]|bakery|catering|diner|eatery|takeaway)\b/u', $layoutText) === 1) {
                $layout = 'restaurant';
            } elseif (preg_match('/\b(creative|advertis\w*|design|agency|marketing|branding|photography|media|studio|digital)\b/u', $layoutText) === 1) {
                $layout = 'creative';
            } elseif (preg_match('/\b(manufactur\w*|factory|industrial|steel|metal|fabricat\w*|machinery|engineering|production|furniture|supplier|wholesale)\b/u', $layoutText) === 1) {
                $layout = 'manufacturer';
            }
        }
    if (! in_array($layout, ['manufacturer', 'healthcare', 'restaurant', 'creative', 'general'], true)) $layout = 'general';
    $layoutVariant = (int) ($siteContent['layout_variant'] ?? ((abs(crc32(mb_strtolower($business->business_name.'|'.$business->category))) % 2) + 1));
    $isPublicSite = false;
    $homeHref = route('businesses.website.show', ['business' => $business, 'page' => 'home']);
    $aboutHref = route('businesses.website.show', ['business' => $business, 'page' => 'about']);
    $servicesHref = route('businesses.website.show', ['business' => $business, 'page' => 'services']);
    $contactHref = route('businesses.website.show', ['business' => $business, 'page' => 'contact']);
    $portfolioHref = $homeHref.'#portfolio';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $heroIntro), 155) }}">
    <title>{{ $siteName }} | Website Draft</title>
    <style>
        :root{--ink:#172033;--muted:#65718a;--paper:#f7f8fc;--white:#fff;--line:#e7eaf1;--accent:#5756e8;--accent2:#8a7dff;--soft:#eeefff;--dark:#111827;--radius:24px;--shadow:0 22px 65px rgba(20,30,60,.09)}
        *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--paper);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}a{color:inherit;text-decoration:none}button{font:inherit}.theme-industrial{--accent:#d97725;--accent2:#f1a34e;--soft:#fff1df;--paper:#f5f5f3;--ink:#171b22}.theme-warm{--accent:#bb5538;--accent2:#ed9b5d;--soft:#fff0e7;--paper:#fffaf6;--ink:#33231e}.theme-health{--accent:#087f8c;--accent2:#45b9ad;--soft:#e3f6f4;--paper:#f4fbfb;--ink:#153038}.theme-creative{--accent:#635bdf;--accent2:#e46f9c;--soft:#f0edff;--paper:#f8f7ff;--ink:#1d1c38}
        .draftbar{background:#111827;color:#c9d0df;font-size:12px}.draftbar-inner{max-width:1240px;margin:auto;padding:10px 26px;display:flex;align-items:center;justify-content:space-between;gap:12px}.draft-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#f5b84d;margin-right:8px}.draft-actions{display:flex;align-items:center;gap:16px}.draft-actions a{color:#d8def0;text-decoration:underline;text-underline-offset:3px}.draft-actions form{margin:0}.regen{border:1px solid #47516b;border-radius:999px;padding:7px 12px;background:transparent;color:#fff;cursor:pointer}.site-header{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.9);backdrop-filter:blur(16px);border-bottom:1px solid rgba(224,228,238,.8)}.nav-wrap{max-width:1240px;margin:auto;padding:0 26px;height:82px;display:flex;align-items:center;justify-content:space-between;gap:24px}.brand{display:flex;align-items:center;gap:12px;min-width:0}.brand-mark{width:42px;height:42px;border-radius:14px;background:linear-gradient(135deg,var(--accent),var(--accent2));display:grid;place-items:center;color:white;font-size:14px;font-weight:900;letter-spacing:-.04em;box-shadow:0 8px 20px color-mix(in srgb,var(--accent) 25%,transparent)}.brand-name{font-weight:850;letter-spacing:-.04em;font-size:18px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:270px}.nav-links{display:flex;align-items:center;gap:30px}.nav-links a{font-size:13px;font-weight:700;color:#667085;transition:color .2s}.nav-links a:hover,.nav-links a.active{color:var(--accent)}.nav-cta,.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;border:0;border-radius:999px;padding:14px 20px;background:var(--accent);color:white;font-weight:800;font-size:13px;cursor:pointer;box-shadow:0 10px 24px color-mix(in srgb,var(--accent) 22%,transparent);transition:transform .2s,box-shadow .2s}.nav-cta:hover,.btn:hover{transform:translateY(-2px);box-shadow:0 14px 28px color-mix(in srgb,var(--accent) 30%,transparent)}.btn.secondary{background:white;color:var(--ink);box-shadow:inset 0 0 0 1px var(--line)}.menu-toggle{display:none;border:1px solid var(--line);background:white;border-radius:12px;padding:10px 12px;color:var(--ink);font-weight:800}
        .container{max-width:1240px;margin:auto;padding-left:26px;padding-right:26px}.hero{position:relative;overflow:hidden;padding:90px 0 82px;background:radial-gradient(circle at 82% 22%,color-mix(in srgb,var(--accent2) 20%,transparent),transparent 30%),linear-gradient(135deg,#fff 0%,var(--paper) 65%,var(--soft) 100%)}.hero-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:54px;align-items:center}.eyebrow{display:inline-flex;align-items:center;gap:9px;text-transform:uppercase;letter-spacing:.15em;font-size:10px;font-weight:900;color:var(--accent);background:var(--soft);border-radius:999px;padding:10px 14px}.eyebrow:before{content:"";width:7px;height:7px;border-radius:50%;background:var(--accent)}.hero h1{font-size:clamp(44px,6.2vw,76px);line-height:.99;letter-spacing:-.065em;margin:24px 0 22px;max-width:720px}.hero-copy{font-size:17px;line-height:1.85;color:var(--muted);max-width:610px}.hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:32px}.location-note{margin-top:26px;color:#7b8496;font-size:12px;display:flex;align-items:center;gap:8px}.location-note svg{width:15px;height:15px;color:var(--accent)}.hero-art{min-height:410px;position:relative;display:grid;place-items:center}.art-orb{position:absolute;width:360px;height:360px;border-radius:50%;background:linear-gradient(145deg,color-mix(in srgb,var(--accent) 17%,white),color-mix(in srgb,var(--accent2) 26%,white));filter:blur(1px)}.art-grid{position:absolute;inset:9% 4%;border-radius:34px;background-image:linear-gradient(color-mix(in srgb,var(--accent) 12%,transparent) 1px,transparent 1px),linear-gradient(90deg,color-mix(in srgb,var(--accent) 12%,transparent) 1px,transparent 1px);background-size:28px 28px;mask-image:radial-gradient(ellipse,black 20%,transparent 72%)}.art-card{position:relative;width:min(410px,90%);min-height:290px;padding:27px;border:1px solid rgba(255,255,255,.85);border-radius:30px;background:rgba(255,255,255,.78);backdrop-filter:blur(18px);box-shadow:0 35px 80px rgba(30,35,80,.15);transform:rotate(-3deg)}.art-card-top{display:flex;justify-content:space-between;align-items:center;color:#7a8294;font-size:11px;font-weight:800}.art-dots{display:flex;gap:5px}.art-dots i{width:7px;height:7px;border-radius:50%;background:var(--accent2)}.art-card h3{font-size:30px;line-height:1.05;letter-spacing:-.05em;margin:34px 0 10px;max-width:260px}.art-card p{color:#778196;font-size:13px;line-height:1.6;max-width:270px}.art-lines{display:flex;gap:8px;margin-top:24px}.art-lines span{height:9px;border-radius:99px;background:var(--soft);width:24%}.art-lines span:first-child{width:42%;background:var(--accent)}.float-tag{position:absolute;background:white;border:1px solid var(--line);border-radius:16px;padding:13px 16px;box-shadow:var(--shadow);font-size:11px;font-weight:800;color:#4f5870}.tag-one{top:12%;right:0}.tag-two{bottom:10%;left:0}.art-chip{display:inline-flex;align-items:center;gap:7px;background:var(--soft);color:var(--accent);padding:8px 11px;border-radius:999px;font-size:10px;font-weight:900;letter-spacing:.06em}.trustline{border-top:1px solid var(--line);border-bottom:1px solid var(--line);background:white}.trust-inner{max-width:1240px;margin:auto;padding:22px 26px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}.trust-item{font-size:12px;color:#7d8799;display:flex;align-items:center;gap:9px}.trust-item strong{color:var(--ink);font-weight:800}.trust-icon{width:29px;height:29px;border-radius:10px;background:var(--soft);color:var(--accent);display:grid;place-items:center;font-weight:900}
        .section{padding:88px 0}.section-head{display:flex;justify-content:space-between;align-items:end;gap:30px;margin-bottom:34px}.section-kicker{color:var(--accent);font-size:10px;letter-spacing:.16em;text-transform:uppercase;font-weight:900}.section h2{font-size:clamp(32px,4vw,48px);line-height:1.05;letter-spacing:-.055em;margin:12px 0 0}.section-sub{max-width:500px;color:var(--muted);font-size:14px;line-height:1.8}.service-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.service-card{background:white;border:1px solid var(--line);border-radius:22px;padding:25px;min-height:185px;transition:transform .22s,box-shadow .22s}.service-card:hover{transform:translateY(-5px);box-shadow:var(--shadow)}.service-number{width:40px;height:40px;border-radius:13px;background:var(--soft);color:var(--accent);display:grid;place-items:center;font-size:12px;font-weight:900}.service-card h3{margin:24px 0 8px;font-size:18px;letter-spacing:-.03em}.service-card p{margin:0;color:var(--muted);font-size:12px;line-height:1.7}.empty-state{border:1px dashed #cbd2df;background:rgba(255,255,255,.65);border-radius:20px;padding:30px;color:#737e92;font-size:13px;line-height:1.8}.split-panel{display:grid;grid-template-columns:.85fr 1.15fr;gap:46px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:30px;padding:44px;box-shadow:0 12px 40px rgba(20,30,60,.04)}.about-art{min-height:280px;border-radius:24px;background:linear-gradient(140deg,var(--accent),var(--accent2));position:relative;overflow:hidden;padding:28px;color:white;display:flex;flex-direction:column;justify-content:end}.about-art:before,.about-art:after{content:"";position:absolute;border:1px solid rgba(255,255,255,.28);border-radius:50%;width:300px;height:300px;right:-70px;top:-110px}.about-art:after{width:210px;height:210px;right:20px;top:-40px}.about-art strong{position:relative;font-size:34px;line-height:1.05;letter-spacing:-.05em;max-width:240px}.about-art span{position:relative;margin-top:10px;font-size:12px;color:rgba(255,255,255,.8)}.about-copy{color:var(--muted);font-size:15px;line-height:1.9;white-space:pre-line}.portfolio-panel{background:var(--dark);border-radius:30px;padding:48px;color:white;position:relative;overflow:hidden}.portfolio-panel:after{content:"";position:absolute;width:360px;height:360px;border-radius:50%;background:radial-gradient(circle,color-mix(in srgb,var(--accent) 38%,transparent),transparent 70%);right:-100px;top:-160px}.portfolio-panel>*{position:relative;z-index:1}.portfolio-panel h2{max-width:600px}.portfolio-panel p{color:#b8c0d0;max-width:600px;line-height:1.8;font-size:14px}.portfolio-tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:28px}.portfolio-tile{min-height:112px;border:1px solid rgba(255,255,255,.14);border-radius:18px;background:linear-gradient(135deg,rgba(255,255,255,.12),rgba(255,255,255,.035));padding:18px;display:flex;align-items:end;color:#e8eaf2;font-size:12px;font-weight:800}.page-hero{padding:76px 0 54px;background:linear-gradient(135deg,#fff,var(--soft));border-bottom:1px solid var(--line)}.page-hero h1{font-size:clamp(42px,5.4vw,64px);letter-spacing:-.06em;line-height:1;margin:18px 0}.page-hero p{max-width:680px;color:var(--muted);font-size:16px;line-height:1.8}.content-section{padding:64px 0 96px}.detail-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:15px}.detail-card{border:1px solid var(--line);background:white;border-radius:20px;padding:24px}.detail-card small{color:var(--accent);text-transform:uppercase;letter-spacing:.12em;font-size:10px;font-weight:900}.detail-card a,.detail-card p{display:block;margin:13px 0 0;font-size:15px;font-weight:750;overflow-wrap:anywhere}.detail-card p{color:var(--muted);font-weight:500}.social-list{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}.social-list a{border:1px solid var(--line);background:white;border-radius:999px;padding:10px 14px;font-size:12px;font-weight:750;color:var(--accent)}.contact-cta{margin-top:38px;padding:30px;border-radius:24px;background:var(--soft);display:flex;align-items:center;justify-content:space-between;gap:20px}.contact-cta h3{font-size:22px;letter-spacing:-.04em;margin:0 0 6px}.contact-cta p{margin:0;color:var(--muted);font-size:13px}.site-footer{background:#111827;color:white;padding:35px 0}.footer-inner{max-width:1240px;padding:0 26px;margin:auto;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap}.footer-brand{font-weight:850;font-size:16px}.footer-note{color:#9aa4b7;font-size:11px}.reveal{opacity:0;transform:translateY(18px);transition:opacity .65s,transform .65s}.reveal.visible{opacity:1;transform:none}
        @media(max-width:900px){.hero-grid{grid-template-columns:1fr;gap:20px}.hero{padding:64px 0}.hero-art{min-height:330px}.art-orb{width:290px;height:290px}.section-head{display:block}.section-sub{margin-top:14px}.split-panel{grid-template-columns:1fr}.service-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:680px){.draftbar-inner{padding:9px 16px}.draft-actions{gap:9px}.draft-actions a{display:none}.nav-wrap{height:70px;padding:0 16px}.brand-name{max-width:190px;font-size:16px}.nav-cta{display:none}.menu-toggle{display:block}.nav-links{display:none;position:absolute;left:12px;right:12px;top:70px;padding:12px;background:white;border:1px solid var(--line);border-radius:18px;box-shadow:var(--shadow);flex-direction:column;align-items:stretch;gap:0}.nav-links.open{display:flex}.nav-links a{padding:14px;border-radius:10px}.container{padding-left:18px;padding-right:18px}.hero{padding:52px 0 46px}.hero h1{font-size:48px}.hero-copy{font-size:15px}.hero-art{min-height:280px}.art-card{min-height:235px;padding:20px}.art-card h3{font-size:25px;margin-top:26px}.tag-one{right:-5px;top:2%}.tag-two{left:-3px;bottom:2%}.trust-inner{padding:18px;display:grid;grid-template-columns:1fr 1fr}.section{padding:62px 0}.service-grid,.detail-grid{grid-template-columns:1fr}.split-panel{padding:18px;border-radius:22px;gap:22px}.about-art{min-height:220px}.portfolio-panel{padding:27px 22px;border-radius:22px}.portfolio-tiles{grid-template-columns:1fr}.portfolio-tile{min-height:80px}.page-hero{padding:55px 0 38px}.content-section{padding:42px 0 68px}.contact-cta{align-items:flex-start;flex-direction:column}.footer-inner{padding:0 18px;flex-direction:column;align-items:flex-start}}
        .portfolio-gallery{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:28px}.portfolio-gallery a{display:block;overflow:hidden;border:1px solid rgba(255,255,255,.16);border-radius:18px;min-height:150px;background:rgba(255,255,255,.08)}.portfolio-gallery img{width:100%;height:100%;min-height:150px;max-height:270px;object-fit:cover;display:block;transition:transform .25s}.portfolio-gallery a:hover img{transform:scale(1.04)}@media(max-width:680px){.portfolio-gallery{grid-template-columns:1fr 1fr}}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important;animation:none!important}.reveal{opacity:1;transform:none}}
            @include('business-websites.layouts.category-styles')
    </style>
</head>
<body class="theme-{{ $theme }} layout-{{ $layout }} variant-{{ $layoutVariant }}">
    <div class="draftbar"><div class="draftbar-inner"><div><span class="draft-dot"></span>Website preview · {{ $website?->status === 'published' ? 'Published' : 'Not published' }}</div><div class="draft-actions"><a href="{{ route('businesses.index') }}">Back to dashboard</a>@if($website)<a href="{{ route('businesses.website.edit', $business) }}">Edit website</a>@if($website->status === 'published')<a href="{{ route('public.websites.show', ['slug' => $website->slug]) }}" target="_blank" rel="noopener noreferrer">Open live website ↗</a><form method="POST" action="{{ route('businesses.website.unpublish', $business) }}">@csrf<button class="regen" type="submit">Unpublish</button></form>@else<form method="POST" action="{{ route('businesses.website.publish', $business) }}">@csrf<button class="regen" type="submit">Publish website ↗</button></form>@endif<form method="POST" action="{{ route('businesses.website.generate', $business) }}">@csrf<button class="regen" type="submit">Regenerate draft ↗</button></form>@else<form method="POST" action="{{ route('businesses.website.generate', $business) }}">@csrf<button class="regen" type="submit">Generate website ↗</button></form>@endif</div></div></div>
    <header class="site-header">
        <div class="nav-wrap">
            <a class="brand" href="{{ route('businesses.website.show', ['business' => $business, 'page' => 'home']) }}"><span class="brand-mark">{{ $initials }}</span><span class="brand-name">{{ $siteName }}</span></a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" data-menu-toggle>Menu ☰</button>
            <nav class="nav-links" id="site-navigation" data-nav>
                @foreach($navItems as $key => $label)
                    <a class="{{ $page === $key ? 'active' : '' }}" href="{{ route('businesses.website.show', ['business' => $business, 'page' => $key]) }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('businesses.website.show', ['business' => $business, 'page' => 'home']) }}#portfolio">Portfolio</a>
            </nav>
            <a class="nav-cta" href="{{ route('businesses.website.show', ['business' => $business, 'page' => 'contact']) }}">Let's talk <span>↗</span></a>
        </div>
    </header>

    @if($page === 'home')
        @include('business-websites.layouts.home.'.$layout)
    @elseif($page === 'about')
        <main><section class="page-hero"><div class="container"><span class="eyebrow">About {{ $siteName }}</span><h1>{{ $about['headline'] ?? ('About '.$siteName) }}</h1><p>{{ $about['intro'] ?? ($location ? 'Based in '.$location.'.' : 'Business information supplied by the owner.') }}</p></div></section><section class="content-section"><div class="container"><div class="split-panel"><div class="about-art"><strong>{{ $siteName }}</strong><span>{{ $categoryLabel ?: 'Business profile' }}</span></div><div><div class="section-kicker">Our introduction</div><h2 style="font-size:36px;letter-spacing:-.05em;margin:12px 0 18px">The business</h2><p class="about-copy">{{ $about['body'] ?? ($business->description ?: 'More information about this business will be added when the owner provides it.') }}</p>@if($location)<p class="about-copy" style="margin-top:14px"><strong>Location:</strong> {{ $location }}</p>@endif</div></div></div></section></main>
    @elseif($page === 'services')
        <main><section class="page-hero"><div class="container"><span class="eyebrow">What we do</span><h1>{{ $services['headline'] ?? 'Services' }}</h1><p>{{ $services['intro'] ?? 'Explore the services and products supplied or approved by the business owner.' }}</p></div></section><section class="content-section"><div class="container">@if(count($serviceItems))<div class="service-grid">@foreach($serviceItems as $index => $item)<article class="service-card"><div class="service-number">{{ str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) }}</div><h3>{{ $item }}</h3><p>Contact the business to discuss availability and details.</p></article>@endforeach</div>@else<div class="empty-state">{{ $services['empty_message'] ?? 'Service details have not been provided or approved yet. The owner can add them before publishing.' }}</div>@endif<div class="contact-cta"><div><h3>Need more information?</h3><p>Contact the business directly about your requirements.</p></div><a class="btn" href="{{ route('businesses.website.show', ['business' => $business, 'page' => 'contact']) }}">Get in touch ↗</a></div></div></section></main>
    @else
        <main><section class="page-hero"><div class="container"><span class="eyebrow">Reach us</span><h1>{{ $contact['headline'] ?? "Let's talk" }}</h1><p>{{ $contact['intro'] ?? 'Use the contact information shared by the business owner.' }}</p></div></section><section class="content-section"><div class="container"><div class="detail-grid">
            @if($phone)<article class="detail-card"><small>Phone</small><a href="tel:{{ $phoneDigits }}">{{ $phone }}</a></article>@endif
            @if($email)<article class="detail-card"><small>Email</small><a href="mailto:{{ $email }}">{{ $email }}</a></article>@endif
            @if($address)<article class="detail-card"><small>Address</small><p>{{ $address }}</p></article>@endif
            @if(! $phone && ! $email && ! $address)<div class="empty-state" style="grid-column:1/-1">{{ $contact['empty_message'] ?? 'Contact details have not been provided yet. The owner can add them before publishing.' }}</div>@endif
            @if(isset($details['Website']))<article class="detail-card"><small>Website</small><a href="{{ $details['Website'] }}" target="_blank" rel="noopener noreferrer">Visit website ↗</a></article>@endif
        </div>
        @if(count($social))<div class="social-list">@foreach($social as $platform => $url)<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $platform }} ↗</a>@endforeach</div>@endif
        <div class="contact-cta"><div><h3>Connect with {{ $siteName }}</h3><p>Choose an available contact channel to continue the conversation.</p></div><div style="display:flex;gap:10px;flex-wrap:wrap">@if($phone)<a class="btn" href="tel:{{ $phoneDigits }}">Call now ↗</a>@endif @if($whatsApp)<a class="btn secondary" href="{{ $whatsApp }}" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>@endif @if($email)<a class="btn secondary" href="mailto:{{ $email }}">Email ↗</a>@endif</div></div>
        </div></section></main>
    @endif

    <footer class="site-footer"><div class="footer-inner"><div><div class="footer-brand">{{ $siteName }}</div><div class="footer-note" style="margin-top:6px">{{ $categoryLabel ?: 'Business' }}@if($location) · {{ $location }}@endif</div></div><div class="footer-note">© {{ date('Y') }} {{ $siteName }}. All rights reserved.</div></div></footer>
    <script>
        (() => {
            const toggle = document.querySelector('[data-menu-toggle]');
            const nav = document.querySelector('[data-nav]');
            if (toggle && nav) {
                toggle.addEventListener('click', () => {
                    const open = nav.classList.toggle('open');
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
                nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
                    nav.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                }));
            }
            const revealItems = document.querySelectorAll('.reveal');
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver(entries => entries.forEach(entry => {
                    if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); }
                }), { threshold: 0.12 });
                revealItems.forEach(item => observer.observe(item));
            } else { revealItems.forEach(item => item.classList.add('visible')); }
        })();
            document.querySelectorAll('[data-demo-inquiry]').forEach(form => {
                form.addEventListener('submit', event => {
                    event.preventDefault();
                    const status = form.querySelector('[data-form-status]');
                    if (status) {
                        status.hidden = false;
                        status.textContent = 'Demo only: your enquiry was not sent or stored. Contact the business using its listed details.';
                    }
                    form.reset();
                });
            });
    </script>
</body>
</html>
