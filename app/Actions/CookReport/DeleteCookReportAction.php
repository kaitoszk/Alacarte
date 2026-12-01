<?php

namespace App\Actions\CookReport;

use App\Models\CookReport;
use Illuminate\Support\Facades\Storage;

class DeleteCookReportAction
{
    /**
     * 「作った！」報告を削除し、写真のファイルも消す。
     * 行を先に消すので、ファイルの削除に失敗しても画面には残らない（ファイルだけが残る）。
     */
    public function handle(CookReport $cookReport): void
    {
        $cookReport->delete();

        Storage::disk('public')->delete($cookReport->image_path);
    }
}
