<?php

namespace App\Http\Controllers;

use App\Actions\Follow\FollowUserAction;
use App\Models\Follow;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    /**
     * ユーザーをフォローする。
     */
    public function store(Request $request, User $user, FollowUserAction $action): RedirectResponse
    {
        $this->authorize('create', [Follow::class, $user]);

        $action->handle($request->user(), $user);

        return back();
    }

    /**
     * フォローを解除する。
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $follow = Follow::where('follower_id', $request->user()->id)
            ->where('followed_id', $user->id)
            ->first();

        if ($follow === null) {
            return back();
        }

        $this->authorize('delete', $follow);

        $follow->delete();

        return back();
    }
}
