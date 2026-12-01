<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\RecipeComment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    private const NOTIFICATIONS_PER_PAGE = 20;

    /**
     * 自分宛ての通知一覧。開いたら未読をすべて既読にする。
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $notifications = $user->notifications()->paginate(self::NOTIFICATIONS_PER_PAGE);
        $notifications->setCollection($this->withTargets($notifications->getCollection()));

        // 取得した行は read_at が null のまま手元にあるので、この画面では未読として強調できる。
        // ヘッダーの未読数は描画の直前に数えるため、このレスポンスから 0 になる
        $user->unreadNotifications()->update(['read_at' => now()]);

        return Inertia::render('notifications/Index', [
            'notifications' => NotificationResource::collection($notifications),
        ]);
    }

    /**
     * 通知には ID だけを保存しているので、相手・レシピ・コメント・「作った！」を種類ごとに1クエリずつまとめて引いて載せる。
     * 退会したユーザーや削除されたレシピ・コメント・「作った！」への通知は、リンク先が無いため除く。
     *
     * @param  Collection<int, DatabaseNotification>  $notifications
     * @return Collection<int, DatabaseNotification>
     */
    private function withTargets(Collection $notifications): Collection
    {
        $actors = User::whereIn('id', $notifications->pluck('data.actor_id')->filter()->unique())->get()->keyBy('id');
        $recipes = Recipe::whereIn('id', $notifications->pluck('data.recipe_id')->filter()->unique())->get()->keyBy('id');
        $comments = RecipeComment::whereIn('id', $notifications->pluck('data.comment_id')->filter()->unique())->get()->keyBy('id');
        $cookReports = CookReport::whereIn('id', $notifications->pluck('data.cook_report_id')->filter()->unique())->get()->keyBy('id');

        return $notifications
            ->each(function (DatabaseNotification $notification) use ($actors, $recipes, $comments, $cookReports) {
                $notification->setRelation('actor', $actors->get($notification->data['actor_id'] ?? null));
                $notification->setRelation('recipe', $recipes->get($notification->data['recipe_id'] ?? null));
                $notification->setRelation('comment', $comments->get($notification->data['comment_id'] ?? null));
                $notification->setRelation('cookReport', $cookReports->get($notification->data['cook_report_id'] ?? null));
            })
            ->filter(fn (DatabaseNotification $notification) => match ($notification->type) {
                'follow' => $notification->actor !== null,
                'favorite' => $notification->actor !== null && $notification->recipe !== null,
                'comment' => $notification->actor !== null && $notification->recipe !== null && $notification->comment !== null,
                'cook_report' => $notification->actor !== null && $notification->recipe !== null && $notification->cookReport !== null,
                default => false,
            })
            ->values();
    }
}
