<?php

namespace App\Http\Controllers;

use App\Repositories\ProductRepository;

class HomeController extends Controller
{
    public function __construct(
        private ProductRepository $productRepository
    ) {}

    /**
     * Display the homepage with featured products and new arrivals.
     */
    public function index()
    {
        $featured = $this->productRepository->getFeatured(8);
        $newArrivals = $this->productRepository->getNewArrivals(8);

        return view('home', compact('featured', 'newArrivals'));
    }
}
