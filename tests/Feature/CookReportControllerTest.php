<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    app()->setLocale('ja');
    $this->user = User::factory()->create();
    $this->recipe = Recipe::factory()->create();
});

/** @return array{image: UploadedFile, comment: string} */
function cookReportInput(array $overrides = []): array
{
    return [
        'image' => UploadedFile::fake()->image('cooked.png', 800, 600),
        'comment' => '作りました！',
        ...$overrides,
    ];
}

test('写真と一言で「作った！」を報告できる', function () {
    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $this->recipe), cookReportInput())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $report = CookReport::sole();
    expect($report)
        ->user_id->toBe($this->user->id)
        ->recipe_id->toBe($this->recipe->id)
        ->comment->toBe('作りました！')
        ->image_path->toStartWith('cook_reports/')->toEndWith('.jpg');
    Storage::disk('public')->assertExists($report->image_path);
});

test('同じレシピに何度でも報告できる', function () {
    $this->actingAs($this->user)->post(route('cook-reports.store', $this->recipe), cookReportInput());
    $this->actingAs($this->user)->post(route('cook-reports.store', $this->recipe), cookReportInput());

    expect(CookReport::count())->toBe(2);
});

test('写真がないとバリデーションエラーになる', function () {
    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $this->recipe), cookReportInput(['image' => null]))
        ->assertSessionHasErrors('image');

    expect(CookReport::count())->toBe(0);
});

test('画像以外のファイルはバリデーションエラーになる', function () {
    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $this->recipe), cookReportInput(['image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))
        ->assertSessionHasErrors('image');

    expect(CookReport::count())->toBe(0);
});

test('一言がないとバリデーションエラーになる', function () {
    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $this->recipe), cookReportInput(['comment' => '']))
        ->assertSessionHasErrors('comment');

    expect(CookReport::count())->toBe(0);
    expect(Storage::disk('public')->allFiles('cook_reports'))->toBeEmpty();
});

test('一言は200文字まで', function () {
    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $this->recipe), cookReportInput(['comment' => str_repeat('あ', 200)]))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $this->recipe), cookReportInput(['comment' => str_repeat('あ', 201)]))
        ->assertSessionHasErrors('comment');

    expect(CookReport::count())->toBe(1);
});

test('自分のレシピには報告できない', function () {
    $ownRecipe = Recipe::factory()->for($this->user)->create();

    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $ownRecipe), cookReportInput())
        ->assertForbidden();

    expect(CookReport::count())->toBe(0);
});

test('下書きのレシピには報告できない', function () {
    $draft = Recipe::factory()->draft()->create();

    $this->actingAs($this->user)
        ->post(route('cook-reports.store', $draft), cookReportInput())
        ->assertNotFound();

    expect(CookReport::count())->toBe(0);
});

test('未ログインでは報告できない', function () {
    $this->post(route('cook-reports.store', $this->recipe), cookReportInput())
        ->assertRedirect(route('login'));

    expect(CookReport::count())->toBe(0);
});

test('レシピ詳細に「作った！」の件数と新しい順の一覧が渡される', function () {
    $old = CookReport::factory()->for($this->recipe)->create(['created_at' => now()->subDay()]);
    $new = CookReport::factory()->for($this->recipe)->create(['created_at' => now()]);
    CookReport::factory()->create(); // 別のレシピの報告は含まれない

    $this->get(route('recipes.show', $this->recipe))
        ->assertInertia(fn ($page) => $page
            ->component('recipes/Show')
            ->where('recipe.data.cook_reports_count', 2)
            ->has('cookReports', 2)
            ->where('cookReports.0.id', $new->id)
            ->where('cookReports.0.comment', $new->comment)
            ->where('cookReports.0.image_url', Storage::url($new->image_path))
            ->where('cookReports.0.user.id', $new->user_id)
            ->missing('cookReports.0.user.email')
            ->where('cookReports.1.id', $old->id)
            ->where('cookReportsNextPage', null)
        );
});

