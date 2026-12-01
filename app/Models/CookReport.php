<?php

namespace App\Models;

use Database\Factories\CookReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 「作った！」報告（写真と一言）。
 */
class CookReport extends Model
{
    /** @use HasFactory<CookReportFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'recipe_id',
        'image_path',
        'comment',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}
