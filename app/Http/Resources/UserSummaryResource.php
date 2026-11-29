<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'handle' => $this->handle,
            'user_image_url' => $this->user_image_path ? Storage::url($this->user_image_path) : null,
            // フォロー一覧で withExists を通したときだけ含まれる
            'is_following' => $this->whenHas('is_following', fn ($value) => (bool) $value),
        ];
    }
}
