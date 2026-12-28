{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($pages as [$arabic, $english])
@foreach ([$arabic, $english] as $url)
    <url><loc>{{ $url }}</loc><xhtml:link rel="alternate" hreflang="ar" href="{{ $arabic }}"/><xhtml:link rel="alternate" hreflang="en" href="{{ $english }}"/></url>
@endforeach
@endforeach
</urlset>
