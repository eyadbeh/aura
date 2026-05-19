<?php

namespace App\Repositories;

use App\Models\Product;
use App\Models\OrderItem;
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
        return Product::with(['category', 'images', 'variants'])
            ->where('is_featured', true)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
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
        return Product::with(['category', 'images', 'variants'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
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
        $query = Product::with(['category', 'images', 'variants']);

        if (!empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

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

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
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
        return Product::with(['category', 'images', 'variants'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->limit($limit)
            ->get();
    }

    /**
     * Search products by query string across name, description, material, and category.
     *
     * @param string $query
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function search(string $query, int $perPage = 12): LengthAwarePaginator
    {
        $term = '%' . $query . '%';

        return Product::with(['category', 'images', 'variants'])
            ->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('material', 'like', $term)
                    ->orWhereHas('category', function (Builder $cq) use ($term) {
                        $cq->where('name', 'like', $term);
                    });
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Get quick search suggestions (limited results for live search).
     *
     * @param string $query
     * @param int $limit
     * @return Collection
     */
    public function searchSuggestions(string $query, int $limit = 5): Collection
    {
        $term = '%' . $query . '%';

        return Product::with(['images'])
            ->select('id', 'name', 'slug', 'price')
            ->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('material', 'like', $term);
            })
            ->orderByDesc('is_featured')
            ->limit($limit)
            ->get();
    }

    /**
     * Get best-selling products ranked by total quantity sold.
     *
     * @param int $limit
     * @return Collection
     */
    public function getBestSellers(int $limit = 10): Collection
    {
        $sales = OrderItem::query()
            ->select('product_id')
            ->selectRaw('SUM(quantity) as total_sold')
            ->groupBy('product_id');

        return Product::with(['category', 'images', 'variants'])
            ->leftJoinSub($sales, 'sales', function ($join) {
                $join->on('products.id', '=', 'sales.product_id');
            })
            ->select('products.*')
            ->selectRaw('COALESCE(sales.total_sold, 0) as total_sold')
            ->orderBy('total_sold', 'desc')
            ->orderByDesc('products.created_at')
            ->orderByDesc('products.id')
            ->limit($limit)
            ->get();
    }
}
