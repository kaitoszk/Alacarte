<?php

namespace App\Notifications;

use App\Models\RecipeComment;
use Illuminate\Notifications\Notification;

/**
 * 自分のレシピにコメントが付いた通知。
 */
class RecipeCommented extends Notification
{
    public function __construct(private readonly RecipeComment $comment) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'comment';
    }

    /**
     * @return array<string, int>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'actor_id' => $this->comment->user_id,
            'recipe_id' => $this->comment->recipe_id,
            'comment_id' => $this->comment->id,
        ];
    }
}
