<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserProfileResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FollowListController extends Controller
{
    private const USERS_PER_PAGE = 20;

    /**
     * そのユーザーがフォローしている人の一覧。プロフィールと同じく公開情報なのでゲストでも閲覧できる。
     */
    public function following(Request $request, User $user): Response
    {
        return $this->render($request, $user, $user->followings(), 'following');
    }

    /**
     * そのユーザーをフォローしている人の一覧。
     */
    public function followers(Request $request, User $user): Response
    {
        return $this->render($request, $user, $user->followers(), 'followers');
    }

    /**
     * @param  BelongsToMany<User, User>  $relation
     * @param  'following'|'followers'  $type
     */
    private function render(Request $request, User $user, BelongsToMany $relation, string $type): Response
    {
        $user->loadCount(['followers', 'followings']);

        $viewer = $request->user();

        $users = $relation
            // 閲覧者が各行の人をフォローしているかを1本のクエリで取る（N+1 を避ける）
            ->when($viewer, fn ($query) => $query->withExists([
                'followers as is_following' => fn ($followers) => $followers->where('follows.follower_id', $viewer->id),
            ]))
            ->orderByPivot('created_at', 'desc')
            ->orderByPivot('id', 'desc')
            ->paginate(self::USERS_PER_PAGE);

        return Inertia::render('users/Follows', [
            'user' => new UserProfileResource($user),
            'users' => UserSummaryResource::collection($users),
            'type' => $type,
        ]);
    }
}
