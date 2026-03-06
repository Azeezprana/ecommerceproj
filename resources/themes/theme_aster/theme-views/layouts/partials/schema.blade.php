<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => config('app.name'),
    'url' => url('/'),
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => url('/search') . '?q={search_term_string}',
        'query-input' => 'required name=search_term_string'
    ]
], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT) !!}
</script>

<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => config('app.name'),
    'url' => url('/'),
   'logo' => asset('storage/app/public/company/' . $web_config['fav_icon']->value),
    'sameAs' => [
        'https://www.facebook.com/nrtcfresh',
        'https://www.instagram.com/nrtcfresh',
    ]
], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT) !!}
</script>
