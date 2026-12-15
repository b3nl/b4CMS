@inject('urls', 'b4CMS\Services\ContentUrlService')
{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <sitemap>
        <loc>{{ route($urls->getRouteName('sitemap.pages')) }}</loc>
    </sitemap>
</sitemapindex>
