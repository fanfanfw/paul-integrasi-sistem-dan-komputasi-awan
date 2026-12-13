<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $shirts = [
            ['Kaos Putih', 'M', 75000, 10, 20],
            ['Kaos Putih', 'L', 75000, 8, 14],
            ['Kaos Hitam', 'M', 78000, 9, 16],
            ['Kaos Hitam', 'L', 78000, 7, 19],
            ['Kaos Abu', 'M', 80000, 5, 12],
            ['Kaos Biru', 'S', 80000, 6, 10],
            ['Kaos Biru', 'XL', 85000, 8, 13],
            ['Kaos Hijau', 'M', 82000, 7, 15],
            ['Kaos Cokelat', 'L', 82000, 6, 11],
            ['Kaos Merah', 'XL', 85000, 5, 17],
        ];

        foreach ($shirts as $index => [$name, $size, $price, $stockA, $stockB]) {
            DB::table('products')->insertOrIgnore([
                'sku' => sprintf('KAOS-%02d', $index + 1),
                'name' => $name,
                'size' => $size,
                'price' => $price,
                'stock_a' => $stockA,
                'stock_b' => $stockB,
                'min_stock_a' => 4,
            ]);
        }
    }
}
