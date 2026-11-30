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
     * 外して付け直したときは、同じ人・同じレシピの未読のお気に入り通知が残っていれば作らない。
     */
    public function handle(User $user, Recipe $recipe): void
    {
        $favorite = $user->favorites()->firstOrCreate(['recipe_id' => $recipe->id]);

        $author = $recipe->user;

        if (! $favorite->wasRecentlyCreated || $author === null || $author->is($user)) {
            return;
        }

        $hasUnread = $author->unreadNotifications()
            ->where('type', 'favorite')
            ->where('data->actor_id', $user->id)
            ->where('data->recipe_id', $recipe->id)
            ->exists();

        if (! $hasUnread) {
            $author->notify(new RecipeFavorited($user, $recipe));
        }
    }
}
