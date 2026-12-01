<?php

use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\RecipeComment;
use App\Models\User;
use Illuminate\Http\UploadedFile;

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

test('フォローを外して付け直しても、未読のフォロー通知は1件のまま', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $target));
    $this->actingAs($user)->delete(route('follows.destroy', $target));
    $this->actingAs($user)->post(route('follows.store', $target));

    expect($target->unreadNotifications()->where('type', 'follow')->count())->toBe(1);
});

test('フォロー通知を既読にした後に付け直すと、新しい通知が作られる', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $target));
    $target->unreadNotifications->markAsRead();
    $this->actingAs($user)->delete(route('follows.destroy', $target));
    $this->actingAs($user)->post(route('follows.store', $target));

    expect($target->notifications()->count())->toBe(2);
    expect($target->unreadNotifications()->count())->toBe(1);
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

test('同じ人のコメントでも、投稿のたびに通知される', function () {
    $author = User::factory()->create();
    $commenter = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($commenter)->post(route('comments.store', $recipe), ['description' => '1回目']);
    $this->actingAs($commenter)->post(route('comments.store', $recipe), ['description' => '2回目']);

    expect($author->unreadNotifications()->where('type', 'comment')->count())->toBe(2);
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

test('自分のレシピがお気に入りされると投稿者に favorite 通知が作られる', function () {
    $author = User::factory()->create();
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($user)->post(route('favorites.store', $recipe));

    expect($author->notifications)->toHaveCount(1);
    expect($author->notifications->first())
        ->type->toBe('favorite')
        ->data->toBe(['actor_id' => $user->id, 'recipe_id' => $recipe->id]);
    expect($user->notifications)->toHaveCount(0);
});

test('二重にお気に入りしても通知は1件だけ', function () {
    $author = User::factory()->create();
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($user)->post(route('favorites.store', $recipe));
    $this->actingAs($user)->post(route('favorites.store', $recipe));

    expect($author->notifications)->toHaveCount(1);
});

test('お気に入りを外して付け直しても、未読のお気に入り通知は1件のまま', function () {
    $author = User::factory()->create();
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($user)->post(route('favorites.store', $recipe));
    $this->actingAs($user)->delete(route('favorites.destroy', $recipe));
    $this->actingAs($user)->post(route('favorites.store', $recipe));

    expect($author->unreadNotifications()->where('type', 'favorite')->count())->toBe(1);
});

test('お気に入り通知を既読にした後に付け直すと、新しい通知が作られる', function () {
    $author = User::factory()->create();
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($user)->post(route('favorites.store', $recipe));
    $author->unreadNotifications->markAsRead();
    $this->actingAs($user)->delete(route('favorites.destroy', $recipe));
    $this->actingAs($user)->post(route('favorites.store', $recipe));

    expect($author->notifications()->count())->toBe(2);
    expect($author->unreadNotifications()->count())->toBe(1);
});

test('同じ人でも別のレシピへのお気に入りは、未読があっても別の通知になる', function () {
    $author = User::factory()->create();
    $user = User::factory()->create();
    [$first, $second] = Recipe::factory()->for($author)->count(2)->create();

    $this->actingAs($user)->post(route('favorites.store', $first));
    $this->actingAs($user)->post(route('favorites.store', $second));

    expect($author->unreadNotifications()->where('type', 'favorite')->count())->toBe(2);
});

test('自分のレシピを自分でお気に入りしても通知は作られない', function () {
    $author = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($author)->post(route('favorites.store', $recipe));

    expect($author->favorites()->count())->toBe(1);
    expect($author->notifications)->toHaveCount(0);
});

test('フォローを解除しても通知は残る', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)->post(route('follows.store', $target));
    $this->actingAs($user)->delete(route('follows.destroy', $target));

    expect($target->notifications)->toHaveCount(1);
});

test('共有 props の auth.unread_notifications_count に未読の通知数が入る', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create();
    $others = User::factory()->count(2)->create();

    foreach ($others as $other) {
        $this->actingAs($other)->post(route('follows.store', $user));
    }
    $this->actingAs($others[0])->post(route('favorites.store', $recipe));
    $user->notifications()->latest()->first()->markAsRead();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn ($page) => $page->where('auth.unread_notifications_count', 2));
});

test('未ログイン時の auth.unread_notifications_count は 0 になる', function () {
    $this->get(route('home'))
        ->assertInertia(fn ($page) => $page->where('auth.unread_notifications_count', 0));
});

