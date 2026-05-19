<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'image_url',
        'thumbnail_url',
        'medium_url',
        'large_url',
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get the product that owns the image.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the thumbnail URL, falling back to the original.
     */
    public function getThumbnail(): string
    {
        return $this->thumbnail_url ?? $this->image_url;
    }

    /**
     * Get the medium URL, falling back to the original.
     */
    public function getMedium(): string
    {
        return $this->medium_url ?? $this->image_url;
    }

    /**
     * Get the large URL, falling back to the original.
     */
    public function getLarge(): string
    {
        return $this->large_url ?? $this->image_url;
    }
}
