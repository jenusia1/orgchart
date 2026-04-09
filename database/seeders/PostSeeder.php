<?php

namespace Database\Seeders;

use App\Models\Post\Post;
use App\Models\Post\PostCategory;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Посты', 'slug' => 'posts', 'type' => 'post', 'description' => 'Полезные статьи'],
            ['name' => 'Инструкции', 'slug' => 'manuals', 'type' => 'manual', 'description' => 'Инструкции'],
        ];

        foreach ($categories as $category) {
            PostCategory::create($category);
        }

        Post::factory(10)->create();
    }
}
