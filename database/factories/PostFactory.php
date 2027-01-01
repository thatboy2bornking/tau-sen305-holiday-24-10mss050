<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Realistic article titles used when a title is not specified explicitly.
     *
     * @var list<string>
     */
    private const TITLES = [
        'Understanding Cloud Computing for Modern Web Applications',
        'What Makes Laravel a Productive PHP Framework?',
        'A Beginner\'s Guide to API Authentication',
        'Cybersecurity Habits Every Student Should Practice',
        'Five Study Habits That Improve Academic Performance',
        'The Role of Continuous Assessment in Learning',
        'How to Build a Portfolio Before Graduation',
        'Preparing for Your First Technical Interview',
        'Writing a Literature Review Without Losing Focus',
        'Turning Classroom Projects into Research Papers',
        'Making the Most of University Orientation Week',
        'Balancing Part-Time Work with Full-Time Study',
        'Simple Ways to Protect Your Mental Health During Exams',
        'Why Sleep Matters More Than Cramming',
        'From Idea to Business Model: A Student\'s Guide',
        'Keeping Simple Records for a Small Business',
        'Understanding Customer Feedback for Early-Stage Startups',
        'How Digital Storytelling Is Reshaping Local Culture',
        'The Basics of Clean Code for Small Projects',
        'Building Effective Team Communication Online',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement(self::TITLES);
        $isPublished = fake()->boolean(75);

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'body' => $this->sampleBody($title),
            'status' => $isPublished ? PostStatus::Published : PostStatus::Draft,
            'published_at' => $isPublished ? fake()->dateTimeBetween('-6 months', '-1 day') : null,
        ];
    }

    /**
     * Indicate that the post is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(1, 120)),
        ]);
    }

    /**
     * Indicate that the post is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * Build a multi-paragraph sample article body.
     */
    private function sampleBody(string $title): string
    {
        $opening = "In this article, we take a practical look at \"{$title}\" and explain why the topic matters to students, educators, and early-career professionals.";

        return implode("\n\n", [
            $opening,
            fake()->realText(450),
            fake()->realText(450),
            'The main lesson is that steady, thoughtful practice matters more than quick shortcuts. Readers are encouraged to reflect on the ideas here and apply one useful step in their own work.',
        ]);
    }
}
