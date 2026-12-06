@php
    $seo = isset($seo) && is_array($seo) ? $seo : [];

    $siteName = (string) config('seo.site_name');
    $fullTitle = $seo['full_title'] ?? null;

    if ($fullTitle === null) {
        $baseTitle = $seo['title'] ?? ($title ?? null);
        $fullTitle = $baseTitle
            ? \App\Support\Seo::title($baseTitle).' | '.$siteName
            : (string) config('seo.home_title');
    }

    $description = \App\Support\Seo::description($seo['description'] ?? ($metaDescription ?? null));
    $canonical = \App\Support\Seo::canonical($seo['canonical'] ?? null);
    $image = \App\Support\Seo::image($seo['image'] ?? null);
    $robots = \App\Support\Seo::robots($seo['robots'] ?? null);
    $type = $seo['type'] ?? 'website';
    $jsonLd = $seo['json_ld'] ?? [];
    $blocks = $jsonLd === [] ? [] : (array_is_list($jsonLd) ? $jsonLd : [$jsonLd]);
    $settings = app(\App\Settings\SiteSettings::class);
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="{{ config('seo.locale', 'es_CL') }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:alt" content="{{ $settings->company_name }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
@if (config('seo.twitter_handle'))
    <meta name="twitter:site" content="{{ config('seo.twitter_handle') }}">
@endif

@if (config('seo.verification.google'))
    <meta name="google-site-verification" content="{{ config('seo.verification.google') }}">
@endif
@if (config('seo.verification.bing'))
    <meta name="msvalidate.01" content="{{ config('seo.verification.bing') }}">
@endif

@foreach ($blocks as $block)
    <script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endforeach
