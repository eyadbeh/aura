<?php

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductRepository
{
    /**
     * Find a product by its slug with eager loaded relationships.
     *
     * @param string $slug
     * @return Product|null
     */
    public function findBySlug(string $slug): ?Product
    {
        return Product::with(['category', 'images', 'variants'])
            ->where('slug', $slug)
            ->first();
    }

    /**
     * Get featured products with eager loaded relationships.
     *
     * @param int $limit
     * @return Collection
     */
    public function getFeatured(int $limit = 8): Collection
    {
        return Product::with(['images', 'variants'])
            ->where('is_featured', true)
            ->limit($limit)
            ->get();
    }

    /**
     * Get new arrival products (most recently created) with eager loaded relationships.
     *
     * @param int $limit
     * @return Collection
     */
    public function getNewArrivals(int $limit = 8): Collection
    {
        return Product::with(['images', 'variants'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get filtered products with pagination and eager loaded relationships.
     * Supports filtering by size, color, and price range.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getFiltered(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::with(['images', 'variants']);

        // Filter by size - only products with variants having this size and positive stock
        if (!empty($filters['size'])) {
            $query->whereHas('variants', function (Builder $q) use ($filters) {
                $q->where('size', $filters['size'])
                    ->where('stock', '>', 0);
            });
        }

        // Filter by color - only products with variants having this color and positive stock
        if (!empty($filters['color'])) {
            $query->whereHas('variants', function (Builder $q) use ($filters) {
                $q->where('color', $filters['color'])
                    ->where('stock', '>', 0);
            });
        }

        // Filter by price range
        if (!empty($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        return $query->paginate($perPage);
    }

    /**
     * Get related products from the same category with eager loaded relationships.
     * Excludes the current product.
     *
     * @param Product $product
     * @param int $limit
     * @return Collection
     */
    public function getRelated(Product $product, int $limit = 4): Collection
    {
        return Product::with(['images', 'variants'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->limit($limit)
            ->get();
    }

    /**
     * Get best-selling products ranked by total quantity sold.
     * Uses eager loading to prevent N+1 queries.
     *
     * @param int $limit
     * @return Collection
     */
    public function getBestSellers(int $limit = 10): Collection
    {
        return Product::with(['images', 'variants'])
            ->withCount([
                'variants as total_sold' => function (Builder $query) {
                    $query->join('order_items', 'product_variants.id', '=', 'order_items.variant_id')
                        ->selectRaw('SUM(order_items.quantity)');
                }
            ])
            ->orderBy('total_sold', 'desc')
            ->limit($limit)
            ->get();
    }
}
