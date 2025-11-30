<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            ['name' => 'Nike', 'symbol' => 'NK', 'description' => 'Just Do It'],
            ['name' => 'Adidas', 'symbol' => 'AD', 'description' => 'Impossible is Nothing'],
            ['name' => 'Puma', 'symbol' => 'PM', 'description' => 'Forever Faster'],
            ['name' => 'Zara', 'symbol' => 'ZR', 'description' => 'Fashion Retailer'],
            ['name' => 'H&M', 'symbol' => 'HM', 'description' => 'Affordable Fashion'],
            ['name' => 'Uniqlo', 'symbol' => 'UQ', 'description' => 'LifeWear'],
            ['name' => 'Levi\'s', 'symbol' => 'LV', 'description' => 'Denim Brand'],
            ['name' => 'Gap', 'symbol' => 'GP', 'description' => 'American Clothing'],
        ];

        foreach ($brands as $brand) {
            Brand::firstOrCreate(['symbol' => $brand['symbol']], $brand);
        }
    }
}
