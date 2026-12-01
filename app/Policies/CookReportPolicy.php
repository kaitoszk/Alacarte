<?php

namespace App\Policies;

use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\User;

class CookReportPolicy
{
    /**
     * 自分のレシピには報告できない（自作自演では「作られた」安心材料にならないため）。
     * 下書きへの報告は RecipePolicy::interact で別に弾く。
     */
    public function create(User $user, Recipe $recipe): bool
    {
        return $user->id !== $recipe->user_id;
    }

    public function delete(User $user, CookReport $cookReport): bool
    {
        return $user->id === $cookReport->user_id;
    }
}
