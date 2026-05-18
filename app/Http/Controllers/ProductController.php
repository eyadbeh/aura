<?php

namespace App\Http\Controllers;

use App\Repositories\ProductRepository;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
        $filters = $request->validate([
            'size' => ['nullable', Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL'])],
            'color' => ['nullable', 'string', 'max:50'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'gte:min_price'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        // Add category filter if present
        $products = $this->productRepository->getFiltered($filters, 12);

        // Get available filter options
        $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        $colors = ProductVariant::where('stock', '>', 0)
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
