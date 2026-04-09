<?php

namespace App\Http\Controllers\Post;

use App\Http\Controllers\Controller;
use App\Models\Post\PostCategory;
use function compact;
use function dd;
use function view;

class PostCategoryController extends Controller
{
    public function index(PostCategory $category)
    {
        $posts = $category->posts()
            ->whereNotNull('published_at')
            ->orderBy('published_at', 'desc')
            ->paginate(10);

        return view('post.index', compact('posts'));
    }
}
