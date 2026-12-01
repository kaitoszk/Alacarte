<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class RecipeResource extends JsonResource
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
            'title' => $this->title,
            'description' => $this->description,
            // 下書きは完成写真が未設定の場合がある
            'recipe_image_url' => $this->recipe_image_path !== null ? Storage::url($this->recipe_image_path) : null,
            'cooking_time' => $this->cooking_time,
            'servings' => $this->servings,
            'view_count' => $this->view_count,
            'user' => new UserSummaryResource($this->whenLoaded('user')),
            'ingredients' => IngredientResource::collection($this->whenLoaded('ingredients')),
            'steps' => StepResource::collection($this->whenLoaded('steps')),
            'favorites_count' => $this->whenCounted('favorites'),
            'comments_count' => $this->whenCounted('comments'),
            'cook_reports_count' => $this->whenCounted('cookReports'),
            // withFavoritedBy スコープを通したときだけ含まれる
            'is_favorited' => $this->whenHas('is_favorited', fn ($value) => (bool) $value),
            // matchingIngredients スコープを通したときだけ含まれる
            'matched_ingredients_count' => $this->whenHas('matched_ingredients_count', fn ($value) => (int) $value),
            'is_published' => $this->isPublished(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
