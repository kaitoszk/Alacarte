<?php

namespace App\Notifications;

use App\Models\CookReport;
use Illuminate\Notifications\Notification;

/**
 * 自分のレシピに「作った！」が付いた通知。
 */
class RecipeCooked extends Notification
{
    public function __construct(private readonly CookReport $cookReport) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'cook_report';
    }

    /**
     * @return array<string, int>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'actor_id' => $this->cookReport->user_id,
            'recipe_id' => $this->cookReport->recipe_id,
            'cook_report_id' => $this->cookReport->id,
        ];
    }
}
