<?php

namespace App\Actions\Recipe;

use App\Models\Recipe;
use App\Models\RecipeView;
use App\Models\User;

class RecordRecipeViewAction
{
    /**
     * レシピを見たことを閲覧履歴に残す。同じレシピは1件のまま viewed_at だけ更新する。
     * 同時に開いてもユニーク制約違反にならないよう、SELECT を挟まず upsert 1文で書く。
     */
    public function handle(User $user, Recipe $recipe): void
    {
        RecipeView::upsert(
            [['user_id' => $user->id, 'recipe_id' => $recipe->id, 'viewed_at' => now()]],
            ['user_id', 'recipe_id'],
            ['viewed_at'],
        );
    }
}
