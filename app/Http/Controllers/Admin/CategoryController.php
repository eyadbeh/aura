<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Repositories\CategoryRepository;

class CategoryController extends Controller
{
    public function __construct(
        private CategoryRepository $categoryRepository
    ) {}

    /**
     * Display category listing.
     */
    public function index()
    {
        $categories = $this->categoryRepository->getAllWithProductCount();
        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Store a new category.
     */
    public function store(StoreCategoryRequest $request)
    {
        $this->categoryRepository->create($request->validated());
        return back()->with('success', 'Category created successfully.');
    }

    /**
     * Update a category.
     */
    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $this->categoryRepository->update($category, $request->validated());
        return back()->with('success', 'Category updated successfully.');
    }

    /**
     * Delete a category.
     */
    public function destroy(Category $category)
    {
        $this->categoryRepository->delete($category);
        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted. Products moved to uncategorized.');
    }
}
