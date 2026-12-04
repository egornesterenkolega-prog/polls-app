<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(base_path('media/categories.json')), true);

        foreach ($items as $item) {
            Category::firstOrCreate(
                ['title_key' => Category::makeKey($item['title'])],
                ['title' => $item['title']]
            );
        }
    }
}
