<?php

namespace App\Http\Controllers;

use App\Actions\CookReport\DeleteCookReportAction;
use App\Actions\CookReport\PostCookReportAction;
use App\Http\Requests\StoreCookReportRequest;
use App\Models\CookReport;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;

class CookReportController extends Controller
{
    /**
     * レシピに「作った！」を報告する。
     */
    public function store(StoreCookReportRequest $request, Recipe $recipe, PostCookReportAction $action): RedirectResponse
    {
        $this->authorize('interact', $recipe);
        $this->authorize('create', [CookReport::class, $recipe]);

        $action->handle($request->user(), $recipe, $request->file('image'), $request->validated('comment'));

        return back();
    }

    /**
     * 自分の「作った！」を削除する。
     */
    public function destroy(CookReport $cookReport, DeleteCookReportAction $action): RedirectResponse
    {
        $this->authorize('delete', $cookReport);

        $action->handle($cookReport);

        return back();
    }
}
