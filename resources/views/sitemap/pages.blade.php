@inject('urls', 'b4CMS\Services\ContentUrlService')
@inject('router', 'Illuminate\Routing\Router')
@php
    $has = static fn (string $name): bool => $router->has($urls->getRouteName($name));
@endphp
{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach (['home', 'posts.index', 'tags.index', 'archives', 'search'] as $name)
        @if ($has($name))
            <url><loc>{{ route($urls->getRouteName($name)) }}</loc></url>
        @endif
    @endforeach
    @if ($has('posts.index'))
        @for ($page = 2; $page <= $lastPostsPage; $page++)
            <url><loc>{{ route($urls->getRouteName('posts.index'), ['page' => $page]) }}</loc></url>
        @endfor
    @endif
    @foreach ($posts as $post)
        <url>
            <loc>{{ $urls->getPostUrl($post) }}</loc>
            <lastmod>{{ $post->getDisplayedAt()->toAtomString() }}</lastmod>
        </url>
    @endforeach
    @foreach ($pages as $staticPage)
        <url>
            <loc>{{ $urls->getPageUrl($staticPage) }}</loc>
            <lastmod>{{ $staticPage->getDisplayedAt()->toAtomString() }}</lastmod>
        </url>
    @endforeach
    @if ($has('tags.show'))
        @foreach ($tags as $tag)
            <url><loc>{{ $urls->getTagUrl($tag) }}</loc></url>
            @for ($page = 2; $page <= $lastPagesOfTags[$tag->slug]; $page++)
                <url><loc>{{ route($urls->getRouteName('tags.show'), ['tag' => $tag->slug, 'page' => $page]) }}</loc></url>
            @endfor
        @endforeach
    @endif
</urlset>
