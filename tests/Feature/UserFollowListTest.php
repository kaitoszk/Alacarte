<?php

use App\Models\Follow;
use App\Models\User;

test('フォロー中一覧にはそのユーザーがフォローしている人だけが並ぶ', function () {
    $user = User::factory()->create();
    $followed = User::factory()->create();
    $other = User::factory()->create();

    Follow::factory()->create(['follower_id' => $user->id, 'followed_id' => $followed->id]);
    // 逆向き（other が user をフォロー）は含まれない
    Follow::factory()->create(['follower_id' => $other->id, 'followed_id' => $user->id]);

    $this->get(route('users.following', $user))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('users/Follows')
            ->where('type', 'following')
            ->where('user.data.id', $user->id)
            ->where('user.data.followings_count', 1)
            ->where('user.data.followers_count', 1)
            ->has('users.data', 1)
            ->where('users.data.0.id', $followed->id)
        );
});

test('フォロワー一覧にはそのユーザーをフォローしている人だけが並ぶ', function () {
    $user = User::factory()->create();
    $follower = User::factory()->create();
    $other = User::factory()->create();

    Follow::factory()->create(['follower_id' => $follower->id, 'followed_id' => $user->id]);
    Follow::factory()->create(['follower_id' => $user->id, 'followed_id' => $other->id]);

    $this->get(route('users.followers', $user))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('users/Follows')
            ->where('type', 'followers')
            ->has('users.data', 1)
            ->where('users.data.0.id', $follower->id)
        );
});

test('フォローした日時が新しい順に並ぶ', function () {
    $user = User::factory()->create();
    [$old, $new] = User::factory()->count(2)->create();

    Follow::factory()->create(['follower_id' => $user->id, 'followed_id' => $old->id, 'created_at' => now()->subDay()]);
    Follow::factory()->create(['follower_id' => $user->id, 'followed_id' => $new->id, 'created_at' => now()]);

    $this->get(route('users.following', $user))
        ->assertInertia(fn ($page) => $page
            ->where('users.data.0.id', $new->id)
            ->where('users.data.1.id', $old->id)
        );
});

test('20件ずつページ送りされる', function () {
    $user = User::factory()->create();

    foreach (User::factory()->count(21)->create() as $follower) {
        Follow::factory()->create(['follower_id' => $follower->id, 'followed_id' => $user->id]);
    }

    $this->get(route('users.followers', $user))
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 20)
            ->where('users.meta.last_page', 2)
        );

    $this->get(route('users.followers', ['user' => $user, 'page' => 2]))
        ->assertInertia(fn ($page) => $page->has('users.data', 1));
});

test('ログイン中は各行に閲覧者がフォローしているかが含まれる', function () {
    $viewer = User::factory()->create();
    $user = User::factory()->create();
    [$followedByViewer, $notFollowedByViewer] = User::factory()->count(2)->create();

    Follow::factory()->create(['follower_id' => $user->id, 'followed_id' => $followedByViewer->id, 'created_at' => now()]);
    Follow::factory()->create(['follower_id' => $user->id, 'followed_id' => $notFollowedByViewer->id, 'created_at' => now()->subDay()]);
    Follow::factory()->create(['follower_id' => $viewer->id, 'followed_id' => $followedByViewer->id]);

    $this->actingAs($viewer)
        ->get(route('users.following', $user))
        ->assertInertia(fn ($page) => $page
            ->where('users.data.0.id', $followedByViewer->id)
            ->where('users.data.0.is_following', true)
            ->where('users.data.1.id', $notFollowedByViewer->id)
            ->where('users.data.1.is_following', false)
        );
});

test('ゲストでも閲覧でき、is_following は含まれない', function () {
    $user = User::factory()->create();
    $follower = User::factory()->create();
    Follow::factory()->create(['follower_id' => $follower->id, 'followed_id' => $user->id]);

    $this->get(route('users.followers', $user))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->missing('users.data.0.is_following')
        );
});

test('存在しない handle は404になる', function () {
    $this->get('/users/no-such-user/following')->assertNotFound();
    $this->get('/users/no-such-user/followers')->assertNotFound();
});

test('退会したユーザーはフォロー中・フォロワー一覧にも件数にも出ない', function () {
    $user = User::factory()->create();
    [$kept, $withdrawn] = User::factory()->count(2)->create();

    foreach ([$kept, $withdrawn] as $other) {
        Follow::factory()->create(['follower_id' => $user->id, 'followed_id' => $other->id]);
        Follow::factory()->create(['follower_id' => $other->id, 'followed_id' => $user->id]);
    }
    $withdrawn->delete();

    $this->get(route('users.following', $user))
        ->assertInertia(fn ($page) => $page
            ->where('user.data.followings_count', 1)
            ->where('user.data.followers_count', 1)
            ->has('users.data', 1)
            ->where('users.data.0.id', $kept->id)
        );
    $this->get(route('users.followers', $user))
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $kept->id)
        );
});
