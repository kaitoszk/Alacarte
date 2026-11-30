<?php

namespace App\Actions\Recipe;

use App\Models\Recipe;
use App\Models\RecipeView;
use App\Models\User;

class RecordRecipeViewAction
{
    /**
     * レシピ詳細を開いたことを、閲覧数と閲覧履歴に反映する。
     * 投稿者本人の閲覧は閲覧数に数えない（閲覧履歴には残す）。
     */
    public function handle(?User $user, Recipe $recipe): void
    {
        // 下書きは本人のプレビューなので閲覧数にも閲覧履歴にも数えない
        if (! $recipe->isPublished()) {
            return;
        }

        if ($user?->id !== $recipe->user_id) {
            $recipe->increment('view_count');
        }

        if ($user) {
            $this->recordHistory($user, $recipe);
        }
    }

    /**
     * 同じレシピは1件のまま viewed_at だけ更新する。
     * 同時に開いてもユニーク制約違反にならないよう、SELECT を挟まず upsert 1文で書く。
     */
    private function recordHistory(User $user, Recipe $recipe): void
    {
        RecipeView::upsert(
            [['user_id' => $user->id, 'recipe_id' => $recipe->id, 'viewed_at' => now()]],
            ['user_id', 'recipe_id'],
            ['viewed_at'],
        );
    }
}
