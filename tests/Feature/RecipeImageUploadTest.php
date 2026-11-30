<?php

use App\Actions\Image\StoreUploadedImageAction;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    app()->setLocale('ja');
    $this->user = User::factory()->create();
});

/** 下書きとして完成写真だけを付けて投稿し、保存されたレシピを返す */
function postRecipeImage(UploadedFile $image): Recipe
{
    test()->actingAs(test()->user)
        ->post(route('recipes.store'), ['title' => '画像のテスト', 'recipe_image' => $image])
        ->assertSessionHasNoErrors();

    return Recipe::sole();
}

/** 保存された画像の [幅, 高さ, MIME] */
function storedImageInfo(string $path): array
{
    $info = getimagesize(Storage::disk('public')->path($path));

    return [$info[0], $info[1], $info['mime']];
}

/** tests/fixtures/images のファイルを、アップロードされたファイルとして扱う */
function fixtureImage(string $name): UploadedFile
{
    return new UploadedFile(base_path("tests/fixtures/images/{$name}"), $name, 'image/jpeg', null, true);
}

test('GPS 付きの JPEG を上げても、保存された画像に EXIF が残らない', function () {
    // 前提: フィクスチャには GPS が入っている
    expect(exif_read_data(base_path('tests/fixtures/images/with-gps.jpg')))->toHaveKey('GPSLatitude');

    $recipe = postRecipeImage(fixtureImage('with-gps.jpg'));

    $stored = Storage::disk('public')->get($recipe->recipe_image_path);
    expect(str_contains($stored, "Exif\0\0"))->toBeFalse()
        ->and(exif_read_data(Storage::disk('public')->path($recipe->recipe_image_path)))->not->toHaveKey('GPSLatitude');
});

test('手順の画像も EXIF を除いて JPEG で保存される', function () {
    $this->actingAs($this->user)->post(route('recipes.store'), [
        'title' => '画像のテスト',
        'steps' => [['description' => '切る', 'images' => [fixtureImage('with-gps.jpg')]]],
    ])->assertSessionHasNoErrors();

    $path = Recipe::sole()->steps->first()->stepImages->first()->step_image_path;
    expect($path)->toStartWith('steps/')->toEndWith('.jpg')
        ->and(str_contains(Storage::disk('public')->get($path), "Exif\0\0"))->toBeFalse();
});

test('長辺が 1600px を超える画像は長辺 1600px に縮む', function () {
    $recipe = postRecipeImage(UploadedFile::fake()->image('big.jpg', 3200, 1000));

    expect(storedImageInfo($recipe->recipe_image_path))->toBe([1600, 500, 'image/jpeg']);
});

test('長辺が 1600px 以下の画像は拡大しない', function () {
    $recipe = postRecipeImage(UploadedFile::fake()->image('small.jpg', 800, 600));

    expect(storedImageInfo($recipe->recipe_image_path))->toBe([800, 600, 'image/jpeg']);
});

test('PNG / WebP は JPEG で保存される', function (string $name) {
    $recipe = postRecipeImage(UploadedFile::fake()->image($name, 40, 30));

    expect($recipe->recipe_image_path)->toStartWith('recipes/')->toEndWith('.jpg')
        ->and(storedImageInfo($recipe->recipe_image_path))->toBe([40, 30, 'image/jpeg']);
})->with(['photo.png', 'photo.webp']);

test('透明な部分は白で塗って保存される', function () {
    $image = imagecreatetruecolor(10, 10);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    $file = tempnam(sys_get_temp_dir(), 'png');
    imagepng($image, $file);

    $recipe = postRecipeImage(new UploadedFile($file, 'clear.png', 'image/png', null, true));

    $stored = imagecreatefromjpeg(Storage::disk('public')->path($recipe->recipe_image_path));
    $color = imagecolorsforindex($stored, imagecolorat($stored, 5, 5));
    expect($color['red'])->toBeGreaterThan(245)
        ->and($color['green'])->toBeGreaterThan(245)
        ->and($color['blue'])->toBeGreaterThan(245);
});

test('写真の向き（EXIF Orientation）に合わせて回転して保存される', function () {
    // フィクスチャは 40×20（左半分が赤・右半分が青）で、Orientation=6（時計回りに90°回して表示する）
    $recipe = postRecipeImage(fixtureImage('orientation-6.jpg'));

    [$width, $height] = storedImageInfo($recipe->recipe_image_path);
    $stored = imagecreatefromjpeg(Storage::disk('public')->path($recipe->recipe_image_path));
    $top = imagecolorsforindex($stored, imagecolorat($stored, 10, 5));
    $bottom = imagecolorsforindex($stored, imagecolorat($stored, 10, 34));

    expect([$width, $height])->toBe([20, 40])
        ->and($top['red'])->toBeGreaterThan($top['blue'])
        ->and($bottom['blue'])->toBeGreaterThan($bottom['red']);
});

test('HEIC や GIF を送ると、JPEG に変換するよう案内される', function (string $field, UploadedFile $file) {
    $payload = $field === 'recipe_image'
        ? ['recipe_image' => $file]
        : ['steps' => [['description' => '切る', 'images' => [$file]]]];

    $this->actingAs($this->user)
        ->post(route('recipes.store'), ['title' => '画像のテスト', ...$payload])
        ->assertSessionHasErrors([$field => 'JPEG・PNG・WebP の画像を選んでください（HEIC は JPEG に変換してから選んでください）。']);

    expect(Recipe::count())->toBe(0);
})->with([
    '完成写真に HEIC' => fn () => ['recipe_image', UploadedFile::fake()->create('photo.heic', 100, 'image/heic')],
    '手順の画像に HEIC' => fn () => ['steps.0.images.0', UploadedFile::fake()->create('photo.heic', 100, 'image/heic')],
    '完成写真に GIF' => fn () => ['recipe_image', UploadedFile::fake()->image('anim.gif')],
]);

test('縦横が 6000px を超える画像はエラーになる', function () {
    $this->actingAs($this->user)
        ->post(route('recipes.store'), ['title' => '画像のテスト', 'recipe_image' => UploadedFile::fake()->image('huge.png', 6001, 10)])
        ->assertSessionHasErrors(['recipe_image' => 'レシピ画像は縦横6000px以下の画像にしてください。']);
});

test('GD で読み込めない画像は、その入力項目のエラーになる', function () {
    $broken = UploadedFile::fake()->create('broken.jpg', 1, 'image/jpeg');

    try {
        app(StoreUploadedImageAction::class)->convert($broken, 'steps.0.images.1');
        $this->fail('ValidationException が投げられていない');
    } catch (ValidationException $e) {
        expect($e->errors())->toBe(['steps.0.images.1' => ['画像を読み込めませんでした。別の画像を選んでください。']]);
    }
});
