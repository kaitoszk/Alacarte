<?php

use App\Models\Favorite;
use App\Models\Ingredient;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\RecipeComment;
use App\Models\RecipeView;
use App\Models\User;

beforeEach(function () {
    $this->author = User::factory()->create();
    $this->recipe = Recipe::factory()->for($this->author)->create(['title' => '残る肉じゃが']);

    $this->withdrawn = User::factory()->create();
    $this->withdrawnRecipe = Recipe::factory()->for($this->withdrawn)->create(['title' => '退会者の肉じゃが']);
    Ingredient::factory()->for($this->withdrawnRecipe)->create(['name' => '退会者だけの材料']);

    $this->viewer = User::factory()->create();
});

/** 作者を退会させる（ソフトデリート）。データを用意してから呼ぶ */
function withdraw(User $user): void
{
    $user->delete();
}

test('みんなのレシピに退会ユーザーのレシピは出ない', function () {
    withdraw($this->withdrawn);

    $this->get(route('home'))->assertInertia(fn ($page) => $page
        ->has('recipes.data', 1)
        ->where('recipes.data.0.id', $this->recipe->id)
    );
});

test('フォロー中フィードに退会ユーザーのレシピは出ない', function () {
    $this->viewer->followings()->attach([$this->author->id, $this->withdrawn->id]);
    withdraw($this->withdrawn);

    $this->actingAs($this->viewer)->get(route('home', ['tab' => 'following']))->assertInertia(fn ($page) => $page
        ->has('recipes.data', 1)
        ->where('recipes.data.0.id', $this->recipe->id)
    );
});

test('レシピ一覧と検索に退会ユーザーのレシピは出ない', function () {
    withdraw($this->withdrawn);

    $this->get(route('recipes.index'))->assertInertia(fn ($page) => $page
        ->has('recipes.data', 1)
        ->where('recipes.data.0.id', $this->recipe->id)
    );
    $this->get(route('recipes.index', ['q' => '肉じゃが']))->assertInertia(fn ($page) => $page
        ->has('recipes.data', 1)
        ->where('recipes.data.0.id', $this->recipe->id)
    );
});

test('材料検索に退会ユーザーのレシピは出ない', function () {
    withdraw($this->withdrawn);

    $this->get(route('recipes.by-ingredients', ['ingredients' => ['退会者だけの材料']]))->assertInertia(fn ($page) => $page
        ->has('recipes.data', 0)
    );
});

test('おまかせの候補に退会ユーザーのレシピは含めない', function () {
    withdraw($this->withdrawn);

    // ランダムなので何度引いても残るレシピだけが選ばれることを確かめる
    foreach (range(1, 5) as $_) {
        $this->get(route('recipes.random'))->assertRedirect(route('recipes.show', $this->recipe));
    }
});

test('お気に入り一覧に退会ユーザーのレシピは出ない', function () {
    Favorite::factory()->for($this->viewer)->for($this->recipe)->create();
    Favorite::factory()->for($this->viewer)->for($this->withdrawnRecipe)->create();
    withdraw($this->withdrawn);

    $this->actingAs($this->viewer)->get(route('favorites.index'))->assertInertia(fn ($page) => $page
        ->has('recipes.data', 1)
        ->where('recipes.data.0.id', $this->recipe->id)
    );
});

test('閲覧履歴に退会ユーザーのレシピは出ない', function () {
    RecipeView::create(['user_id' => $this->viewer->id, 'recipe_id' => $this->recipe->id, 'viewed_at' => now()->subHour()]);
    RecipeView::create(['user_id' => $this->viewer->id, 'recipe_id' => $this->withdrawnRecipe->id, 'viewed_at' => now()]);
    withdraw($this->withdrawn);

    $this->actingAs($this->viewer)->get(route('history.index'))->assertInertia(fn ($page) => $page
        ->has('recipes.data', 1)
        ->where('recipes.data.0.id', $this->recipe->id)
    );
});

test('退会ユーザーのレシピ詳細は 404 になり、閲覧数も増えない', function () {
    $viewCount = $this->withdrawnRecipe->view_count;
    withdraw($this->withdrawn);

    $this->get(route('recipes.show', $this->withdrawnRecipe))->assertNotFound();
    $this->actingAs($this->viewer)->get(route('recipes.show', $this->withdrawnRecipe))->assertNotFound();

    expect($this->withdrawnRecipe->fresh()->view_count)->toBe($viewCount);
});

test('退会ユーザーのレシピにはお気に入り・買い物リスト・献立追加・コメントができない', function () {
    withdraw($this->withdrawn);
    $this->actingAs($this->viewer);

    $this->post(route('favorites.store', $this->withdrawnRecipe))->assertNotFound();
    $this->post(route('carts.store', $this->withdrawnRecipe))->assertNotFound();
    $this->post(route('meal-plans.store', $this->withdrawnRecipe), ['date' => MealPlan::addableDates()[0]])->assertNotFound();
    $this->post(route('comments.store', $this->withdrawnRecipe), ['description' => 'テスト'])->assertNotFound();

    expect($this->withdrawnRecipe->favorites()->count())->toBe(0)
        ->and($this->viewer->carts()->count())->toBe(0)
        ->and($this->viewer->mealPlans()->count())->toBe(0)
        ->and($this->withdrawnRecipe->comments()->count())->toBe(0);
});

test('退会ユーザーのコメントは詳細に出ず、コメント数にも数えない', function () {
    $kept = RecipeComment::factory()->for($this->recipe)->for($this->viewer)->create();
    RecipeComment::factory()->for($this->recipe)->for($this->withdrawn)->create();
    withdraw($this->withdrawn);

    $this->get(route('recipes.show', $this->recipe))->assertInertia(fn ($page) => $page
        ->where('recipe.data.comments_count', 1)
        ->has('comments.data', 1)
        ->where('comments.data.0.id', $kept->id)
    );
    $this->get(route('recipes.index'))->assertInertia(fn ($page) => $page
        ->where('recipes.data.0.comments_count', 1)
    );
});
