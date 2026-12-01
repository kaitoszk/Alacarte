<?php

namespace App\Http\Controllers;

use App\Actions\Recipe\CreateRecipeAction;
use App\Actions\Recipe\RecordRecipeViewAction;
use App\Actions\Recipe\UpdateRecipeAction;
use App\Http\Requests\IndexRecipeRequest;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Http\Resources\CookReportResource;
use App\Http\Resources\RecipeCommentResource;
use App\Http\Resources\RecipeResource;
use App\Models\MealPlan;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecipeController extends Controller
{
    /** レシピ詳細で一度に出す「作った！」の件数 */
    public const COOK_REPORTS_PER_PAGE = 12;

    /**
     * Display a listing of the resource.
     */
    public function index(IndexRecipeRequest $request): Response
    {
        $this->authorize('viewAny', Recipe::class);

        $keyword = $request->validated('q');
        $time = $request->validated('time') !== null ? (int) $request->validated('time') : null;
        $sort = $request->validated('sort') ?? 'new';

        $recipes = Recipe::query()
            ->published()
            ->search($keyword)
            ->cookableWithin($time)
            ->with('user')
            ->withCount(['favorites', 'comments'])
            ->withFavoritedBy($request->user())
            // 人気順はお気に入り数の多い順。同数なら新しい順
            ->when($sort === 'popular', fn ($recipes) => $recipes->orderByDesc('favorites_count'))
            ->latest('published_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('recipes/Index', [
            'recipes' => RecipeResource::collection($recipes),
            'filters' => ['q' => $keyword, 'time' => $time, 'sort' => $sort],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $this->authorize('create', Recipe::class);

        return Inertia::render('recipes/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRecipeRequest $request, CreateRecipeAction $action): RedirectResponse
    {
        $this->authorize('create', Recipe::class);

        $recipe = $action->handle($request->user(), $request->validated(), $request->publishes());

        return $this->redirectAfterSave($recipe);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Recipe $recipe, RecordRecipeViewAction $recordView): Response
    {
        $this->authorize('view', $recipe);

        $recordView->handle($request->user(), $recipe, $request->session());

        $recipe->load(['user', 'ingredients', 'steps.stepImages'])
            ->loadCount(['favorites', 'comments', 'cookReports'])
            ->loadExists(['favorites as is_favorited' => fn ($favorites) => $favorites->where('user_id', $request->user()?->id)]);

        // 「作った！」は新しい順に COOK_REPORTS_PER_PAGE 件ずつ。投稿者はまとめて解決する（N+1対策）
        $cookReports = $recipe->cookReports()
            ->with('user')
            ->latest()
            ->latest('id')
            ->simplePaginate(self::COOK_REPORTS_PER_PAGE, pageName: 'cook_reports_page');

        // コメントは新しい順。投稿者といいね数・いいね済みをまとめて解決する（N+1対策）
        $comments = $recipe->comments()
            ->with('user')
            ->withCount('goods')
            ->withGoodedBy($request->user())
            ->latest()
            ->get();

        return Inertia::render('recipes/Show', [
            'recipe' => new RecipeResource($recipe),
            'comments' => RecipeCommentResource::collection($comments),
            // 「もっと見る」（cook_reports_page を付けた partial reload）では、画面側で既存の一覧の後ろに連結される。
            // 連結できるのは配列だけなので、{ data: [...] } で包まずに中身の配列を渡す
            'cookReports' => Inertia::merge(fn () => CookReportResource::collection($cookReports->items())->response($request)->getData(true)['data']),
            'cookReportsNextPage' => $cookReports->hasMorePages() ? $cookReports->currentPage() + 1 : null,
            'isFollowingAuthor' => (bool) $request->user()?->followings()->whereKey($recipe->user_id)->exists(),
            'isInCart' => (bool) $request->user()?->carts()->where('recipe_id', $recipe->id)->exists(),
            // 献立に追加できる日付（日本時間の今日〜13日後）。サーバーの検証と同じ範囲を選択肢に出す
            'mealPlanDates' => $request->user() ? MealPlan::addableDates() : [],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Recipe $recipe): Response
    {
        $this->authorize('update', $recipe);

        $recipe->load(['ingredients', 'steps.stepImages']);

        return Inertia::render('recipes/Edit', [
            'recipe' => new RecipeResource($recipe),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRecipeRequest $request, Recipe $recipe, UpdateRecipeAction $action): RedirectResponse
    {
        $this->authorize('update', $recipe);

        $action->handle($recipe, $request->validated(), $request->publishes());

        return $this->redirectAfterSave($recipe);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Recipe $recipe): RedirectResponse
    {
        $this->authorize('delete', $recipe);

        $wasPublished = $recipe->isPublished();

        $recipe->delete();

        return to_route($wasPublished ? 'recipes.index' : 'drafts.index');
    }

    /**
     * 下書きは続きを書けるよう編集画面へ、公開したものは詳細へ戻す。
     */
    private function redirectAfterSave(Recipe $recipe): RedirectResponse
    {
        return $recipe->isPublished()
            ? to_route('recipes.show', $recipe)
            : to_route('recipes.edit', $recipe);
    }
}
