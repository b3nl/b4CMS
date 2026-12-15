@inject('urls', 'b4CMS\Services\ContentUrlService')
User-agent: *
Allow: /

@if (Route::has($urls->getRouteName('sitemap.index')))
Sitemap: {{ route($urls->getRouteName('sitemap.index')) }}
@endif
