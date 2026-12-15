@inject('postService', 'b4CMS\Services\PostService')
@inject('urls', 'b4CMS\Services\ContentUrlService')
# {!! config('b4cms.title') !!}

> {!! config('b4cms.description') !!}

## Posts

@foreach ($postService->getPublishedPosts() as $post)
- [{!! $post->title !!}]({{ $urls->getPostUrl($post) }}): {!! $post->description !!}
@endforeach