test('通知一覧に3種類の通知が新しい順で渡される', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create(['title' => '肉じゃが']);
    $actor = User::factory()->create();

    $this->travelTo(now()->subMinutes(3));
    $this->actingAs($actor)->post(route('follows.store', $user));
    $this->travelTo(now()->addMinute());
    $this->actingAs($actor)->post(route('comments.store', $recipe), ['description' => str_repeat('あ', 50)]);
    $this->travelTo(now()->addMinute());
    $this->actingAs($actor)->post(route('favorites.store', $recipe));
    $this->travelBack();

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page
            ->component('notifications/Index')
            ->has('notifications.data', 3)
            ->where('notifications.data.0.type', 'favorite')
            ->where('notifications.data.0.recipe', ['id' => $recipe->id, 'title' => '肉じゃが'])
            ->missing('notifications.data.0.comment')
            ->where('notifications.data.1.type', 'comment')
            ->where('notifications.data.1.comment.excerpt', str_repeat('あ', 40).'…')
            ->where('notifications.data.2.type', 'follow')
            ->missing('notifications.data.2.recipe')
            ->has('notifications.data.2.actor', fn ($actorProp) => $actorProp
                ->where('id', $actor->id)
                ->where('name', $actor->name)
                ->where('handle', $actor->handle)
                ->where('user_image_url', null)
            )
            ->where('notifications.data.2.is_unread', true)
        );
});

test('通知一覧を開くと未読がすべて既読になり、そのレスポンスの未読数は 0 になる', function () {
    $user = User::factory()->create();
    $others = User::factory()->count(21)->create();
    foreach ($others as $other) {
        $this->actingAs($other)->post(route('follows.store', $user));
    }

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn ($page) => $page->where('auth.unread_notifications_count', 21));

    // 1ページ目（20件）だけでなく2ページ目の分も既読になる
    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page
            ->has('notifications.data', 20)
            ->where('notifications.data.0.is_unread', true)
            ->where('auth.unread_notifications_count', 0)
        );

    expect($user->unreadNotifications()->count())->toBe(0);

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page->where('notifications.data.0.is_unread', false));
});

test('他人宛ての通知は一覧に出ず、既読にもならない', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $actor = User::factory()->create();
    $this->actingAs($actor)->post(route('follows.store', $other));

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page->has('notifications.data', 0));

    expect($other->unreadNotifications()->count())->toBe(1);
});

test('退会したユーザーや削除されたレシピ・コメントの通知は一覧に出ない', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create();
    $deletedRecipe = Recipe::factory()->for($user)->create();
    $leaver = User::factory()->create();
    $actor = User::factory()->create();

    $this->actingAs($leaver)->post(route('follows.store', $user));
    $this->actingAs($actor)->post(route('favorites.store', $deletedRecipe));
    $this->actingAs($actor)->post(route('comments.store', $recipe), ['description' => '消すコメント']);
    $this->actingAs($actor)->post(route('follows.store', $user));

    $leaver->delete();
    $deletedRecipe->delete();
    RecipeComment::firstOrFail()->delete();

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page
            ->has('notifications.data', 1)
            ->where('notifications.data.0.type', 'follow')
            ->where('notifications.data.0.actor.id', $actor->id)
        );
});

test('未ログインでは通知一覧を開けない', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});

test('自分のレシピに「作った！」が付くと投稿者に cook_report 通知が作られる', function () {
    $author = User::factory()->create();
    $cook = User::factory()->create();
    $recipe = Recipe::factory()->for($author)->create();

    $this->actingAs($cook)->post(route('cook-reports.store', $recipe), [
        'image' => UploadedFile::fake()->image('cooked.png'),
        'comment' => '作りました！',
    ]);

    $cookReport = CookReport::sole();
    expect($author->notifications)->toHaveCount(1);
    expect($author->notifications->first())
        ->type->toBe('cook_report')
        ->data->toBe(['actor_id' => $cook->id, 'recipe_id' => $recipe->id, 'cook_report_id' => $cookReport->id]);
    expect($cook->notifications)->toHaveCount(0);
});

test('通知一覧に「作った！」の通知がレシピ付きで渡され、削除された「作った！」の通知は出ない', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->for($user)->create(['title' => '肉じゃが']);
    $actor = User::factory()->create();
    $post = fn () => $this->actingAs($actor)->post(route('cook-reports.store', $recipe), [
        'image' => UploadedFile::fake()->image('cooked.png'),
        'comment' => '作りました！',
    ]);

    $post();
    CookReport::sole()->delete();
    $post();

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page
            ->has('notifications.data', 1)
            ->where('notifications.data.0.type', 'cook_report')
            ->where('notifications.data.0.recipe', ['id' => $recipe->id, 'title' => '肉じゃが'])
            ->where('notifications.data.0.actor.id', $actor->id)
            ->missing('notifications.data.0.comment')
        );
});
