<?php

namespace App\Http\Controllers;

use App\Repositories\ProductRepository;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private ProductRepository $productRepository
    ) {}

    /**
     * Display search results page.
     */
    public function index(Request $request)
    {
        $query = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ])['q'];

        $products = $this->productRepository->search($query, 12);

        return view('search.index', [
            'products' => $products,
            'query' => $query,
        ]);
    }

    /**
     * Return search suggestions as JSON (for live search).
     */
    public function suggestions(Request $request)
    {
        $query = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ])['q'];

        $products = $this->productRepository->searchSuggestions($query, 5);

        return response()->json([
            'results' => $products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'price' => number_format($p->price, 2),
                'image' => $p->primaryImage(),
                'url' => route('products.show', $p->slug),
            ]),
        ]);
    }
}
