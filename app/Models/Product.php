<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'status',
        'category_id', // Assuming category relationship is based on the category ID
        'sku',
        'barcode',
        'stock',
        'stock_alert',
        'base_price',
        'tax',
        'vat_amount',
        'manufacture',
        'expiry',
        'meta_tag_title',
        'meta_tag_description',
        'meta_tag_keywords',
        'thumbnail',
        'unit_id', // Assuming unit relationship is based on unit ID
        'brand_id', // Assuming brand relationship is based on brand ID
        'warehouse_id', // Assuming warehouse relationship is based on warehouse ID
        'is_featured',
        'is_new',
        'on_sale',
        'sale_price',
        'cost_price',
        'discounted_price',
    ];

    protected $appends = [];

    // ------------------------------------------------------------------
    // Pricing & stock helpers (single source of truth for cart/checkout)
    // ------------------------------------------------------------------

    /** The price a shopper actually pays. */
    public function getPriceAttribute(): float
    {
        $base = (float) $this->base_price;
        $sale = (float) $this->sale_price;
        $disc = (float) $this->discounted_price;

        if ($sale > 0 && ($this->on_sale || $sale < $base)) {
            return $sale;
        }
        if ($disc > 0 && $disc < $base) {
            return $disc;
        }
        return $base;
    }

    /** Original price to show struck-through, or null when not discounted. */
    public function getCompareAtPriceAttribute(): ?float
    {
        $base = (float) $this->base_price;
        return $this->price < $base ? $base : null;
    }

    public function getDiscountPercentAttribute(): ?int
    {
        $compare = $this->compare_at_price;
        return $compare ? (int) round((1 - $this->price / $compare) * 100) : null;
    }

    public function getImageUrlAttribute(): string
    {
        return product_image($this->thumbnail);
    }

    public function getIsPublishedAttribute(): bool
    {
        return strtolower((string) $this->status) === 'published';
    }

    public function inStock(int $qty = 1): bool
    {
        return (int) $this->stock >= $qty;
    }

    public function isLowStock(): bool
    {
        return (int) $this->stock > 0 && (int) $this->stock <= max((int) $this->stock_alert, 0);
    }

    public function scopePublished($query)
    {
        return $query->whereRaw('LOWER(status) = ?', ['published']);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'stock_alert');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    protected $with = [ 'tags', 'brands'];

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'product_category');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'product_tag');
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class, 'product_brand');
    }

    public function units()
    {
        return $this->belongsToMany(Unit::class, 'product_unit')->withTimeStamps();
    }

    public function warehouses()
    {
        return $this->belongsToMany(Warehouse::class, 'warehouse_product')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    // public function variants()
    // {
    //     return $this->belongsToMany(VariantValue::class, 'product_variant')
    //                 ->withPivot('sku', 'price', 'stock')
    //                 ->withTimestamps();
    // }

    public function images()
    {
        return $this->belongsToMany(Upload::class, 'product_uploads')
                    ->withPivot('type', 'sort_order')
                    ->orderBy('sort_order');
    }

    public function galleryImages()
    {
        return $this->images()->wherePivot('type', 'gallery');
    }


    // public function cover() {
    //     return $this->belongsTo(Upload::class, 'cover_id');
    // }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    // Scope for Featured Products
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    // Scope for New Products (latest 10 products)
    public function scopeNewProducts($query)
    {
        return $query->orderBy('created_at', 'desc')->take(10);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function averageRating()
    {
        return $this->reviews()->avg('rating');
    }

    public function totalReviews()
    {
        return $this->reviews()->count();
    }
    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }
}
