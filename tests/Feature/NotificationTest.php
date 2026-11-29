<?php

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

test('フォローを解除しても通知は残る', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $target));
    $this->actingAs($user)->delete(route('follows.destroy', $target));

    expect($target->notifications)->toHaveCount(1);
});
