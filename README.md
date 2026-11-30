# Alacarte

「今日何を作るか」を決める手間をなくすレシピ共有アプリです。

他の人のレシピをフィードで眺めたり、冷蔵庫にある材料から逆引きしたり、「今日のおまかせ」に1品選んでもらったりできます。決めたレシピは献立に入れ、買い物リストまでまとめて作れます。もちろん自分のレシピも投稿できます。

> **本リポジトリは転職活動用のポートフォリオとして開発しています。**

## スクリーンショット

| Top（みんなのレシピ） | レシピ詳細 |
|---|---|
| ![Top](docs/images/top.png) | ![レシピ詳細](docs/images/recipe-show.png) |
| 調理時間で絞り込み、「今日のおまかせ」で1品に決められる | 人数を変えると分量が変わる。材料をそのまま買い物リストへ |
| **冷蔵庫の材料から探す** | **レシピ投稿** |
| ![冷蔵庫の材料から探す](docs/images/by-ingredients.png) | ![レシピ投稿](docs/images/recipe-form.png) |
| 手元の材料を入れると、一致した数の多い順に並ぶ | 材料・手順を並べ替えでき、手順ごとに写真を付けられる |
| **ユーザーページ** | **スマホ表示** |
| ![ユーザーページ](docs/images/user-page.png) | <img src="docs/images/recipe-show-mobile.png" alt="スマホ表示のレシピ詳細" width="240"> |
| 投稿したレシピとフォロー数。フォローするとTopの「フォロー中」に並ぶ | iPhone（Safari / WebKit）幅でも崩れないことを E2E で確認している |

スクショは `npm run screenshots` で撮り直せます（[撮影スクリプト](e2e/screenshots/)）。

## 機能一覧

### レシピを見つける
- Top の2フィード切替: みんなのレシピ（ランダム）/ フォロー中ユーザーのレシピ
- 今日のおまかせ: 調理時間（15 / 30 / 60分以内）やお気に入りの中から、の条件で1品をランダムに選ぶ
- レシピ一覧: キーワード検索、調理時間での絞り込み、新着順 / 人気順
- 冷蔵庫の材料から探す: 材料を5つまで入れると、一致した数の多い順に並ぶ
- レシピ詳細: 人数に合わせて分量を換算、調理モード（手順を1つずつ大きく表示）、閲覧数

### レシピを投稿する
- 材料・手順の追加 / 並べ替え / 削除、完成写真と手順ごとの写真
- 下書き保存と下書き一覧、投稿後の編集・削除

### 献立と買い物
- 献立: レシピを日付ごとに登録し、1週間分の材料をまとめて買い物リストへ
- 買い物リスト: 材料ごと / レシピごとの表示、チェック、まとめて削除

### つながる
- お気に入りとお気に入り一覧
- コメントとコメントへのいいね
- フォロー / フォロー解除、フォロー中・フォロワー一覧
- 通知（コメント・お気に入り・フォローされたとき）
- 閲覧履歴

### アカウント
- 会員登録・ログイン・パスワード再設定
- プロフィール編集、パスワード変更、退会、ライト / ダーク表示の切替

レシピのカテゴリ分類は、今の DB 設計ではカテゴリを表現できないため扱っていません。

## 技術スタックと選定理由

| 分類 | 技術 |
|---|---|
| バックエンド | PHP 8.2 / Laravel 12 |
| フロントエンド | Inertia.js 2 / Vue 3 / TypeScript / Tailwind CSS / Vite |
| DB | MySQL 8.0（CI の E2E は SQLite） |
| テスト | Pest（Feature テスト中心）/ Playwright（E2E） |
| 品質 | Laravel Pint / Prettier / ESLint / vue-tsc |
| 開発環境 | Docker Compose（app: PHP 8.2 + Apache / db: MySQL 8.0 / phpMyAdmin） |
| CI | GitHub Actions |

<!-- 要確認: 以下の選定理由は Claude が書いたたたき台です。自分の言葉に直してから、このコメントを消してください -->

- **Laravel**: 認証・バリデーション・認可・ストレージなど、Web アプリに必要な機能が揃っており、少人数でも作り込みに時間を使えるため
- **Inertia.js（独立した REST API を作らない）**: SPA のような画面遷移を実現しつつ、ルーティング・認可・バリデーションをサーバー側（Laravel）に一本化できるため。API の設計やトークン認証を別に持たずに済む
- **Vue 3 + TypeScript**: Composition API で画面ごとのロジックを小さく保ち、Inertia から受け取る props に型を付けて、サーバーとフロントの受け渡しのずれをコンパイル時に見つけるため
- **Pest + Playwright**: 振る舞いの大半は HTTP レベルの Feature テストで速く確かめ、画面が実際に描画されるか（Vue のマウント失敗、スマホ幅の崩れ）だけをブラウザで確かめるため
- **Docker Compose**: PHP / MySQL のバージョンを手元と CI で揃え、clone してすぐ動く状態を保つため

## 設計判断

### Controller を薄く保つ（FormRequest / Action / Policy / API Resource）
- バリデーションは [FormRequest](app/Http/Requests/)、更新系のドメインロジックは [Action クラス](app/Actions/)（例: [CreateRecipeAction](app/Actions/Recipe/CreateRecipeAction.php)）、認可は [Policy](app/Policies/) に置きます。Controller は「受け取る → Action を呼ぶ → 返す」だけにしています。
- 「自分のレシピしか編集できない」「自分はフォローできない」のようなルールは Policy に集めました。画面ごとに条件分岐が散らばらないようにするためです。
- Vue に渡すデータは必ず [API Resource](app/Http/Resources/) を通します。モデルをそのまま渡すと email などのカラムが props に出てしまうので、公開するフィールドを Resource で明示しています。

