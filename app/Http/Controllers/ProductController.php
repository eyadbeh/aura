<?php

namespace App\Http\Controllers;

use App\Repositories\ProductRepository;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private ProductRepository $productRepository
    ) {}

    /**
     * Display product listing with filters and pagination.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['size', 'color', 'min_price', 'max_price', 'category']);

        // Add category filter if present
        $products = $this->productRepository->getFiltered($filters, 12);

        // Get available filter options
        $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        $colors = \App\Models\ProductVariant::where('stock', '>', 0)
            ->distinct()
            ->pluck('color')
            ->sort()
            ->values();

        return view('products.index', compact('products', 'filters', 'sizes', 'colors'));
    }

    /**
     * Display a single product detail page.
     */
    public function show(string $slug)
    {
        $product = $this->productRepository->findBySlug($slug);

        if (!$product) {
            abort(404);
        }

        $relatedProducts = $this->productRepository->getRelated($product, 4);

        return view('products.show', compact('product', 'relatedProducts'));
    }
}
