<?php

declare(strict_types=1);

namespace b4CMS\Database\Factories;

use b4CMS\Models\Page;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Builds Page models for tests.
 *
 * @extends Factory<Page>
 */
#[UseModel(Page::class)]
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);
        $slug = Str::slug($title);
        $paragraph = fake()->paragraph();

        return [
            'slug' => $slug,
            'title' => $title,
            'description' => fake()->sentence(12),
            'author' => 'Björn Lange',
            'body' => $paragraph,
            'html' => "<p>{$paragraph}</p>\n",
            'draft' => false,
            'published_at' => fake()->dateTimeBetween('-5 years', '-1 day'),
            'modified_at' => null,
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
     * An embedded page, without a route of its own, whose file lies in the folder.
     *
     * @param string $folder
     *
     * @return static
     */
    public function embedded(string $folder = 'start'): static
    {
        return $this->state(['embedded' => true, 'source_file' => "{$folder}/" . fake()->unique()->slug(3) . '.md']);
    }

    /**
     * A page that links the page telling its full story.
     *
     * @param Page $expandedPage
     * @param string $label
     *
     * @return static
     */
    public function expandingTo(Page $expandedPage, string $label = 'Read more'): static
    {
        return $this->state(['expanded_page' => $expandedPage->slug, 'expanded_page_label' => $label]);
    }

    /**
     * A page scheduled for the future, hidden until its publication date.
     *
     * @return static
     */
    public function scheduled(): static
    {
        return $this->state(['published_at' => now()->addDay()]);
    }
}
