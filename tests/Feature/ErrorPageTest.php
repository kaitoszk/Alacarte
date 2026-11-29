<?php

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // 500 / 503 / 403 を起こすための、テストの中だけのルート
    Route::get('/_test/403', fn () => abort(403));
    Route::get('/_test/500', fn () => throw new RuntimeException('boom'));
    Route::get('/_test/503', fn () => abort(503));
});

test('本番では存在しないレシピを開くと ErrorPage が 404 で描画される', function () {
    config(['app.debug' => false]);

    $this->get('/recipes/999999')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 404)
        );
});

test('本番ではルートに一致しない URL も ErrorPage が 404 で描画される', function () {
    config(['app.debug' => false]);

    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 404)
        );
});

test('本番では 403 / 500 / 503 も ErrorPage で描画される', function (int $status) {
    config(['app.debug' => false]);

    $this->get("/_test/{$status}")
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', $status)
        );
})->with([403, 500, 503]);

test('開発中（APP_DEBUG=true）は ErrorPage を使わない', function () {
    config(['app.debug' => true]);

    $response = $this->get('/recipes/999999')->assertNotFound();

    expect($response->headers->get('X-Inertia'))->toBeNull();
    expect($response->getContent())->not->toContain('ErrorPage');
});

test('419（CSRF 切れ）はフラッシュ付きで前の画面に戻る', function (bool $debug) {
    config(['app.debug' => $debug]);
    Route::middleware('web')->post('/_test/419', fn () => throw new TokenMismatchException);

    $this->from(route('recipes.index'))
        ->post('/_test/419')
        ->assertRedirect(route('recipes.index'))
        ->assertSessionHas('error', 'ページの有効期限が切れました。もう一度お試しください');
})->with(['本番' => false, '開発中' => true]);
