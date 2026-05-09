<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Categories
        $categories = [];
        foreach (['Classic Collection', 'Premium Basics', 'Limited Edition', 'Streetwear', 'Athletic Fit'] as $name) {
            $categories[] = Category::create(['name' => $name]);
        }

        // Products
        $products = [
            ['name' => 'Midnight Noir Tee', 'description' => 'A sleek, all-black premium cotton t-shirt with a subtle matte finish. Perfect for any occasion.', 'material' => '100% Egyptian Cotton', 'price' => 349.00, 'category' => 0, 'featured' => true],
            ['name' => 'Arctic White Essential', 'description' => 'Crisp white t-shirt made from premium long-staple cotton. The foundation of every wardrobe.', 'material' => '100% Supima Cotton', 'price' => 299.00, 'category' => 1, 'featured' => true],
            ['name' => 'Sahara Sand Oversized', 'description' => 'Relaxed oversized fit in warm sand tones. Comfort meets luxury in this statement piece.', 'material' => 'Cotton-Linen Blend', 'price' => 449.00, 'category' => 0, 'featured' => true],
            ['name' => 'Ocean Blue V-Neck', 'description' => 'Deep ocean blue v-neck with reinforced collar. Sophisticated style for the modern man.', 'material' => '95% Cotton, 5% Elastane', 'price' => 329.00, 'category' => 1, 'featured' => true],
            ['name' => 'Charcoal Grey Henley', 'description' => 'Classic henley design in premium charcoal grey. Three-button placket with vintage-wash finish.', 'material' => '100% Organic Cotton', 'price' => 399.00, 'category' => 0, 'featured' => true],
            ['name' => 'Forest Green Pocket Tee', 'description' => 'Rich forest green with single chest pocket detail. Minimal design, maximum impact.', 'material' => 'Cotton Jersey', 'price' => 279.00, 'category' => 3, 'featured' => false],
            ['name' => 'Burgundy Crew Neck', 'description' => 'Deep burgundy crew neck with premium finishing. A bold choice for the confident individual.', 'material' => '100% Pima Cotton', 'price' => 319.00, 'category' => 0, 'featured' => true],
            ['name' => 'Slate Performance Tee', 'description' => 'Engineered for movement with moisture-wicking technology. From gym to street seamlessly.', 'material' => 'Performance Polyester Blend', 'price' => 389.00, 'category' => 4, 'featured' => true],
            ['name' => 'Olive Military Tee', 'description' => 'Military-inspired olive green with heavyweight construction. Built to last.', 'material' => 'Heavyweight Cotton 220gsm', 'price' => 369.00, 'category' => 3, 'featured' => false],
            ['name' => 'Pearl Ivory Longline', 'description' => 'Extended length silhouette in elegant pearl ivory. The epitome of modern minimalism.', 'material' => 'Modal-Cotton Blend', 'price' => 429.00, 'category' => 2, 'featured' => true],
            ['name' => 'Graphite Drop Shoulder', 'description' => 'Contemporary drop shoulder design in sophisticated graphite. Effortlessly cool.', 'material' => 'French Terry Cotton', 'price' => 459.00, 'category' => 2, 'featured' => false],
            ['name' => 'Navy Blue Classic', 'description' => 'Timeless navy blue in a perfect regular fit. Your everyday go-to tee upgraded.', 'material' => '100% Combed Cotton', 'price' => 259.00, 'category' => 1, 'featured' => false],
        ];

        $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
        $colors = ['Black', 'White', 'Navy', 'Grey'];

        foreach ($products as $pData) {
            $product = Product::create([
                'name' => $pData['name'],
                'slug' => Str::slug($pData['name']),
                'description' => $pData['description'],
                'material' => $pData['material'],
                'price' => $pData['price'],
                'category_id' => $categories[$pData['category']]->id,
                'is_featured' => $pData['featured'],
            ]);

            // Create variants for each product
            $numColors = rand(2, 4);
            $selectedColors = array_slice($colors, 0, $numColors);
            foreach ($selectedColors as $color) {
                foreach ($sizes as $size) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'size' => $size,
                        'color' => $color,
                        'stock' => rand(0, 25),
                    ]);
                }
            }
        }
    }
}