test('「作った！」は12件ずつ渡され、cook_reports_page で続きを取れる', function () {
    $reports = CookReport::factory()->count(13)->for($this->recipe)
        ->sequence(fn ($sequence) => ['created_at' => now()->subMinutes($sequence->index)])
        ->create();

    $this->get(route('recipes.show', $this->recipe))
        ->assertInertia(fn ($page) => $page
            ->where('recipe.data.cook_reports_count', 13)
            ->has('cookReports', 12)
            ->where('cookReports.0.id', $reports[0]->id)
            ->where('cookReportsNextPage', 2)
        );

    $this->get(route('recipes.show', [$this->recipe, 'cook_reports_page' => 2]))
        ->assertInertia(fn ($page) => $page
            ->has('cookReports', 1)
            ->where('cookReports.0.id', $reports[12]->id)
            ->where('cookReportsNextPage', null)
        );
});

test('「もっと見る」の partial reload では「作った！」だけが返り、画面側で連結される', function () {
    CookReport::factory()->count(13)->for($this->recipe)->create();
    $version = app(HandleInertiaRequests::class)->version(request());

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'recipes/Show',
        'X-Inertia-Partial-Data' => 'cookReports,cookReportsNextPage',
    ])->get(route('recipes.show', [$this->recipe, 'cook_reports_page' => 2]))
        ->assertOk()
        ->assertJsonCount(1, 'props.cookReports')
        ->assertJsonPath('props.cookReportsNextPage', null)
        ->assertJsonMissingPath('props.comments')
        ->assertJsonPath('mergeProps', ['cookReports']);
});

test('退会したユーザーの「作った！」は一覧にも件数にも含めない', function () {
    CookReport::factory()->for($this->recipe)->create();
    $withdrawn = CookReport::factory()->for($this->recipe)->create();
    $withdrawn->user->delete();

    $this->get(route('recipes.show', $this->recipe))
        ->assertInertia(fn ($page) => $page
            ->where('recipe.data.cook_reports_count', 1)
            ->has('cookReports', 1)
        );
});

test('「作った！」の一覧は件数が増えてもクエリ数が変わらない', function () {
    $queryCount = function (Recipe $recipe): int {
        DB::flushQueryLog();
        $this->get(route('recipes.show', $recipe))->assertOk();

        return count(DB::getQueryLog());
    };
    $few = Recipe::factory()->has(CookReport::factory()->count(2))->create();
    $many = Recipe::factory()->has(CookReport::factory()->count(10))->create();

    DB::enableQueryLog();

    expect($queryCount($many))->toBe($queryCount($few));
});

test('本人は「作った！」を削除でき、写真のファイルも消える', function () {
    $report = CookReport::factory()->for($this->user)->for($this->recipe)->create();
    Storage::disk('public')->assertExists($report->image_path);

    $this->actingAs($this->user)
        ->delete(route('cook-reports.destroy', $report))
        ->assertRedirect();

    $this->assertDatabaseMissing('cook_reports', ['id' => $report->id]);
    Storage::disk('public')->assertMissing($report->image_path);
});

test('本人以外は「作った！」を削除できない', function () {
    $report = CookReport::factory()->for($this->recipe)->create();

    $this->actingAs($this->user)
        ->delete(route('cook-reports.destroy', $report))
        ->assertForbidden();

    $this->assertDatabaseHas('cook_reports', ['id' => $report->id]);
    Storage::disk('public')->assertExists($report->image_path);
});

test('レシピの投稿者でも他人の「作った！」は削除できない', function () {
    $ownRecipe = Recipe::factory()->for($this->user)->create();
    $report = CookReport::factory()->for($ownRecipe)->create();

    $this->actingAs($this->user)
        ->delete(route('cook-reports.destroy', $report))
        ->assertForbidden();

    $this->assertDatabaseHas('cook_reports', ['id' => $report->id]);
});

test('未ログインでは「作った！」を削除できない', function () {
    $report = CookReport::factory()->for($this->recipe)->create();

    $this->delete(route('cook-reports.destroy', $report))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('cook_reports', ['id' => $report->id]);
});
