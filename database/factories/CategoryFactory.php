<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Realistic category names used when a category is not specified explicitly.
     *
     * @var list<string>
     */
    private const NAMES = [
        'Technology',
        'Education',
        'Career Development',
        'Research & Innovation',
        'Campus Life',
        'Health & Wellness',
        'Business & Entrepreneurship',
        'Culture & Arts',
        'Science',
        'Environment',
        'Leadership',
        'Communication',
        'Design',
        'Finance',
        'Law & Society',
        'Sports',
        'Travel',
        'Books & Literature',
        'Music',
        'Volunteering',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // The numeric suffix keeps factory categories distinct from seeded
        // categories and from each other without relying on Faker's unique pool.
        $name = fake()->randomElement(self::NAMES).' '.fake()->unique()->numerify('####');

        return [
            'name' => $name,
            'slug' => Str::slug($name),
        ];
    }
}
