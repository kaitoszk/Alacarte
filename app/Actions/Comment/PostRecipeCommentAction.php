<?php

namespace App\Actions\Comment;

use App\Models\Recipe;
use App\Models\RecipeComment;
use App\Models\User;
use App\Notifications\RecipeCommented;

class PostRecipeCommentAction
{
    /**
     * レシピにコメントを投稿し、レシピの投稿者に通知する（自分のレシピへのコメントは通知しない）。
     */
    public function handle(User $user, Recipe $recipe, string $description): RecipeComment
    {
        $comment = $recipe->comments()->create([
            'user_id' => $user->id,
            'description' => $description,
        ]);

        if ($recipe->user_id !== $user->id) {
            $recipe->user?->notify(new RecipeCommented($comment));
        }

        return $comment;
    }
}
