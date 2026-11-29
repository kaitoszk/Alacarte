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

test('閲覧履歴は最後に見た順に並ぶ', function () {
    $user = User::factory()->create();
    $older = Recipe::factory()->create();
    $newer = Recipe::factory()->create();

    RecipeView::create(['user_id' => $user->id, 'recipe_id' => $older->id, 'viewed_at' => now()->subHour()]);
    RecipeView::create(['user_id' => $user->id, 'recipe_id' => $newer->id, 'viewed_at' => now()]);

    $this->actingAs($user)->get(route('history.index'))
        ->assertInertia(fn ($page) => $page
            ->component('history/Index')
            ->has('recipes.data', 2)
            ->where('recipes.data.0.id', $newer->id)
            ->where('recipes.data.1.id', $older->id)
        );
});

test('閲覧履歴は直近20件まで表示する', function () {
    $user = User::factory()->create();
    $recipes = Recipe::factory()->count(21)->create();

    foreach ($recipes as $i => $recipe) {
        RecipeView::create(['user_id' => $user->id, 'recipe_id' => $recipe->id, 'viewed_at' => now()->addMinutes($i)]);
    }

    $this->actingAs($user)->get(route('history.index'))
        ->assertInertia(fn ($page) => $page
            ->has('recipes.data', 20)
            ->where('recipes.data.0.id', $recipes->last()->id)
            // 一番古い1件が落ちる
            ->where('recipes.data.19.id', $recipes[1]->id)
        );
});

test('削除済み・下書きに戻ったレシピは閲覧履歴に出ない', function () {
    $user = User::factory()->create();
    $visible = Recipe::factory()->create();
    $deleted = Recipe::factory()->create();
    $unpublished = Recipe::factory()->create();

    foreach ([$visible, $deleted, $unpublished] as $recipe) {
        RecipeView::create(['user_id' => $user->id, 'recipe_id' => $recipe->id, 'viewed_at' => now()]);
    }
    $deleted->delete();
    $unpublished->update(['published_at' => null]);

    $this->actingAs($user)->get(route('history.index'))
        ->assertInertia(fn ($page) => $page
            ->has('recipes.data', 1)
            ->where('recipes.data.0.id', $visible->id)
        );
});

test('閲覧履歴には他人の履歴が出ない', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $recipe = Recipe::factory()->create();

    RecipeView::create(['user_id' => $other->id, 'recipe_id' => $recipe->id, 'viewed_at' => now()]);

    $this->actingAs($user)->get(route('history.index'))
        ->assertInertia(fn ($page) => $page->has('recipes.data', 0));
});

test('未ログインでは閲覧履歴を開けない', function () {
    $this->get(route('history.index'))->assertRedirect(route('login'));
});
