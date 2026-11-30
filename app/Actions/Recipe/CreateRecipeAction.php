<?php

namespace App\Actions\Recipe;

use App\Actions\Image\StoreUploadedImageAction;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateRecipeAction
{
    public function __construct(private StoreUploadedImageAction $images) {}

    /**
     * 下書き（$publish = false）はタイトル以外が未入力の場合がある。
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data, bool $publish): Recipe
    {
        // 読み込めない画像があれば何も保存せずにエラーにするため、変換は保存より先に済ませる
        $recipeJpeg = isset($data['recipe_image']) ? $this->images->convert($data['recipe_image'], 'recipe_image') : null;
        $stepJpegs = collect($data['steps'] ?? [])->map(fn (array $step, int|string $stepKey) => collect($step['images'] ?? [])
            ->map(fn ($image, int|string $imageKey) => $this->images->convert($image, "steps.{$stepKey}.images.{$imageKey}"))
            ->values()
            ->all()
        )->values();

        return DB::transaction(function () use ($user, $data, $publish, $recipeJpeg, $stepJpegs) {
            $recipe = Recipe::create([
                'user_id' => $user->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'recipe_image_path' => $recipeJpeg !== null ? $this->images->store($recipeJpeg, 'recipes') : null,
                'cooking_time' => $data['cooking_time'] ?? null,
                'servings' => $data['servings'] ?? null,
                'published_at' => $publish ? now() : null,
            ]);

            $recipe->ingredients()->createMany(
                collect($data['ingredients'] ?? [])->values()->map(fn (array $ingredient, int $index) => [
                    'order_number' => $index + 1,
                    // 下書きの途中まで入力した行は空欄を '' で保存する
                    'name' => $ingredient['name'] ?? '',
                    'quantity' => $ingredient['quantity'] ?? '',
                ])->all()
            );

            foreach (collect($data['steps'] ?? [])->values() as $index => $step) {
                $createdStep = $recipe->steps()->create([
                    'order_number' => $index + 1,
                    'description' => $step['description'] ?? '',
                ]);

                $createdStep->stepImages()->createMany(
                    collect($stepJpegs[$index])->map(fn (string $jpeg) => [
                        'step_image_path' => $this->images->store($jpeg, 'steps'),
                    ])->all()
                );
            }

            return $recipe;
        });
    }
}
