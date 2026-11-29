<?php

use App\Models\Recipe;
use App\Models\RecipeComment;
use App\Models\User;

test('フォローされると相手に follow 通知が作られる', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $target));

    expect($target->notifications)->toHaveCount(1);
    expect($target->notifications->first())
        ->type->toBe('follow')
        ->data->toBe(['actor_id' => $user->id])
        ->read_at->toBeNull();
    expect($user->notifications)->toHaveCount(0);
});

test('二重にフォローしても通知は1件だけ', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $target));
    $this->actingAs($user)->post(route('follows.store', $target));

    expect($target->notifications)->toHaveCount(1);
});

test('自分自身へのフォローでは通知が作られない', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $user))->assertForbidden();

    expect($user->notifications)->toHaveCount(0);
});

test('自分のレシピにコメントが付くと投稿者に comment 通知が作られる', function () {
    $author = User::factory()->create();
    $commenter = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($commenter)->post(route('comments.store', $recipe), ['description' => 'おいしかったです']);

    $comment = RecipeComment::firstOrFail();
    expect($author->notifications)->toHaveCount(1);
    expect($author->notifications->first())
        ->type->toBe('comment')
        ->data->toBe(['actor_id' => $commenter->id, 'recipe_id' => $recipe->id, 'comment_id' => $comment->id]);
    expect($commenter->notifications)->toHaveCount(0);
});

test('自分のレシピに自分でコメントしても通知は作られない', function () {
    $author = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($author)->post(route('comments.store', $recipe), ['description' => '補足です']);

    expect(RecipeComment::count())->toBe(1);
    expect($author->notifications)->toHaveCount(0);
});

test('コメントの通知は先にコメントした他の人には届かない', function () {
    $author = User::factory()->create();
    $earlier = User::factory()->create();
    $later = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($earlier)->post(route('comments.store', $recipe), ['description' => '1件目']);
    $this->actingAs($later)->post(route('comments.store', $recipe), ['description' => '2件目']);

    expect($author->notifications)->toHaveCount(2);
    expect($earlier->notifications)->toHaveCount(0);
});

test('フォローを解除しても通知は残る', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $target));
    $this->actingAs($user)->delete(route('follows.destroy', $target));

    expect($target->notifications)->toHaveCount(1);
});
