<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $with = ['cover'];

    protected $fillable = [
        'name',
        'description',
        'status',
        'cover_id',
        'meta_tag_title',
        'meta_tag_description',
        'meta_tag_keywords',
        'publishingDate',
        'parent_id',
        'is_featured',
        'slug',
    ];

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if (empty($category->slug) || $category->isDirty('name')) {
                $base = \Illuminate\Support\Str::slug($category->name) ?: 'category';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->when($category->exists, fn ($q) => $q->where('id', '!=', $category->id))->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $category->slug = $slug;
            }
        });
    }

     /**
     * Get the parent category (if this is a subcategory).
     */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Get the subcategories for this category.
     */
    public function subcategories()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

     /**
     * Scope to get only published categories.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Scope to get only root categories (categories without a parent).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_category');
    }

    public function cover()
    {
        return $this->belongsTo(Upload::class, 'cover_id');
    }

    /** Public URL of the cover image (uploads may be stored with or without the "storage/" prefix). */
    public function getImageUrlAttribute(): string
    {
        $path = $this->cover->path ?? null;
        if ($path && !str_starts_with($path, 'storage/') && !preg_match('#^https?://#', $path)) {
            $path = 'storage/' . ltrim($path, '/');
        }
        return product_image($path);
    }

    // Add featured scope
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

}
