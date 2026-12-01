<?php

namespace Database\Factories;

use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\User;
use Database\Factories\Support\PlaceholderImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CookReport>
 */
class CookReportFactory extends Factory
{
    /**
     * @var list<string>
     */
    private static array $comments = [
        '作りました！家族に好評でした。',
        '手順どおりで失敗なくできました。',
        '少し甘めにアレンジしました。',
        'リピート確定です！',
        'お弁当に入れました。',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipe_id' => Recipe::factory(),
            'image_path' => fn () => PlaceholderImage::store('cook_reports', 'Cooked'),
            'comment' => fake()->randomElement(self::$comments),
        ];
    }
}
