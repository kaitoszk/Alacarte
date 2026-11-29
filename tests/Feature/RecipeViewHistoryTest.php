<?php

use App\Models\Recipe;
use App\Models\RecipeView;
use App\Models\User;

test('ログインユーザーがレシピ詳細を見ると閲覧履歴に残る', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->create();

    $this->actingAs($user)->get(route('recipes.show', $recipe))->assertOk();

    $this->assertDatabaseHas('recipe_views', [
        'user_id' => $user->id,
        'recipe_id' => $recipe->id,
    ]);
});

test('同じレシピを再度見ても1件のまま、閲覧時刻が更新される', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->create();

    $this->travelTo(now()->subDay());
    $this->actingAs($user)->get(route('recipes.show', $recipe));
    $this->travelBack();

    $this->freezeTime();
    $this->actingAs($user)->get(route('recipes.show', $recipe));

    $views = RecipeView::where('user_id', $user->id)->where('recipe_id', $recipe->id)->get();
    expect($views)->toHaveCount(1)
        ->and($views->first()->viewed_at->equalTo(now()->startOfSecond()))->toBeTrue();
});

test('未ログインでは閲覧履歴に残らない', function () {
    $recipe = Recipe::factory()->create();

    $this->get(route('recipes.show', $recipe))->assertOk();

    expect(RecipeView::count())->toBe(0);
});

test('下書きのプレビューは閲覧履歴に残らない', function () {
    $user = User::factory()->create();
    $draft = Recipe::factory()->draft()->for($user)->create();

    $this->actingAs($user)->get(route('recipes.show', $draft))->assertOk();

    expect(RecipeView::count())->toBe(0);
});
