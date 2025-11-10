<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['name' => 'Makanan Utama', 'slug' => 'makanan-utama'],
            ['name' => 'Minuman', 'slug' => 'minuman'],
            ['name' => 'Snack', 'slug' => 'snack'],
            ['name' => 'Kue & Roti', 'slug' => 'kue-roti'],
            ['name' => 'Buah & Sayur', 'slug' => 'buah-sayur'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}