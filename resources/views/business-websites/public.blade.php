@php
    $content = $website->content ?? [];
    $pages = $content['pages'] ?? [];
    $home = $pages['home'] ?? [];
    $about = $pages['about'] ?? [];
    $services = $pages['services'] ?? [];
    $contact = $pages['contact'] ?? [];
    $theme = $content['theme'] ?? 'modern_indigo';
    $siteName = $content['site_name'] ?? $business->business_name;
    $category = trim((string) ($business->category ?? ''));
    $location = trim((string) ($home['location'] ?? $business->city ?? ''));
    $details = $contact['details'] ?? [];
    $social = $contact['social'] ?? [];
    $phone = $details['Phone'] ?? null;
    $email = $details['Email'] ?? null;
    $address = $details['Address'] ?? null;
    $phoneDigits = $phone ? preg_replace('/\D+/', '', (string) $phone) : '';
    $whatsApp = ($phone && str_starts_with(trim((string) $phone), '+') && strlen($phoneDigits) >= 10) ? 'https://wa.me/'.$phoneDigits : null;
    $serviceItems = array_merge($services['items'] ?? [], $services['products'] ?? []);
    $serviceItems = array_values(array_filter(array_map(static function ($item) {
        if (is_string($item)) return trim($item);
        if (is_array($item)) return trim((string) ($item['name'] ?? $item['label'] ?? ''));
        return '';
    }, $serviceItems)));
    $portfolio = is_array($content['portfolio'] ?? null) ? $content['portfolio'] : [];
    $heroHeadline = $home['headline'] ?? ('Welcome to '.$siteName);
    $heroIntro = $home['intro'] ?? ($business->description ?: 'Explore the information shared by this business.');
    $nav = ['home' => 'Home', 'about' => 'About', 'services' => 'Services', 'contact' => 'Contact'];
    $layoutText = mb_strtolower(implode(' ', array_filter([$business->business_name, $business->category, $business->description])));
    $layout = $content['layout'] ?? null;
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
    $layoutVariant = (int) ($content['layout_variant'] ?? ((abs(crc32(mb_strtolower($business->business_name.'|'.$business->category))) % 2) + 1));
    $portfolioImages = $portfolio;
    $categoryLabel = $category;
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $siteName) ?: 'BU', 0, 2));
    $isPublicSite = true;
    $homeHref = route('public.websites.show', ['slug' => $website->slug, 'page' => 'home']);
    $aboutHref = route('public.websites.show', ['slug' => $website->slug, 'page' => 'about']);
    $servicesHref = route('public.websites.show', ['slug' => $website->slug, 'page' => 'services']);
    $contactHref = route('public.websites.show', ['slug' => $website->slug, 'page' => 'contact']);
    $portfolioHref = $homeHref.'#portfolio';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $heroIntro), 155) }}">
    <title>{{ $siteName }} | {{ $category ?: 'Official website' }}</title>
    <style>
        :root{--ink:#172033;--muted:#667085;--paper:#f7f8fc;--line:#e7eaf1;--accent:#5756e8;--accent2:#8a7dff;--soft:#eeefff;--dark:#111827;--shadow:0 22px 65px rgba(20,30,60,.09)}
        *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--paper);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}a{color:inherit;text-decoration:none}.theme-industrial{--accent:#d97725;--accent2:#f1a34e;--soft:#fff1df;--paper:#f5f5f3;--ink:#171b22}.theme-warm{--accent:#bb5538;--accent2:#ed9b5d;--soft:#fff0e7;--paper:#fffaf6;--ink:#33231e}.theme-health{--accent:#087f8c;--accent2:#45b9ad;--soft:#e3f6f4;--paper:#f4fbfb;--ink:#153038}.theme-creative{--accent:#635bdf;--accent2:#e46f9c;--soft:#f0edff;--paper:#f8f7ff;--ink:#1d1c38}
        .container{max-width:1180px;margin:auto;padding:0 26px}.header{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.92);backdrop-filter:blur(16px);border-bottom:1px solid var(--line)}.nav{height:78px;display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{display:flex;align-items:center;gap:11px;font-weight:900;letter-spacing:-.04em}.mark{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;color:white;background:linear-gradient(135deg,var(--accent),var(--accent2))}.links{display:flex;gap:26px;align-items:center}.links a{font-size:13px;font-weight:750;color:#667085}.links a:hover,.links a.active{color:var(--accent)}.btn{display:inline-flex;align-items:center;justify-content:center;border-radius:999px;background:var(--accent);color:#fff;padding:13px 19px;font-size:13px;font-weight:850;box-shadow:0 10px 24px color-mix(in srgb,var(--accent) 22%,transparent)}.btn.light{background:#fff;color:var(--ink);box-shadow:inset 0 0 0 1px var(--line)}.menu{display:none;border:1px solid var(--line);background:#fff;border-radius:12px;padding:10px 13px;font-weight:800}.hero{padding:86px 0;background:radial-gradient(circle at 83% 20%,color-mix(in srgb,var(--accent2) 23%,transparent),transparent 30%),linear-gradient(135deg,#fff,var(--paper) 65%,var(--soft))}.hero-grid{display:grid;grid-template-columns:1.08fr .92fr;gap:50px;align-items:center}.eyebrow,.kicker{color:var(--accent);font-size:11px;text-transform:uppercase;letter-spacing:.15em;font-weight:900}.eyebrow{display:inline-block;background:var(--soft);border-radius:99px;padding:10px 14px}.hero h1,.page-hero h1{font-size:clamp(42px,6vw,72px);line-height:1;letter-spacing:-.065em;margin:22px 0}.hero p,.page-hero p{font-size:16px;line-height:1.85;color:var(--muted);max-width:650px}.actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:28px}.visual{min-height:340px;display:grid;place-items:center;position:relative}.orb{position:absolute;width:300px;height:300px;border-radius:50%;background:linear-gradient(145deg,color-mix(in srgb,var(--accent) 20%,white),color-mix(in srgb,var(--accent2) 32%,white))}.visual-card{position:relative;width:min(390px,94%);padding:32px;border-radius:28px;background:rgba(255,255,255,.86);box-shadow:0 30px 70px rgba(30,35,80,.14);transform:rotate(-3deg);border:1px solid white}.visual-card small{color:var(--accent);font-weight:900;letter-spacing:.12em}.visual-card h2{font-size:34px;letter-spacing:-.05em;margin:32px 0 12px}.visual-card p{font-size:13px}.trust{background:white;border-block:1px solid var(--line)}.trust-row{display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;padding:19px 0;color:var(--muted);font-size:12px}.section{padding:76px 0}.section-head{display:flex;justify-content:space-between;align-items:end;gap:24px;margin-bottom:30px}.section h2,.panel h2{font-size:clamp(30px,4vw,44px);line-height:1.05;letter-spacing:-.055em;margin:10px 0}.sub{color:var(--muted);line-height:1.8;max-width:520px;font-size:14px}.cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.card{background:white;border:1px solid var(--line);border-radius:22px;padding:25px;min-height:160px;transition:.2s}.card:hover{transform:translateY(-4px);box-shadow:var(--shadow)}.number{width:38px;height:38px;display:grid;place-items:center;background:var(--soft);color:var(--accent);border-radius:12px;font-weight:900}.card h3{font-size:18px;margin:20px 0 8px}.card p{color:var(--muted);font-size:13px;line-height:1.75}.about{display:grid;grid-template-columns:.8fr 1.2fr;gap:38px;align-items:center;background:white;padding:36px;border:1px solid var(--line);border-radius:28px}.about-art{min-height:240px;border-radius:22px;padding:25px;display:flex;align-items:end;color:white;font-size:30px;font-weight:900;letter-spacing:-.05em;background:linear-gradient(140deg,var(--accent),var(--accent2))}.copy{color:var(--muted);font-size:15px;line-height:1.9;white-space:pre-line}.gallery{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.gallery a{display:block;border-radius:18px;overflow:hidden;background:#e8eaf0;min-height:170px}.gallery img{width:100%;height:240px;object-fit:cover;display:block;transition:transform .25s}.gallery a:hover img{transform:scale(1.04)}.dark-panel{background:var(--dark);color:white;border-radius:28px;padding:40px}.dark-panel p{color:#c2c9d6;line-height:1.8}.page-hero{padding:70px 0;background:linear-gradient(135deg,#fff,var(--soft));border-bottom:1px solid var(--line)}.content{padding:55px 0 85px}.contact-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:15px}.contact-card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px}.contact-card small{color:var(--accent);font-weight:900;text-transform:uppercase;letter-spacing:.12em}.contact-card a,.contact-card p{display:block;margin:12px 0 0;overflow-wrap:anywhere}.socials{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}.socials a{background:white;border:1px solid var(--line);border-radius:99px;padding:10px 14px;color:var(--accent);font-size:13px;font-weight:800}.cta{margin-top:35px;background:var(--soft);border-radius:22px;padding:25px;display:flex;justify-content:space-between;align-items:center;gap:20px}.footer{background:#111827;color:white;padding:32px 0}.footer-row{display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap}.muted-light{color:#aab4c5;font-size:12px}.empty{padding:25px;border:1px dashed #cbd2df;border-radius:18px;color:var(--muted);background:#ffffffa8}.hidden{display:none!important}
        @media(max-width:800px){.hero-grid,.about{grid-template-columns:1fr}.cards,.contact-grid{grid-template-columns:repeat(2,1fr)}.visual{min-height:270px}.section-head{display:block}.gallery{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:620px){.container{padding:0 18px}.nav{height:68px}.menu{display:block}.links{display:none;position:absolute;top:68px;left:12px;right:12px;background:white;border:1px solid var(--line);border-radius:16px;padding:10px;box-shadow:var(--shadow);flex-direction:column;align-items:stretch;gap:0}.links.open{display:flex}.links a{padding:13px}.nav>.btn{display:none}.hero{padding:55px 0}.hero h1{font-size:48px}.section{padding:55px 0}.cards,.contact-grid{grid-template-columns:1fr}.about{padding:17px;gap:20px}.about-art{min-height:190px}.dark-panel{padding:25px}.gallery{grid-template-columns:1fr 1fr}.gallery img{height:160px}.page-hero{padding:50px 0}.content{padding:38px 0 60px}.cta{align-items:flex-start;flex-direction:column}}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important}}
            @include('business-websites.layouts.category-styles')
    </style>
</head>
<body class="theme-{{ $theme }} layout-{{ $layout }} variant-{{ $layoutVariant }}">
<header class="header"><div class="container nav">
    <a class="brand" href="{{ route('public.websites.show', ['slug' => $website->slug]) }}"><span class="mark">{{ strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $siteName) ?: 'BU', 0, 2)) }}</span>{{ $siteName }}</a>
    <button class="menu" type="button" data-menu aria-expanded="false">Menu ☰</button>
    <nav class="links" data-links>@foreach($nav as $key => $label)<a class="{{ $page === $key ? 'active' : '' }}" href="{{ route('public.websites.show', ['slug' => $website->slug, 'page' => $key]) }}">{{ $label }}</a>@endforeach</nav>
    <a class="btn" href="{{ route('public.websites.show', ['slug' => $website->slug, 'page' => 'contact']) }}">Contact us ↗</a>
