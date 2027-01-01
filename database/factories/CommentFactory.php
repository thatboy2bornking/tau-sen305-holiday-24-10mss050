<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /**
     * Realistic reader responses used for sample comments.
     *
     * @var list<string>
     */
    private const RESPONSES = [
        'This is a very helpful article. The explanation is clear and practical.',
        'Thank you for sharing this. I especially like the emphasis on consistency.',
        'I had not thought about the topic in this way before. This gave me a new perspective.',
        'Well written and easy to follow. I will be trying some of these ideas this week.',
        'This came at the right time for me. The examples made the message much clearer.',
        'Great points. I would love to read a follow-up with more real-life examples.',
        'I shared this with a friend who is also interested in the topic. Very useful.',
        'The article is balanced and realistic. It does not promise quick shortcuts.',
        'I appreciate how the writer broke the ideas down step by step.',
        'This is a timely reminder for students. More articles like this, please.',
        'Clear, concise, and relevant. The section on practical next steps stood out to me.',
        'I found the discussion encouraging. It is easy to feel overwhelmed at first.',
        'Good read. I will keep this article saved for future reference.',
        'The topic is important and often overlooked. Thanks for bringing attention to it.',
        'I tried one of the suggestions and it already helped me stay more focused.',
        'Excellent write-up. The introduction captured my attention immediately.',
        'This is useful for group projects as well. I plan to recommend it to my teammates.',
        'I like that the article focuses on small habits that are easy to maintain.',
        'Very informative. Could you also write about how to measure progress over time?',
        'This deserves more attention. It is one of the clearest explanations I have read.',
        'The examples are relatable and make the advice feel achievable.',
        'Thanks for putting this together. I learned something new from reading it.',
        'I agree with the main message. Consistency really does make a difference.',
        'A thoughtful piece. It left me with several ideas to think about.',
        'Short enough to finish during a break, but still full of useful points.',
        'I am new to this area and did not feel lost at any point. Well done.',
        'This would be a great resource for new students joining the university.',
        'The article reminded me to revisit my goals and plan my time more carefully.',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_id' => Post::factory()->published(),
            'user_id' => User::factory(),
            'body' => fake()->randomElement(self::RESPONSES),
        ];
    }
}
