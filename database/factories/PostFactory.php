<?php

declare(strict_types=1);

namespace b4CMS\Database\Factories;

use b4CMS\Models\Post;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Builds Post models for tests.
 *
 * @extends Factory<Post>
 */
#[UseModel(Post::class)]
class PostFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);
        $slug = Str::slug($title);
        $paragraph = fake()->paragraph();

        return [
            'slug' => $slug,
            'title' => $title,
            'description' => fake()->sentence(12),
            'author' => 'Björn Lange',
            'body' => $paragraph,
            'html' => "<p>{$paragraph}</p>\n",
            'featured' => false,
            'draft' => false,
            'published_at' => fake()->dateTimeBetween('-5 years', '-1 day'),
            'modified_at' => null,
            'reading_minutes' => fake()->numberBetween(1, 15),
            'og_image' => null,
            'canonical_url' => null,
            'source_file' => "{$slug}.md",
        ];
    }

    /**
     * A draft, never listed.
     *
     * @return static
     */
    public function draft(): static
    {
        return $this->state(['draft' => true]);
    }

    /**
     * A post highlighted on the home page.
     *
     * @return static
     */
    public function featured(): static
    {
        return $this->state(['featured' => true]);
    }

    /**
     * A post scheduled for the future, hidden until its publication date.
     *
     * @return static
     */
    public function scheduled(): static
    {
        return $this->state(['published_at' => now()->addDay()]);
    }
}
