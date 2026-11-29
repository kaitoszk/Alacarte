<?php

namespace Database\Seeders;

use App\Models\Follow;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * E2E の iPhone プロジェクト用のテストユーザー。
 * chromium と同じユーザーだと、2周目でレート制限（ユーザーごとに数える）に当たり、1周目の状態も引き継いでしまうため分ける。
 * 既存の開発DBにも `db:seed --class=MobileTestUserSeeder` で足せるよう、何度流しても重複しないようにする。
 */
class MobileTestUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'test-mobile@example.com')->first()
            ?? User::factory()->create([
                'name' => 'Mobile Test User',
                'handle' => 'mobiletestuser',
                'email' => 'test-mobile@example.com',
            ]);

        // フォロー中タブにレシピが並ぶよう、Test User と同じ人たちをフォローする（シードで1人はレシピを持つ）
        $followeeIds = User::where('handle', 'testuser')->firstOrFail()->followings()->pluck('users.id');

        foreach ($followeeIds as $followeeId) {
            Follow::firstOrCreate([
                'follower_id' => $user->id,
                'followed_id' => $followeeId,
            ]);
        }
    }
}
