<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\StoreVariantRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ProductService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService
    ) {}

    /**
     * Display product listing.
     */
    public function index(Request $request)
    {
        $query = Product::with(['category', 'images', 'variants']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $products = $query->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.products.index', compact('products'));
    }

    /**
     * Show create product form.
     */
    public function create()
    {
        $categories = Category::all();
        return view('admin.products.create', compact('categories'));
    }

    /**
     * Store a new product.
     */
    public function store(StoreProductRequest $request)
    {
        $product = $this->productService->create($request->validated());

        // Handle image uploads
        if ($request->hasFile('images')) {
            $this->productService->addImages($product, $request->file('images'));
        }

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product created successfully.');
    }

    /**
     * Show edit product form.
     */
    public function edit(Product $product)
    {
        $product->load(['category', 'images', 'variants']);
        $categories = Category::all();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    /**
     * Update a product.
     */
    public function update(UpdateProductRequest $request, Product $product)
    {
        $this->productService->update($product, $request->validated());

        // Handle new image uploads
        if ($request->hasFile('images')) {
            $this->productService->addImages($product, $request->file('images'));
        }

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product updated successfully.');
    }

    /**
     * Delete a product.
     */
    public function destroy(Product $product)
    {
        $this->productService->delete($product);
        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    /**
     * Add images to a product.
     */
    public function addImages(Request $request, Product $product)
    {
        $request->validate([
            'images' => 'required|array',
            'images.*' => 'image|mimes:jpeg,png,webp|max:5120',
        ]);

        $this->productService->addImages($product, $request->file('images'));

        return back()->with('success', 'Images uploaded successfully.');
    }

    /**
     * Remove a product image.
     */
    public function removeImage(ProductImage $image)
    {
        $this->productService->removeImage($image);

        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Image removed.');
    }

    /**
     * Reorder product images.
     */
    public function reorderImages(Request $request, Product $product)
    {
        $request->validate(['order' => 'required|array']);
        $this->productService->reorderImages($product, $request->input('order'));

        return response()->json(['success' => true]);
    }

    /**
     * Add a variant to a product.
     */
    public function addVariant(StoreVariantRequest $request, Product $product)
    {
        try {
            $this->productService->addVariant($product, $request->validated());
            return back()->with('success', 'Variant added successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['variant' => $e->getMessage()]);
        }
    }

    /**
     * Update a product variant.
     */
    public function updateVariant(Request $request, ProductVariant $variant)
    {
        $data = $request->validate([
            'stock' => 'required|integer|min:0',
        ]);

        try {
            $this->productService->updateVariant($variant, $data);
            return back()->with('success', 'Variant updated.');
        } catch (\Exception $e) {
            return back()->withErrors(['variant' => $e->getMessage()]);
        }
    }

    /**
     * Delete a product variant.
     */
    public function deleteVariant(ProductVariant $variant)
    {
        $this->productService->deleteVariant($variant);
        return back()->with('success', 'Variant deleted.');
    }
}
