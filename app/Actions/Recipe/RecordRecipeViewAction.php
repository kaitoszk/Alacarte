<?php

namespace App\Actions\Recipe;

use App\Models\Recipe;
use App\Models\RecipeView;
use App\Models\User;
use Carbon\CarbonInterface;

class RecordRecipeViewAction
{
    /**
     * 同じ人が開き直しても、最後に見てからこの分数がたつまでは閲覧数を増やさない
     */
    public const COUNT_INTERVAL_MINUTES = 60;

    /**
     * レシピ詳細を開いたことを、閲覧数と閲覧履歴に反映する。
     * 投稿者本人の閲覧と、最後に見てから1時間たっていない再閲覧は閲覧数に数えない（閲覧履歴には残す）。
     */
    public function handle(?User $user, Recipe $recipe): void
    {
        // 下書きは本人のプレビューなので閲覧数にも閲覧履歴にも数えない
        if (! $recipe->isPublished()) {
            return;
        }

        // 履歴を更新すると前回の閲覧時刻が消えるので、先に読んでおく
        $lastViewedAt = $user ? $this->lastViewedAtByUser($user, $recipe) : null;

        if ($user?->id !== $recipe->user_id && $this->intervalPassed($lastViewedAt)) {
            $recipe->increment('view_count');
        }

        if ($user) {
            $this->recordHistory($user, $recipe);
        }
    }

    private function intervalPassed(?CarbonInterface $lastViewedAt): bool
    {
        return $lastViewedAt === null
            || $lastViewedAt->lte(now()->subMinutes(self::COUNT_INTERVAL_MINUTES));
    }

    private function lastViewedAtByUser(User $user, Recipe $recipe): ?CarbonInterface
    {
        return RecipeView::where('user_id', $user->id)
            ->where('recipe_id', $recipe->id)
            ->first()?->viewed_at;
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
