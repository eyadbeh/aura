<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    use HasFactory;
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'material',
        'price',
        'is_featured',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_featured' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the category that owns the product.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the images for the product.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /**
     * Get the variants for the product.
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Get the primary image URL for the product.
     * Returns the first image or a placeholder if no images exist.
     *
     * @return string
     */
    public function primaryImage(): string
    {
        return $this->images()->first()?->image_url ?? '/images/placeholder.jpg';
    }

    /**
     * Get all available sizes for the product (variants with stock > 0).
     *
     * @return Collection
     */
    public function availableSizes(): Collection
    {
        return $this->variants()
            ->where('stock', '>', 0)
            ->pluck('size')
            ->unique();
    }

    /**
     * Get all available colors for the product (variants with stock > 0).
     *
     * @return Collection
     */
    public function availableColors(): Collection
    {
        return $this->variants()
            ->where('stock', '>', 0)
            ->pluck('color')
            ->unique();
    }
}
