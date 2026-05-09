<?php

namespace App\Repositories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository
{
    /**
     * Get all categories.
     *
     * @return Collection
     */
    public function getAll(): Collection
    {
        return Category::all();
    }

    /**
     * Find a category by ID.
     *
     * @param int $id
     * @return Category|null
     */
    public function findById(int $id): ?Category
    {
        return Category::find($id);
    }

    /**
     * Find a category by name.
     *
     * @param string $name
     * @return Category|null
     */
    public function findByName(string $name): ?Category
    {
        return Category::where('name', $name)->first();
    }

    /**
     * Create a new category.
     *
     * @param array $data
     * @return Category
     */
    public function create(array $data): Category
    {
        return Category::create($data);
    }

    /**
     * Update a category.
     *
     * @param Category $category
     * @param array $data
     * @return Category
     */
    public function update(Category $category, array $data): Category
    {
        $category->update($data);
        return $category->fresh();
    }

    /**
     * Delete a category.
     * Sets category_id to null for all associated products.
     *
     * @param Category $category
     * @return bool
     */
    public function delete(Category $category): bool
    {
        // Set category_id to null for all products in this category
        $category->products()->update(['category_id' => null]);

        return $category->delete();
    }

    /**
     * Check if a category name already exists.
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $query = Category::where('name', $name);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Get categories with product count.
     *
     * @return Collection
     */
    public function getAllWithProductCount(): Collection
    {
        return Category::withCount('products')->get();
    }
}
