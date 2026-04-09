<?php

namespace App\Models\Post;

use App\Http\Helpers\HashIdHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use function route;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'excerpt',
        'image',
        'content',
        'slug',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(PostCategory::class);
    }


    protected function url(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$this->category) return route('post.withoutCategory', $this->slug);

                return route('posts.show', [
                    'category' => $this->category->slug,
                    'post' => $this->slug
                ]);
            }
        );
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($post) {
            if (empty($post->slug)) $post->slug = Str::slug($post->title);
        });
    }

    public function scopePublished($query)
    {
        return $query
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeInSlug($query, $slug)
    {
        return $query->whereHas('category', fn($query) => $query->where('slug', $slug));
    }

    public function scopeInCategory($query, $type)
    {
        return $query->whereHas('category', fn($query) => $query->where('type', $type));
    }

}
