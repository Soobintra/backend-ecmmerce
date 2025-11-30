<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Kilogram',   'symbol' => 'kg',  'description' => 'Weight unit'],
            ['name' => 'Gram',       'symbol' => 'g',   'description' => 'Weight unit'],
            ['name' => 'Milliliter', 'symbol' => 'ml',  'description' => 'Liquid unit'],
            ['name' => 'Piece',      'symbol' => 'pcs', 'description' => 'Count unit'],
        ];

        foreach ($rows as $r) {
            Unit::firstOrCreate(['symbol' => $r['symbol']], $r);
        }
    }
}
