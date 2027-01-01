<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Seed the application's categories.
     */
    public function run(): void
    {
        $categories = [
            'Technology',
            'Education',
            'Career Development',
            'Research & Innovation',
            'Campus Life',
            'Health & Wellness',
            'Business & Entrepreneurship',
            'Culture & Arts',
        ];

        foreach ($categories as $name) {
            // The slug is the stable key, so running the seeder again updates
            // the existing row instead of inserting a duplicate.
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}
