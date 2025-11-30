<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Coffee', 'description' => 'All coffee products'],
            ['name' => 'Tea',    'description' => 'Green, black, matcha and more'],
            ['name' => 'Bakery', 'description' => 'Pastries, breads, croissants'],
            ['name' => 'Merch',  'description' => 'Mugs, tumblers, merch items'],
        ];
        foreach ($rows as $r) {
            Category::firstOrCreate(['name' => $r['name']], $r);
        }
    }
}
