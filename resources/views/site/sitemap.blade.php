<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($urls as $entry)
    <url>
        <loc>{{ $entry['loc'] }}</loc>
        @isset($entry['lastmod'])<lastmod>{{ $entry['lastmod'] }}</lastmod>@endisset
        <priority>{{ $entry['priority'] }}</priority>
    </url>
@endforeach
</urlset>
