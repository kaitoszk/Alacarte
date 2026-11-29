<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * レシピの閲覧履歴。ユーザーとレシピの組ごとに1件で、最後に見た時刻だけを持つ。
 */
class RecipeView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'recipe_id',
        'viewed_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}
