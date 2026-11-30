<?php

namespace App\Actions\Recipe;

use App\Models\Recipe;
use App\Models\RecipeView;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Carbon;

class RecordRecipeViewAction
{
    /**
     * 同じ人が開き直しても、最後に見てからこの分数がたつまでは閲覧数を増やさない
     */
    public const COUNT_INTERVAL_MINUTES = 60;

    /**
     * 未ログインのときに、レシピID => 最後に見た時刻（UNIX秒）を持つセッションのキー
     */
    private const SESSION_KEY = 'viewed_recipes';

    /**
     * レシピ詳細を開いたことを、閲覧数と閲覧履歴に反映する。
     * 投稿者本人の閲覧と、最後に見てから1時間たっていない再閲覧は閲覧数に数えない（閲覧履歴には残す）。
     */
    public function handle(?User $user, Recipe $recipe, Session $session): void
    {
        // 下書きは本人のプレビューなので閲覧数にも閲覧履歴にも数えない
        if (! $recipe->isPublished()) {
            return;
        }

        // 履歴を更新すると前回の閲覧時刻が消えるので、先に読んでおく
        $lastViewedAt = $user
            ? $this->lastViewedAtByUser($user, $recipe)
            : $this->lastViewedAtInSession($session, $recipe);

        if ($user?->id !== $recipe->user_id && $this->intervalPassed($lastViewedAt)) {
            $recipe->increment('view_count');
        }

        if ($user) {
            $this->recordHistory($user, $recipe);
        } else {
            $this->rememberInSession($session, $recipe);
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

    private function lastViewedAtInSession(Session $session, Recipe $recipe): ?CarbonInterface
    {
        $timestamp = $session->get(self::SESSION_KEY, [])[$recipe->id] ?? null;

        return $timestamp === null ? null : Carbon::createFromTimestamp($timestamp);
    }

    /**
     * 見るたびに時刻を更新する。セッションが膨らまないよう、1時間を過ぎたものはここで捨てる。
     */
    private function rememberInSession(Session $session, Recipe $recipe): void
    {
        $threshold = now()->subMinutes(self::COUNT_INTERVAL_MINUTES)->getTimestamp();

        $viewed = array_filter(
            $session->get(self::SESSION_KEY, []),
            fn (int $viewedAt) => $viewedAt > $threshold,
        );
        $viewed[$recipe->id] = now()->getTimestamp();

        $session->put(self::SESSION_KEY, $viewed);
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
