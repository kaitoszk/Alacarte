<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // ルート未一致の 404 にも付けるため web グループではなくグローバルに登録する
        $middleware->append(SecurityHeaders::class);

        // post_max_size 超過をフォームのエラーとして返すには、エラーをセッションに積める必要がある。
        // そのためグローバルから外し、セッション開始後の web グループで検査する
        $middleware->remove(ValidatePostSize::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            ValidatePostSize::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(fn (PostTooLargeException $e) => back()->withErrors([
            'upload' => '送信データが大きすぎます。画像の枚数やサイズを減らしてください。',
        ]));

        // 本番だけアプリのデザインでエラーページを出す。開発中は Laravel のデバッグ画面のまま
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            // CSRF トークン切れは画面を出さず、元の画面に戻して再操作してもらう（開発中も同じ）
            if ($status === 419) {
                return back()->with('error', 'ページの有効期限が切れました。もう一度お試しください');
            }

            if (app()->hasDebugModeEnabled() || ! in_array($status, [403, 404, 500, 503], true)) {
                return $response;
            }

            return Inertia::render('ErrorPage', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
