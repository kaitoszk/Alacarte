<?php

namespace App\Notifications;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * 自分のレシピがお気に入りされた通知。
 */
class RecipeFavorited extends Notification
{
    public function __construct(
        private readonly User $user,
        private readonly Recipe $recipe,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'favorite';
    }

    /**
     * @return array<string, int>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'actor_id' => $this->user->id,
            'recipe_id' => $this->recipe->id,
        ];
    }
}
