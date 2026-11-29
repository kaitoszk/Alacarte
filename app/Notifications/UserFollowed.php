<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * フォローされた通知。キューは使わず、フォローと同じリクエスト内で notifications テーブルに書く。
 */
class UserFollowed extends Notification
{
    public function __construct(private readonly User $follower) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * クラス名を変えても既存の行が読めるよう、type には短い名前を保存する。
     */
    public function databaseType(object $notifiable): string
    {
        return 'follow';
    }

    /**
     * 名前などは表示時に引き直すので ID だけ持つ。
     *
     * @return array<string, int>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'actor_id' => $this->follower->id,
        ];
    }
}
