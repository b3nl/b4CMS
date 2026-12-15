<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Http\Requests\SearchRequest;
use b4CMS\Models\Post;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Group;

final class SearchControllerTest extends ControllerTestCase
{
    private function getRenderedPosts(): Collection
    {
        $posts = $this->renderer->getData()['posts'];
        self::assertInstanceOf(Collection::class, $posts);

        return $posts;
    }

    #[Group('owasp-A05')]
    public function test_a_too_long_term_answers_the_search_page_with_422_without_searching(): void
    {
        $term = str_repeat('a', SearchRequest::MAX_TERM_LENGTH + 1);
        Post::factory()->create(['title' => $term]);

        $this->get('/search?q=' . $term)
            ->assertUnprocessable()
            ->assertContent('search')
            ->assertSessionMissing('errors');

        $this->assertRendered('search', ['error', 'posts', 'term']);
        self::assertSame(
            trans('validation.max.string', ['attribute' => 'q', 'max' => SearchRequest::MAX_TERM_LENGTH]),
            $this->renderer->getData()['error'],
        );
        self::assertSame('', $this->renderer->getData()['term']);
        self::assertSame([], $this->getRenderedPosts()->modelKeys());
    }

    public function test_the_search_renders_the_listed_posts_matching_the_trimmed_term(): void
    {
        $match = Post::factory()->create(['title' => 'Laravel tips']);
        Post::factory()->create(['title' => 'Other', 'description' => 'Other', 'body' => 'Other']);
        Post::factory()->draft()->create(['title' => 'Laravel draft']);

        $this->get('/search?q=' . urlencode('  laravel '))->assertOk()->assertContent('search');

        $this->assertRendered('search', ['term', 'posts']);
        self::assertSame('laravel', $this->renderer->getData()['term']);
        self::assertSame([$match->id], $this->getRenderedPosts()->modelKeys());
    }

    public function test_the_search_without_a_term_renders_no_posts(): void
    {
        Post::factory()->create();

        $this->get('/search')->assertOk();

        $this->assertRendered('search', ['term', 'posts']);
        self::assertSame('', $this->renderer->getData()['term']);
        self::assertSame([], $this->getRenderedPosts()->modelKeys());
    }
}
