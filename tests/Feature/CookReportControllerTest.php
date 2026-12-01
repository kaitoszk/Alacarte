<?php

use App\Models\CookReport;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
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
