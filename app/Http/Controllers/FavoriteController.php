<?php

namespace App\Http\Controllers;

use App\Actions\Favorite\FavoriteRecipeAction;
use App\Http\Resources\RecipeResource;
use App\Models\Favorite;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavoriteController extends Controller
{
    /**
     * お気に入り登録したレシピの一覧。
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $recipes = Recipe::query()
            ->whereIn('id', $user->favorites()->select('recipe_id'))
            ->published()
            ->with('user')
            ->withCount(['favorites', 'comments'])
            ->withFavoritedBy($user)
            ->latest('published_at')
            ->paginate(20);

        return Inertia::render('favorites/Index', [
            'recipes' => RecipeResource::collection($recipes),
        ]);
    }

    /**
     * お気に入りに登録する。
     */
    public function store(Request $request, Recipe $recipe, FavoriteRecipeAction $action): RedirectResponse
    {
        $this->authorize('create', Favorite::class);
        $this->authorize('interact', $recipe);

        $action->handle($request->user(), $recipe);

        return back();
    }

    /**
     * お気に入りを解除する。
     */
    public function destroy(Request $request, Recipe $recipe): RedirectResponse
    {
        $favorite = $request->user()->favorites()->where('recipe_id', $recipe->id)->first();

        if ($favorite === null) {
            return back();
        }

        $this->authorize('delete', $favorite);

        $favorite->delete();

        return back();
    }
}