### 一覧の再取得は partial reload にする
- Top のタブ切替や、一覧の検索・絞り込み・並べ替えは、Inertia の partial reload（`only: ['recipes', ...]`）で一覧のデータだけを取り直します（例: [Home.vue](resources/js/pages/Home.vue)、[recipes/Index.vue](resources/js/pages/recipes/Index.vue)）。
- ログインユーザーや通知件数などの共有 props を毎回取り直さないので、通信量とクエリ数を抑えられます。

### N+1 を防ぐ
- 一覧では、投稿者を `with()`、お気に入り数とコメント数を `withCount()` でまとめて読み込みます（例: [HomeController](app/Http/Controllers/HomeController.php)）。
- 「自分がお気に入り済みか」も、レシピごとにクエリを投げずに、一覧のクエリの中で判定しています。

### セキュリティ対策
- **レート制限**: 投稿・コメントは1分10回、その他の書き込み（お気に入り・フォローなど）は1分60回、パスワード確認を伴う操作は1分6回に制限しています（[AppServiceProvider](app/Providers/AppServiceProvider.php)）。
- **セキュリティヘッダー**: `X-Frame-Options` / `X-Content-Type-Options` / `Referrer-Policy` / `Permissions-Policy` を付け、本番では nonce 付きの CSP を有効にしています（[SecurityHeaders](app/Http/Middleware/SecurityHeaders.php)）。
- **意図しないカラムの露出を防ぐ**: Vue に渡すデータは API Resource を通します（上記）。
- **認可**: 他人のレシピの編集・削除や、自己フォローなどを Policy で拒否し、Feature テストで確かめています。
- **画像アップロード**: 画像形式とサイズ（5MB まで）、手順画像の合計枚数を FormRequest で検証しています。ファイルは storage に置き、DB にはパスだけを保存します。
- **依存パッケージの脆弱性**: CI で `composer audit` と `npm audit` を実行しています（下記）。

## DB 設計

テーブル定義と ER 図は [docs/db-design.md](docs/db-design.md) にまとめています。

## CI の構成

GitHub Actions（[.github/workflows/ci.yml](.github/workflows/ci.yml)）で、main への push と PR のたびに3つのジョブを並列に走らせます。

| ジョブ | 内容 |
|---|---|
| `ci`（品質ゲート） | Pint / Prettier / ESLint / 型チェック / ビルド / Pest |
| `audit` | `composer audit`（1件でもあれば失敗）/ `npm audit --audit-level=high` |
| `e2e` | シード済みの SQLite と `php artisan serve` に対して、Playwright を Chromium（PC 幅）と WebKit（iPhone 幅）で実行 |

## ローカル環境構築

### 前提
- Docker / Docker Compose
- Node.js 22 以上（フロントエンドのビルドと E2E はホスト側で実行します）
- ポート 8080（アプリ）/ 8081（phpMyAdmin）/ 3306（MySQL）が空いていること

### 手順

```bash
# リポジトリを取得
git clone https://github.com/kaitoszk/Alacarte.git
cd Alacarte

# .env を用意
cp .env.example .env

# コンテナを起動（app / db / phpmyadmin）
docker compose up -d

# PHP の依存パッケージをインストールし、アプリケーションキーを生成
docker compose exec app composer install
docker compose exec app php artisan key:generate

# テーブルを作り、サンプルデータを入れる
docker compose exec app php artisan migrate --seed

# アップロード画像を公開ディレクトリから見えるようにする
docker compose exec app php artisan storage:link

# フロントエンドの依存パッケージをインストールしてビルド（ホスト側）
npm install
npm run build
```

http://localhost:8080 を開くと、サンプルのレシピが並んだ Top が表示されます。

ログインして試すときは、次のテストユーザーを使えます。

| メールアドレス | パスワード |
|---|---|
| `test@example.com` | `password` |

フロントエンドを編集しながら確認するときは、`npm run build` の代わりに `npm run dev` を起動したままにします。

### アクセス先
- アプリ: http://localhost:8080
- phpMyAdmin: http://localhost:8081

### テスト

```bash
# Feature テスト（Pest）
docker compose exec app php artisan test

# E2E（Playwright）。初回だけブラウザをインストールする
npx playwright install chromium webkit
npm run test:e2e
```

E2E は http://localhost:8080 の開発 DB に対して実行します。テストユーザーでお気に入り・フォロー・買い物リストなどを操作するので、手で触っているデータが変わることがあります。

### よく使うコマンド

PHP 側は必ずコンテナ経由で、Node / Vite はホスト側で実行します。

| 用途 | コマンド |
|---|---|
| コンテナ起動 / 停止 | `docker compose up -d` / `docker compose down` |
| コンテナに入る | `docker compose exec app bash` |
| artisan | `docker compose exec app php artisan <command>` |
| composer | `docker compose exec app composer <command>` |
| Feature テスト | `docker compose exec app php artisan test` |
| E2E | `npm run test:e2e` |
| PHP の整形 | `docker compose exec app ./vendor/bin/pint` |
| フロントの整形 / lint | `npm run format` / `npm run lint` |
| 型チェック | `npm run type-check` |
| フロント開発サーバー / ビルド | `npm run dev` / `npm run build` |
| README のスクショ撮り直し | `npm run screenshots` |

## シード画像

シードデータのレシピ写真は Pexels のフリー素材です。出典とライセンスは [docs/image-credits.md](docs/image-credits.md) にまとめています。
