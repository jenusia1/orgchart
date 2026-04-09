<?php

use App\Models\Post\Post;
use App\Models\Post\PostCategory;
use Diglactic\Breadcrumbs\Breadcrumbs;

Breadcrumbs::for('dashboard', function ($trail) {
    $trail->push('Главная', route('dashboard'));
});

Breadcrumbs::for('editor', function ($trail) {
    $trail->parent('dashboard');
    $trail->push('Конструктор', route('editor'));
});

Breadcrumbs::for('cabinet', function ($trail) {
    $trail->parent('dashboard');
    $trail->push('Кабинет ', route('cabinet'));
});

Breadcrumbs::for('categories.index', function ($trail, PostCategory $category) {
    $trail->parent('dashboard');
    $trail->push($category->name, route('categories.index', ['category' => $category->slug]));
});

Breadcrumbs::for('posts.show', function ($trail, PostCategory $category, Post $post) {
    $trail->parent('categories.index', $category);
    $trail->push($post->title, route('posts.show', [
        'category' => $category->slug,
        'post' => $post
    ]));
});
