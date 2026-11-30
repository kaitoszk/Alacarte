<?php

use App\Models\Recipe;
use App\Models\StepImage;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Storage;

test('RecipeSeeder はすべてのレシピと手順画像に storage 上の画像を設定する', function () {
    Storage::fake('public');
    // RecipeSeeder はテストユーザーとそのフォロー関係を前提にしているので、本番のシードと同じ順で流す
    $this->seed([UserSeeder::class, RecipeSeeder::class]);

    expect(Recipe::count())->toBeGreaterThan(0);

    Recipe::all()->each(fn (Recipe $recipe) => Storage::disk('public')->assertExists($recipe->recipe_image_path));
    StepImage::all()->each(fn (StepImage $image) => Storage::disk('public')->assertExists($image->step_image_path));
});
