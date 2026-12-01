<?php

use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\User;

test('他人のレシピには「作った！」を報告できる', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->create();

    expect($user->can('create', [CookReport::class, $recipe]))->toBeTrue();
});

test('自分のレシピには「作った！」を報告できない', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create();

    expect($user->can('create', [CookReport::class, $recipe]))->toBeFalse();
});

test('「作った！」は報告した本人だけが削除できる', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $report = CookReport::factory()->for($owner)->create();

    expect($owner->can('delete', $report))->toBeTrue()
        ->and($other->can('delete', $report))->toBeFalse();
});
