<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * 通知一覧の1行。NotificationController で actor / recipe / comment / cookReport を載せてから渡す。
 */
class NotificationResource extends JsonResource
{
    private const COMMENT_EXCERPT_LENGTH = 40;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'is_unread' => $this->read_at === null,
            'actor' => new UserSummaryResource($this->actor),
            'recipe' => $this->when($this->type !== 'follow', fn () => [
                'id' => $this->recipe->id,
                'title' => $this->recipe->title,
            ]),
            'comment' => $this->when($this->type === 'comment', fn () => [
                // Str::limit は表示幅で数えて全角だと半分で切れるので、文字数で切る
                'excerpt' => mb_strlen($this->comment->description) > self::COMMENT_EXCERPT_LENGTH
                    ? Str::substr($this->comment->description, 0, self::COMMENT_EXCERPT_LENGTH).'…'
                    : $this->comment->description,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
