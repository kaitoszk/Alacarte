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
