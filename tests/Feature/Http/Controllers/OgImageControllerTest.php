<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Http\Controllers\OgImageController;
use b4CMS\Models\Post;
use b4CMS\Services\OgImageService;

final class OgImageControllerTest extends ControllerTestCase
{
    public function test_a_draft_has_no_image(): void
    {
        Post::factory()->draft()->create(['title' => 'Hidden Draft']);

        $this->get('/hidden-draft.png')->assertNotFound();
    }

    public function test_the_image_of_a_listed_post_is_a_cacheable_png_at_its_kebab_cased_title(): void
    {
        $post = Post::factory()->create(['title' => '🚀 Review of PHP Architect']);

        $response = $this->get('/%F0%9F%9A%80-review-of-php-architect.png')->assertOk();

        self::assertSame('image/png', $response->headers->get('Content-Type'));
        self::assertSame('max-age=86400, public', $response->headers->get('Cache-Control'));
        self::assertSame(app(OgImageService::class)->renderPostImage($post), $response->getContent());
        self::assertNull($this->renderer->getPage());
    }

    public function test_the_image_of_a_title_with_umlauts_is_found_by_its_transliterated_title(): void
    {
        $post = Post::factory()->create(['title' => 'Was mir die Marvel-Methode über agile Umsetzung beigebracht hat']);

        $response = $this->get('/was-mir-die-marvel-methode-uber-agile-umsetzung-beigebracht-hat.png')->assertOk();

        self::assertSame(app(OgImageService::class)->renderPostImage($post), $response->getContent());
    }

    public function test_the_image_url_of_a_title_with_an_emoji_is_the_encoded_kebab_cased_title(): void
    {
        self::assertSame(
            url('/%F0%9F%9A%80-review-of-php-architect.png'),
            route('b4cms.og-image.post', '🚀-review-of-php-architect'),
        );
    }

    public function test_the_site_image_is_a_cacheable_png(): void
    {
        $response = $this->get('/og.png')->assertOk();

        self::assertSame(86400, OgImageController::MAX_AGE);
        self::assertSame('image/png', $response->headers->get('Content-Type'));
        self::assertSame('max-age=86400, public', $response->headers->get('Cache-Control'));
        self::assertSame(app(OgImageService::class)->renderSiteImage(), $response->getContent());
    }
}
