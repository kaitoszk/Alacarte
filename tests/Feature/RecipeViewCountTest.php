<?php

use App\Models\Recipe;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->recipe = Recipe::factory()->for($this->owner)->create(['view_count' => 0]);
});

test('投稿者本人が詳細を開いても閲覧数は増えないが、閲覧履歴には残る', function () {
    $this->actingAs($this->owner)->get(route('recipes.show', $this->recipe))->assertOk();

    expect($this->recipe->fresh()->view_count)->toBe(0);
    $this->assertDatabaseHas('recipe_views', [
        'user_id' => $this->owner->id,
        'recipe_id' => $this->recipe->id,
    ]);
});

test('他のユーザーが詳細を開くと閲覧数が増える', function () {
    $this->actingAs(User::factory()->create())->get(route('recipes.show', $this->recipe))->assertOk();

    expect($this->recipe->fresh()->view_count)->toBe(1);
});

test('ログイン中のユーザーが1時間以内に開き直しても閲覧数は増えない', function () {
    $viewer = User::factory()->create();

    $this->actingAs($viewer)->get(route('recipes.show', $this->recipe));
    $this->travel(59)->minutes();
    $this->actingAs($viewer)->get(route('recipes.show', $this->recipe));

    expect($this->recipe->fresh()->view_count)->toBe(1);
});

test('ログイン中のユーザーが最後に見てから1時間を過ぎて開くと閲覧数が増える', function () {
    $viewer = User::factory()->create();

    $this->actingAs($viewer)->get(route('recipes.show', $this->recipe));
    $this->travel(61)->minutes();
    $this->actingAs($viewer)->get(route('recipes.show', $this->recipe));

    expect($this->recipe->fresh()->view_count)->toBe(2);
});

test('1時間は最後に見た時刻から測るので、開き直し続ける間は増えない', function () {
    $viewer = User::factory()->create();

    $this->actingAs($viewer)->get(route('recipes.show', $this->recipe));
    $this->travel(50)->minutes();
    $this->actingAs($viewer)->get(route('recipes.show', $this->recipe));
    $this->travel(50)->minutes();
    $this->actingAs($viewer)->get(route('recipes.show', $this->recipe));

    expect($this->recipe->fresh()->view_count)->toBe(1);
});

test('別のユーザーの閲覧はそれぞれ数える', function () {
    $this->actingAs(User::factory()->create())->get(route('recipes.show', $this->recipe));
    $this->actingAs(User::factory()->create())->get(route('recipes.show', $this->recipe));

    expect($this->recipe->fresh()->view_count)->toBe(2);
});

test('未ログインのユーザーが1時間以内に開き直しても閲覧数は増えない', function () {
    $this->get(route('recipes.show', $this->recipe));
    $this->travel(59)->minutes();
    $this->get(route('recipes.show', $this->recipe));

    expect($this->recipe->fresh()->view_count)->toBe(1);
});

test('未ログインのユーザーが最後に見てから1時間を過ぎて開くと閲覧数が増える', function () {
    $this->get(route('recipes.show', $this->recipe));
    $this->travel(61)->minutes();
    $this->get(route('recipes.show', $this->recipe));

    expect($this->recipe->fresh()->view_count)->toBe(2);
});

test('未ログインのユーザーでも、別のレシピの閲覧はそれぞれ数える', function () {
    $other = Recipe::factory()->create(['view_count' => 0]);

    $this->get(route('recipes.show', $this->recipe));
    $this->get(route('recipes.show', $other));

    expect($this->recipe->fresh()->view_count)->toBe(1)
        ->and($other->fresh()->view_count)->toBe(1);
});
