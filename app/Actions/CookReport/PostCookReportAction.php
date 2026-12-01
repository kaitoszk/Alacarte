<?php

namespace App\Actions\CookReport;

use App\Actions\Image\StoreUploadedImageAction;
use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class PostCookReportAction
{
    public function __construct(private StoreUploadedImageAction $images) {}

    /**
     * 写真を JPEG に作り直して保存し、「作った！」報告を作る。
     */
    public function handle(User $user, Recipe $recipe, UploadedFile $image, string $comment): CookReport
    {
        // 読み込めない画像なら、ここで入力エラーになり何も保存されない
        $jpeg = $this->images->convert($image, 'image');

        return $recipe->cookReports()->create([
            'user_id' => $user->id,
            'image_path' => $this->images->store($jpeg, 'cook_reports'),
            'comment' => $comment,
        ]);
    }
}
