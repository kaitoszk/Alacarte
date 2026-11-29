<?php

namespace App\Http\Controllers;

use App\Http\Resources\RecipeResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    /**
     * 最近見たレシピ。最後に見た順に直近20件。削除・下書きに戻ったレシピは除く。
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $recipes = $user->recipeViews()
            ->whereHas('recipe', fn ($recipe) => $recipe->published())
            ->with(['recipe' => fn ($recipe) => $recipe
                ->with('user')
                ->withCount(['favorites', 'comments'])
                ->withFavoritedBy($user),
            ])
            ->latest('viewed_at')
            ->limit(20)
            ->get()
            ->pluck('recipe');

        return Inertia::render('history/Index', [
            'recipes' => RecipeResource::collection($recipes),
        ]);
    }
}
