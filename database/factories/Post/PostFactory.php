<?php

namespace Database\Factories\Post;

use App\Models\Post\Post;
use App\Models\Post\PostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post\Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = $this->faker->sentence();

        return [
            'title' => $title,
            'excerpt' => $this->faker->sentence(),
            'category_id' => PostCategory::inRandomOrder()->first()->id,
            'slug' => Str::slug($title),
            'content' => $this->faker->paragraph(3, true),
            'image' => 'posts/' . $this->faker->image('public/storage/posts', 640, 480, null, false),
            'published_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
