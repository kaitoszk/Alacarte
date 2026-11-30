<?php

namespace App\Actions\Recipe;

use App\Actions\Image\StoreUploadedImageAction;
use App\Models\Recipe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateRecipeAction
{
    public function __construct(private StoreUploadedImageAction $images) {}

    /**
     * 下書きを $publish = true で保存したときに公開する。公開済みを下書きに戻すことはしない。
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Recipe $recipe, array $data, bool $publish): Recipe
    {
        // 読み込めない画像があれば既存の画像を消す前にエラーにするため、変換は保存より先に済ませる
        $recipeJpeg = isset($data['recipe_image']) ? $this->images->convert($data['recipe_image'], 'recipe_image') : null;
        $stepJpegs = collect($data['steps'] ?? [])->map(fn (array $step, int|string $stepKey) => collect($step['images'] ?? [])
            ->map(fn ($image, int|string $imageKey) => $this->images->convert($image, "steps.{$stepKey}.images.{$imageKey}"))
            ->values()
            ->all()
        )->values();

        return DB::transaction(function () use ($recipe, $data, $publish, $recipeJpeg, $stepJpegs) {
            $recipeImagePath = $recipe->recipe_image_path;

            if ($recipeJpeg !== null) {
                if ($recipeImagePath !== null) {
                    Storage::disk('public')->delete($recipeImagePath);
                }

                $recipeImagePath = $this->images->store($recipeJpeg, 'recipes');
            }

            $recipe->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'recipe_image_path' => $recipeImagePath,
                'cooking_time' => $data['cooking_time'] ?? null,
                'servings' => $data['servings'] ?? null,
                'published_at' => $recipe->published_at ?? ($publish ? now() : null),
            ]);

            // 残す画像はファイルをそのまま使い、新しい手順に付け直す。残さない画像だけファイルを消す
            $recipe->load('steps.stepImages');
            $currentImages = $recipe->steps->flatMap(fn ($step) => $step->stepImages)->keyBy('id');
            $keptIds = collect($data['steps'] ?? [])->flatMap(fn (array $step) => $step['kept_image_ids'] ?? [])->all();
            $currentImages->except($keptIds)->each(
                fn ($stepImage) => Storage::disk('public')->delete($stepImage->step_image_path)
            );

            $recipe->ingredients()->delete();
            $recipe->steps()->delete();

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

                $keptPaths = collect($step['kept_image_ids'] ?? [])
                    ->map(fn ($id) => $currentImages[$id]->step_image_path);
                $newPaths = collect($stepJpegs[$index])
                    ->map(fn (string $jpeg) => $this->images->store($jpeg, 'steps'));

                $createdStep->stepImages()->createMany(
                    $keptPaths->concat($newPaths)->map(fn (string $path) => ['step_image_path' => $path])->all()
                );
            }

            return $recipe;
        });
    }
}
