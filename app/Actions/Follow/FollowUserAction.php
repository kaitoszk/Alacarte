<?php

namespace App\Actions\Follow;

use App\Models\Follow;
use App\Models\User;
use App\Notifications\UserFollowed;

class FollowUserAction
{
    /**
     * ユーザーをフォローする。二重フォローしても1件になるよう firstOrCreate を使い、
     * 新しくフォローしたときだけ相手に通知する（連打で通知が増えないように）。
     * 解除して付け直したときは、同じ相手からの未読のフォロー通知が残っていれば作らない。
     */
    public function handle(User $follower, User $followed): void
    {
        $follow = Follow::firstOrCreate([
            'follower_id' => $follower->id,
            'followed_id' => $followed->id,
        ]);

        // 自己フォローは Policy で弾いているが、通知側でも自分宛てには送らない
        if (! $follow->wasRecentlyCreated || $follower->is($followed)) {
            return;
        }

        $hasUnread = $followed->unreadNotifications()
            ->where('type', 'follow')
            ->where('data->actor_id', $follower->id)
            ->exists();

        if (! $hasUnread) {
            $followed->notify(new UserFollowed($follower));
        }
    }
}