</div></header>
@if($page === 'home')
@include('business-websites.layouts.home.'.$layout)
@elseif($page === 'about')
<main><section class="page-hero"><div class="container"><div class="kicker">About {{ $siteName }}</div><h1>{{ $about['headline'] ?? ('About '.$siteName) }}</h1><p>{{ $about['intro'] ?? ($location ? 'Based in '.$location.'.' : 'Business information supplied by the owner.') }}</p></div></section><section class="content"><div class="container"><div class="about"><div class="about-art">{{ $siteName }}</div><div><div class="kicker">Our introduction</div><h2>{{ $about['headline'] ?? ('About '.$siteName) }}</h2><p class="copy">{{ $about['body'] ?? ($business->description ?: 'More information about this business will be added by the owner.') }}</p>@if($location)<p class="copy"><strong>Location:</strong> {{ $location }}</p>@endif</div></div></div></section></main>
@elseif($page === 'services')
<main><section class="page-hero"><div class="container"><div class="kicker">What we do</div><h1>{{ $services['headline'] ?? 'Our services' }}</h1><p>{{ $services['intro'] ?? 'Explore the services and products provided by this business.' }}</p></div></section><section class="content"><div class="container">@if(count($serviceItems))<div class="cards">@foreach($serviceItems as $index => $item)<article class="card"><div class="number">{{ str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) }}</div><h3>{{ $item }}</h3><p>Contact the business to discuss availability and details.</p></article>@endforeach</div>@else<div class="empty">{{ $services['empty_message'] ?? 'Service details have not been provided yet.' }}</div>@endif</div></section></main>
@else
<main><section class="page-hero"><div class="container"><div class="kicker">Reach us</div><h1>{{ $contact['headline'] ?? 'Get in touch' }}</h1><p>{{ $contact['intro'] ?? 'Use the contact information shared by the business owner.' }}</p></div></section><section class="content"><div class="container"><div class="contact-grid">
    @if($phone)<article class="contact-card"><small>Phone</small><a href="tel:{{ $phoneDigits }}">{{ $phone }}</a></article>@endif
    @if($email)<article class="contact-card"><small>Email</small><a href="mailto:{{ $email }}">{{ $email }}</a></article>@endif
    @if($address)<article class="contact-card"><small>Address</small><p>{{ $address }}</p></article>@endif
    @if(isset($details['Website']))<article class="contact-card"><small>Website</small><a href="{{ $details['Website'] }}" target="_blank" rel="noopener noreferrer">Visit website ↗</a></article>@endif
    @if(! $phone && ! $email && ! $address && ! isset($details['Website']))<div class="empty">{{ $contact['empty_message'] ?? 'Contact details have not been provided yet.' }}</div>@endif
</div>@if(count($social))<div class="socials">@foreach($social as $platform => $url)<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $platform }} ↗</a>@endforeach</div>@endif
@if($whatsApp)<div class="cta"><div><strong>Chat with {{ $siteName }}</strong><p class="sub">Continue the conversation on WhatsApp.</p></div><a class="btn" href="{{ $whatsApp }}" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a></div>@endif
</div></section></main>
@endif
<footer class="footer"><div class="container footer-row"><strong>{{ $siteName }}</strong><span class="muted-light">© {{ date('Y') }} {{ $siteName }}. All rights reserved.</span></div></footer>
<script>(()=>{const button=document.querySelector('[data-menu]');const links=document.querySelector('[data-links]');if(button&&links){button.addEventListener('click',()=>{const open=links.classList.toggle('open');button.setAttribute('aria-expanded',open?'true':'false')});links.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>links.classList.remove('open')))}})();            document.querySelectorAll('[data-demo-inquiry]').forEach(form => {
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
</body></html>
