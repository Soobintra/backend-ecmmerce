<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Brand;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Categories
        $menClothing = Category::firstOrCreate(['name' => 'Men\'s Clothing'], ['description' => 'Clothing for men']);
        $womenClothing = Category::firstOrCreate(['name' => 'Women\'s Clothing'], ['description' => 'Clothing for women']);
        $shoes = Category::firstOrCreate(['name' => 'Shoes'], ['description' => 'Footwear']);
        $accessories = Category::firstOrCreate(['name' => 'Accessories'], ['description' => 'Fashion accessories']);

        // Units
        $pcs = Unit::firstOrCreate(['symbol' => 'pcs'], ['name' => 'Piece', 'description' => 'Count unit']);

        // Brands
        $nike = Brand::firstOrCreate(['symbol' => 'NK'], ['name' => 'Nike', 'description' => 'Just Do It']);
        $adidas = Brand::firstOrCreate(['symbol' => 'AD'], ['name' => 'Adidas', 'description' => 'Impossible is Nothing']);
        $zara = Brand::firstOrCreate(['symbol' => 'ZR'], ['name' => 'Zara', 'description' => 'Fashion Retailer']);
        $hm = Brand::firstOrCreate(['symbol' => 'HM'], ['name' => 'H&M', 'description' => 'Affordable Fashion']);

        // Products
        $products = [
            // Men's Clothing
            ['sku' => 'MEN-TSHIRT-001', 'name' => 'Classic White T-Shirt', 'category' => $menClothing, 'brand' => $hm, 'price' => 12.99, 'size' => 'M', 'color' => 'White', 'type' => 'Casual', 'image' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=400'],
            ['sku' => 'MEN-JEANS-001', 'name' => 'Slim Fit Jeans', 'category' => $menClothing, 'brand' => $zara, 'price' => 49.99, 'size' => '32', 'color' => 'Blue', 'type' => 'Denim', 'image' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=400'],
            ['sku' => 'MEN-SHIRT-001', 'name' => 'Formal Dress Shirt', 'category' => $menClothing, 'brand' => $zara, 'price' => 34.99, 'size' => 'L', 'color' => 'Blue', 'type' => 'Formal', 'image' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=400'],
            ['sku' => 'MEN-HOODIE-001', 'name' => 'Sport Hoodie', 'category' => $menClothing, 'brand' => $nike, 'price' => 59.99, 'size' => 'L', 'color' => 'Black', 'type' => 'Sportswear', 'image' => 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=400'],

            // Women's Clothing
            ['sku' => 'WOM-DRESS-001', 'name' => 'Summer Floral Dress', 'category' => $womenClothing, 'brand' => $zara, 'price' => 45.99, 'size' => 'M', 'color' => 'Floral', 'type' => 'Casual', 'image' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=400'],
            ['sku' => 'WOM-BLOUSE-001', 'name' => 'Silk Blouse', 'category' => $womenClothing, 'brand' => $hm, 'price' => 29.99, 'size' => 'S', 'color' => 'White', 'type' => 'Formal', 'image' => 'https://images.unsplash.com/photo-1564257577-3ffe9e8e8f0e?w=400'],
            ['sku' => 'WOM-JEANS-001', 'name' => 'High Waist Jeans', 'category' => $womenClothing, 'brand' => $zara, 'price' => 54.99, 'size' => '28', 'color' => 'Black', 'type' => 'Denim', 'image' => 'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=400'],
            ['sku' => 'WOM-SKIRT-001', 'name' => 'Pleated Midi Skirt', 'category' => $womenClothing, 'brand' => $hm, 'price' => 32.99, 'size' => 'M', 'color' => 'Navy', 'type' => 'Casual', 'image' => 'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?w=400'],

            // Shoes
            ['sku' => 'SHOE-SNEAK-001', 'name' => 'Air Max Sneakers', 'category' => $shoes, 'brand' => $nike, 'price' => 129.99, 'size' => '42', 'color' => 'White/Red', 'type' => 'Sneakers', 'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=400'],
            ['sku' => 'SHOE-SNEAK-002', 'name' => 'Ultraboost Running Shoes', 'category' => $shoes, 'brand' => $adidas, 'price' => 149.99, 'size' => '43', 'color' => 'Black', 'type' => 'Running', 'image' => 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=400'],
            ['sku' => 'SHOE-BOOT-001', 'name' => 'Leather Ankle Boots', 'category' => $shoes, 'brand' => $zara, 'price' => 89.99, 'size' => '39', 'color' => 'Brown', 'type' => 'Boots', 'image' => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=400'],

            // Accessories
            ['sku' => 'ACC-BAG-001', 'name' => 'Leather Backpack', 'category' => $accessories, 'brand' => $nike, 'price' => 79.99, 'size' => 'One Size', 'color' => 'Black', 'type' => 'Bag', 'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=400'],
            ['sku' => 'ACC-HAT-001', 'name' => 'Baseball Cap', 'category' => $accessories, 'brand' => $nike, 'price' => 24.99, 'size' => 'One Size', 'color' => 'Black', 'type' => 'Hat', 'image' => 'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?w=400'],
            ['sku' => 'ACC-BELT-001', 'name' => 'Leather Belt', 'category' => $accessories, 'brand' => $zara, 'price' => 29.99, 'size' => 'M', 'color' => 'Brown', 'type' => 'Belt', 'image' => 'https://images.unsplash.com/photo-1624222247344-550fb60583bb?w=400'],
        ];

        foreach ($products as $p) {
            Product::updateOrCreate(
                ['sku' => $p['sku']],
                [
                    'category_id' => $p['category']->id,
                    'brand_id' => $p['brand']->id,
                    'unit_id' => $pcs->id,
                    'name' => $p['name'],
                    'price' => $p['price'],
                    'size' => $p['size'] ?? null,
                    'color' => $p['color'] ?? null,
                    'type' => $p['type'] ?? null,
                    'image' => $p['image'],
                    'active' => true,
                    'description' => 'High quality ' . strtolower($p['name']),
                ]
            );
        }
    }
}
