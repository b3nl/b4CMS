<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature\Http\Controllers;

use b4CMS\Models\Post;

final class ArchiveControllerTest extends ControllerTestCase
{
    public function test_the_archives_render_the_listed_posts_by_year_and_month(): void
    {
        config(['b4cms.timezone' => 'UTC', 'b4cms.locale' => 'en']);
        $march = Post::factory()->create(['published_at' => '2026-03-26 10:00:00']);
        $december = Post::factory()->create(['published_at' => '2024-12-01 10:00:00']);
        Post::factory()->draft()->create(['published_at' => '2025-05-05 10:00:00']);

        $this->get('/archives')->assertOk()->assertContent('archives');

        $this->assertRendered('archives', ['archive']);
        $archive = $this->renderer->getData()['archive'];
        self::assertIsArray($archive);
        self::assertSame([2026, 2024], array_keys($archive));
        self::assertSame($march->id, data_get($archive, '2026.March.0.id'));
        self::assertSame($december->id, data_get($archive, '2024.December.0.id'));
    }
}
