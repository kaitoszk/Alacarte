<?php

namespace App\Actions\Favorite;

use App\Models\Recipe;
use App\Models\User;
use App\Notifications\RecipeFavorited;

class FavoriteRecipeAction
{
    /**
     * お気に入りに登録する。二重登録しても1件になるよう firstOrCreate を使い、
     * 新しく登録したときだけレシピの投稿者に通知する（自分のレシピは通知しない）。
     */
    public function handle(User $user, Recipe $recipe): void
    {
        $favorite = $user->favorites()->firstOrCreate(['recipe_id' => $recipe->id]);

        if ($favorite->wasRecentlyCreated && $recipe->user_id !== $user->id) {
            $recipe->user?->notify(new RecipeFavorited($user, $recipe));
        }
    }
}
