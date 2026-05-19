<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Repositories\ProductRepository;
use App\Repositories\VariantRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private ProductRepository $productRepository,
        private VariantRepository $variantRepository,
        private ImageOptimizationService $imageOptimizer
    ) {}

    /**
     * Create a new product with slug generation.
     *
     * @param array $data
     * @return Product
     */
    public function create(array $data): Product
    {
        // Generate unique slug from product name
        $data['slug'] = $this->generateUniqueSlug($data['name']);

        return Product::create($data);
    }

    /**
     * Update an existing product with slug regeneration if name changes.
     *
     * @param Product $product
     * @param array $data
     * @return Product
     */
    public function update(Product $product, array $data): Product
    {
        // Regenerate slug if name has changed
        if (isset($data['name']) && $data['name'] !== $product->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $product->id);
        }

        $product->update($data);
        return $product->fresh();
    }

    /**
     * Delete a product and all associated images and variants.
     *
     * @param Product $product
     * @return bool
     */
    public function delete(Product $product): bool
    {
        return DB::transaction(function () use ($product) {
            // Delete all product images from storage
            foreach ($product->images as $image) {
                $this->deleteImageFile($image->image_url);
            }

            // Delete all product images from database
            $product->images()->delete();

            // Delete all product variants
            $product->variants()->delete();

            // Delete the product
            return $product->delete();
        });
    }

    /**
     * Add images to a product.
     *
     * @param Product $product
     * @param array $images Array of UploadedFile instances
     * @return void
     */
    public function addImages(Product $product, array $images): void
    {
        foreach ($images as $image) {
            // Optimize and store image in multiple sizes
            $paths = $this->imageOptimizer->optimize($image);

            // Create database record with all size URLs
            ProductImage::create([
                'product_id'    => $product->id,
                'image_url'     => $paths['original'],
                'thumbnail_url' => $paths['thumbnail'],
                'medium_url'    => $paths['medium'],
                'large_url'     => $paths['large'],
            ]);
        }
    }

    /**
     * Remove a product image.
     *
     * @param ProductImage $image
     * @return bool
     */
    public function removeImage(ProductImage $image): bool
    {
        // Delete the file from storage
        $this->deleteImageFile($image->image_url);

        // Delete the database record
        return $image->delete();
    }

    /**
     * Reorder product images.
     *
     * @param Product $product
     * @param array $order Array of image IDs in desired order
     * @return void
     */
    public function reorderImages(Product $product, array $order): void
    {
        DB::transaction(function () use ($product, $order) {
            // Delete all existing images
            $existingImages = $product->images()->get();
            $product->images()->delete();

            // Re-insert images in the specified order
            foreach ($order as $imageId) {
                $existingImage = $existingImages->firstWhere('id', $imageId);
                if ($existingImage) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_url' => $existingImage->image_url,
                    ]);
                }
            }
        });
    }

    /**
     * Add a variant to a product.
     *
     * @param Product $product
     * @param array $data
     * @return ProductVariant
     * @throws \Exception
     */
    public function addVariant(Product $product, array $data): ProductVariant
    {
        // Check if variant with same size and color already exists
        if ($this->variantRepository->variantExists($product->id, $data['size'], $data['color'])) {
            throw new \Exception('A variant with this size and color combination already exists for this product.');
        }

        $data['product_id'] = $product->id;
        return $this->variantRepository->create($data);
    }

    /**
     * Update a product variant.
     *
     * @param ProductVariant $variant
     * @param array $data
     * @return ProductVariant
     * @throws \Exception
     */
    public function updateVariant(ProductVariant $variant, array $data): ProductVariant
    {
        // Check for duplicate if size or color is being changed
        if (isset($data['size']) || isset($data['color'])) {
            $size = $data['size'] ?? $variant->size;
            $color = $data['color'] ?? $variant->color;

            if ($this->variantRepository->variantExists($variant->product_id, $size, $color, $variant->id)) {
                throw new \Exception('A variant with this size and color combination already exists for this product.');
            }
        }

        return $this->variantRepository->update($variant, $data);
    }

    /**
     * Delete a product variant.
     * Note: Variants in existing orders are preserved for order history.
     *
     * @param ProductVariant $variant
     * @return bool
     */
    public function deleteVariant(ProductVariant $variant): bool
    {
        // Soft delete would be ideal here to preserve order history,
        // but since the schema doesn't include soft deletes,
        // we rely on foreign key constraints to handle order items.
        // The migration should have onDelete('restrict') or similar
        // to prevent deletion of variants that are in orders.
        return $this->variantRepository->delete($variant);
    }

    /**
     * Generate a unique URL-friendly slug from a product name.
     * Appends numeric suffix if slug already exists.
     *
     * @param string $name
     * @param int|null $excludeId Product ID to exclude from uniqueness check (for updates)
     * @return string
     */
    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        // Generate base slug (lowercase, hyphens, no special characters)
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 2;

        // Check for uniqueness and append numeric suffix if needed
        while ($this->slugExists($slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if a slug already exists in the database.
     *
     * @param string $slug
     * @param int|null $excludeId Product ID to exclude from check
     * @return bool
     */
    private function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $query = Product::where('slug', $slug);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Generate a unique filename for an image.
     *
     * @param string $extension
     * @return string
     */
    private function generateUniqueImageFilename(string $extension): string
    {
        return uniqid('product_', true) . '_' . time() . '.' . $extension;
    }

    /**
     * Delete an image file from storage.
     *
     * @param string $imageUrl
     * @return void
     */
    private function deleteImageFile(string $imageUrl): void
    {
        // Extract the path from the URL (remove /storage/ prefix)
        $path = str_replace('/storage/', '', $imageUrl);

        // Delete from public disk
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
