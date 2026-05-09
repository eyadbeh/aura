<?php

namespace App\Repositories;

use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class VariantRepository
{
    /**
     * Find a variant by ID.
     *
     * @param int $id
     * @return ProductVariant|null
     */
    public function findById(int $id): ?ProductVariant
    {
        return ProductVariant::find($id);
    }

    /**
     * Find a variant by product ID, size, and color.
     *
     * @param int $productId
     * @param string $size
     * @param string $color
     * @return ProductVariant|null
     */
    public function findByProductAndAttributes(int $productId, string $size, string $color): ?ProductVariant
    {
        return ProductVariant::where('product_id', $productId)
            ->where('size', $size)
            ->where('color', $color)
            ->first();
    }

    /**
     * Get all variants for a product.
     *
     * @param int $productId
     * @return Collection
     */
    public function getByProduct(int $productId): Collection
    {
        return ProductVariant::where('product_id', $productId)->get();
    }

    /**
     * Get variants with stock below a threshold.
     *
     * @param int $threshold
     * @return Collection
     */
    public function getLowStock(int $threshold = 5): Collection
    {
        return ProductVariant::with('product')
            ->where('stock', '>', 0)
            ->where('stock', '<=', $threshold)
            ->get();
    }

    /**
     * Get variants that are out of stock.
     *
     * @return Collection
     */
    public function getOutOfStock(): Collection
    {
        return ProductVariant::with('product')
            ->where('stock', 0)
            ->get();
    }

    /**
     * Get variants with positive stock for a product.
     *
     * @param int $productId
     * @return Collection
     */
    public function getInStockByProduct(int $productId): Collection
    {
        return ProductVariant::where('product_id', $productId)
            ->where('stock', '>', 0)
            ->get();
    }

    /**
     * Create a new variant.
     *
     * @param array $data
     * @return ProductVariant
     */
    public function create(array $data): ProductVariant
    {
        return ProductVariant::create($data);
    }

    /**
     * Update a variant.
     *
     * @param ProductVariant $variant
     * @param array $data
     * @return ProductVariant
     */
    public function update(ProductVariant $variant, array $data): ProductVariant
    {
        $variant->update($data);
        return $variant->fresh();
    }

    /**
     * Delete a variant.
     *
     * @param ProductVariant $variant
     * @return bool
     */
    public function delete(ProductVariant $variant): bool
    {
        return $variant->delete();
    }

    /**
     * Check if a variant with the same size and color exists for a product.
     *
     * @param int $productId
     * @param string $size
     * @param string $color
     * @param int|null $excludeId
     * @return bool
     */
    public function variantExists(int $productId, string $size, string $color, ?int $excludeId = null): bool
    {
        $query = ProductVariant::where('product_id', $productId)
            ->where('size', $size)
            ->where('color', $color);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Update stock for a variant.
     *
     * @param ProductVariant $variant
     * @param int $quantity
     * @return ProductVariant
     */
    public function updateStock(ProductVariant $variant, int $quantity): ProductVariant
    {
        $variant->update(['stock' => $quantity]);
        return $variant->fresh();
    }

    /**
     * Increment stock for a variant.
     *
     * @param ProductVariant $variant
     * @param int $quantity
     * @return ProductVariant
     */
    public function incrementStock(ProductVariant $variant, int $quantity): ProductVariant
    {
        $variant->increment('stock', $quantity);
        return $variant->fresh();
    }

    /**
     * Decrement stock for a variant.
     *
     * @param ProductVariant $variant
     * @param int $quantity
     * @return ProductVariant
     */
    public function decrementStock(ProductVariant $variant, int $quantity): ProductVariant
    {
        $variant->decrement('stock', $quantity);
        return $variant->fresh();
    }

    /**
     * Get available sizes for a product (variants with stock > 0).
     *
     * @param int $productId
     * @return SupportCollection
     */
    public function getAvailableSizes(int $productId): SupportCollection
    {
        return ProductVariant::where('product_id', $productId)
            ->where('stock', '>', 0)
            ->pluck('size')
            ->unique()
            ->values();
    }

    /**
     * Get available colors for a product (variants with stock > 0).
     *
     * @param int $productId
     * @return SupportCollection
     */
    public function getAvailableColors(int $productId): SupportCollection
    {
        return ProductVariant::where('product_id', $productId)
            ->where('stock', '>', 0)
            ->pluck('color')
            ->unique()
            ->values();
    }

    /**
     * Get stock quantity for a specific variant.
     *
     * @param int $productId
     * @param string $size
     * @param string $color
     * @return int
     */
    public function getStockQuantity(int $productId, string $size, string $color): int
    {
        $variant = $this->findByProductAndAttributes($productId, $size, $color);
        return $variant ? $variant->stock : 0;
    }
}
