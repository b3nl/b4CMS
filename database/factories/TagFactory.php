<?php

declare(strict_types=1);

namespace b4CMS\Database\Factories;

use b4CMS\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Builds Tag models for tests.
 *
 * @extends Factory<Tag>
 */
#[UseModel(Tag::class)]
class TagFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word() . ' ' . fake()->word();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
        ];
    }
}
