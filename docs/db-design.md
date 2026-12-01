# Alacarte DB設計

レシピ共有アプリ Alacarte のデータベース設計。
マイグレーション作成時はこのドキュメントを正とする。

## 設計方針

- 全テーブルのPKは `bigint unsigned` = Laravelの `$table->id()`
- FKは `$table->foreignId()` を使い、PKと型を揃える
- テーブル名は snake_case 複数形に統一
- `created_at` / `updated_at` は `$table->timestamps()` で一括生成
- 論理削除が必要なテーブルのみ `deleted_at`（`$table->softDeletes()`）
- 中間テーブル的な性質を持つテーブル（follows / favorites / recipe_comment_goods）には
  必ず複合ユニーク制約を張り、重複レコードをDBレベルで防ぐ

## ER図

```mermaid
erDiagram
    users ||--o{ recipes : "投稿"
    users ||--o{ follows : "follower_id"
    users ||--o{ follows : "followed_id"
    users ||--o{ favorites : ""
    recipes ||--o{ favorites : ""
    recipes ||--o{ ingredients : ""
    recipes ||--o{ steps : ""
    steps ||--o{ step_images : ""
    recipes ||--o{ recipe_comments : ""
    users ||--o{ recipe_comments : ""
    recipe_comments ||--o{ recipe_comment_goods : ""
    users ||--o{ recipe_comment_goods : ""
    users ||--o{ meal_plans : ""
    recipes ||--o{ meal_plans : ""
    users ||--o{ recipe_views : ""
    recipes ||--o{ recipe_views : ""
    users ||--o{ notifications : "notifiable"
    users ||--o{ cook_reports : ""
    recipes ||--o{ cook_reports : ""

    users {
        bigint id PK
        string name
        string handle UK "ユーザー識別ID"
        string email UK
        string password
        string user_image_path "nullable"
        timestamp deleted_at "nullable"
    }

    follows {
        bigint id PK
        bigint follower_id FK "フォローする側"
        bigint followed_id FK "フォローされる側"
    }

    recipes {
        bigint id PK
        bigint user_id FK
        string title
        text description "nullable"
        string recipe_image_path "nullable"
        int cooking_time "調理時間(分), nullable"
        int servings "何人前, nullable"
        int view_count "default 0"
        timestamp published_at "nullable, null なら下書き"
        timestamp deleted_at "nullable"
    }

    ingredients {
        bigint id PK
        bigint recipe_id FK
        int order_number "並び順"
        string name "材料名"
        string quantity "分量"
    }

    steps {
        bigint id PK
        bigint recipe_id FK
        int order_number "手順番号"
        text description
    }

    step_images {
        bigint id PK
        bigint step_id FK
        string step_image_path
    }

    favorites {
        bigint id PK
        bigint user_id FK
        bigint recipe_id FK
    }

    recipe_comments {
        bigint id PK
        bigint user_id FK
        bigint recipe_id FK
        text description "コメント本文"
    }

    recipe_comment_goods {
        bigint id PK
        bigint user_id FK
        bigint comment_id FK
    }

    meal_plans {
        bigint id PK
        bigint user_id FK
        bigint recipe_id FK
        date date "作る日"
    }

    recipe_views {
        bigint id PK
        bigint user_id FK
        bigint recipe_id FK
        timestamp viewed_at "最後に見た時刻"
    }

    notifications {
        uuid id PK
        string type "follow / comment / favorite / cook_report"
        string notifiable_type
        bigint notifiable_id
        text data "関連する ID の JSON"
        timestamp read_at
    }

    cook_reports {
        bigint id PK
        bigint user_id FK
        bigint recipe_id FK
        string image_path
        string comment "一言(200字まで)"
    }
```

## テーブル一覧

| # | 物理名 | 論理名 | MVP |
|---|---|---|---|
| 1 | users | ユーザー情報 | ○ |
| 2 | follows | ユーザーフォロー情報 | ○ |
| 3 | recipes | レシピ情報 | ○ |
| 4 | ingredients | 材料情報 | ○ |
| 5 | steps | 料理手順情報 | ○ |
| 6 | step_images | 手順画像情報 | ○ |
| 7 | favorites | レシピお気に入り情報 | ○ |
| 8 | recipe_comments | レシピコメント情報 | ○ |
| 9 | recipe_comment_goods | コメントいいね情報 | ○ |
| 10 | recipe_drafts | 下書きレシピ情報 | × 作らない（recipes.published_at で表現。後述） |
| 11 | carts | カート情報（買い物リスト） | ○ |
| 12 | admin_users | 管理者ユーザー情報 | △ 後回し |
| 13 | recipe_categories | カテゴリ | × 除外（後述） |
| 14 | meal_plans | 献立情報 | ○ |
| 15 | recipe_views | レシピ閲覧履歴 | ○ |
| 16 | notifications | 通知 | ○ |
| 17 | cook_reports | 「作った！」報告 | ○ |

## マイグレーション作成順（依存順）

1. users
2. follows
3. recipes
4. ingredients
5. steps
6. step_images
7. favorites
8. recipe_comments
9. recipe_comment_goods
10. carts
11. meal_plans
12. recipe_views
13. notifications
14. cook_reports
15. admin_users（後回し分）

---

## 1. users / ユーザー情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| name | string | | ユーザーネーム |
| handle | string | | ユーザー識別ID, unique |
| email | string | | unique |
| email_verified_at | timestamp | ○ | |
| password | string | | |
| user_image_path | string | ○ | ユーザー画像パス |
| remember_token | string(100) | ○ | |
| deleted_at | timestamp | ○ | SoftDeletes |
| created_at / updated_at | timestamp | ○ | |

## 2. follows / フォロー情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| follower_id | bigint unsigned | | FK → users.id, フォローする側 |
| followed_id | bigint unsigned | | FK → users.id, フォローされる側 |
| created_at / updated_at | timestamp | ○ | |

制約:
- `unique(follower_id, followed_id)` … 二重フォロー防止
- 自己フォロー禁止（`follower_id != followed_id`）はアプリ側バリデーションで担保

## 3. recipes / レシピ情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id |
| title | string | | レシピタイトル |
| description | text | ○ | 料理の説明文 |
| recipe_image_path | string | ○ | 下書きでは未設定の場合がある |
| cooking_time | int | ○ | 調理時間（分）。下書きでは未入力の場合がある |
| servings | int | ○ | 何人前。下書きでは未入力の場合がある |
| view_count | int unsigned | | default 0, 詳細閲覧時にインクリメント（下書きは数えない） |
| published_at | timestamp | ○ | 公開日時。null なら下書き。新着順の一覧はこの降順 |
| deleted_at | timestamp | ○ | SoftDeletes |
| created_at / updated_at | timestamp | ○ | |

## 4. ingredients / 材料情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| recipe_id | bigint unsigned | | FK → recipes.id, onDelete cascade |
| order_number | int | | 材料の並び順 |
| name | string | | 材料名 |
| quantity | string | | 材料の量（「大さじ1」等の自由入力） |

## 5. steps / 料理手順情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| recipe_id | bigint unsigned | | FK → recipes.id, onDelete cascade |
| order_number | int | | 手順番号 |
| description | text | | 説明 |

## 6. step_images / 手順画像情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| step_id | bigint unsigned | | FK → steps.id, onDelete cascade |
| step_image_path | string | | |

## 7. favorites / レシピお気に入り情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id |
| recipe_id | bigint unsigned | | FK → recipes.id |
| created_at / updated_at | timestamp | ○ | |

制約:
- `unique(user_id, recipe_id)` … 二重お気に入り防止

## 8. recipe_comments / レシピコメント情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id |
| recipe_id | bigint unsigned | | FK → recipes.id |
| description | text | | コメント本文 |
| created_at / updated_at | timestamp | ○ | |

## 9. recipe_comment_goods / コメントいいね情報

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id |
| comment_id | bigint unsigned | | FK → recipe_comments.id |
| created_at / updated_at | timestamp | ○ | |

制約:
- `unique(user_id, comment_id)` … 二重いいね防止

## 10. recipe_drafts / 下書きレシピ情報（作らない）

別テーブルは作らず、`recipes.published_at` で表現する（null なら下書き）。
テーブルを分けると材料・手順・手順画像も下書き用のテーブルが必要になり、公開時にコピーが要るため。

- 公開側の一覧・件数（Top の2フィード、プロフィール、お気に入り一覧、レシピ一覧）には `Recipe::published()` スコープを明示的に付ける
- 下書きの詳細は投稿者本人だけが見られる。他人と未ログインには 404（`RecipePolicy::view`）
- 下書きにはお気に入り・買い物リスト追加・コメントができない。本人も 404（`RecipePolicy::interact`）
- 公開済みを下書きに戻す操作は持たない
- 下書きは完成写真・調理時間・人数が未設定の場合があるため、これらの列は nullable

## 11. carts / カート情報（買い物リスト）

レシピの材料を追加時点でコピーして持つ。当初は `ingredient_id`（FK → ingredients.id）で参照する設計だったが、
レシピ更新時に ingredients を全削除→再作成する（`UpdateRecipeAction`）ため、FK だと元レシピの編集で買い物リストが消える。
そのため材料名・分量をコピーし、元レシピへは `recipe_id` で辿る。削除は物理削除（SoftDeletes なし）。

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id, onDelete cascade |
| recipe_id | bigint unsigned | | FK → recipes.id, onDelete cascade（レシピはソフトデリートのため、削除後も行は残る） |
| name | string | | 材料名（追加時点のコピー） |
| quantity | string | | 材料の量（追加時点のコピー） |
| order_number | int | | レシピ内の材料の並び順 |
| is_checked | boolean | | 購入済みチェック。default false |
| created_at / updated_at | timestamp | ○ | |

## 12. admin_users / 管理者ユーザー情報（後回し）

users とほぼ同一構造（handle なし、image_path）。
別guardでの認証を想定。MVPでは実装しない。

## 13. recipe_categories（MVP除外）

**除外理由**: カラム構成がカテゴリを表現しておらず、recipes との関連付けもないため、
現状の設計ではレシピを分類できない。

カテゴリ機能を導入する場合の設計:
- `categories(id, name, slug)`
- `category_recipe(recipe_id, category_id)` … 多対多の中間テーブル

---

## 14. meal_plans / 献立情報

ある日に作るレシピ。1日に複数のレシピを入れられる。朝・昼・夜の枠は持たない。
曜日ではなく実際の日付で持つため、過去の献立はそのまま残り、週の表示は日付の範囲（月曜〜日曜）で取り出す。
「今日」はアプリ全体（UTC）とは別に日本時間で決める（`MealPlan::today()`）。追加できるのは今日〜13日後。

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id, onDelete cascade |
| recipe_id | bigint unsigned | | FK → recipes.id, onDelete cascade（レシピはソフトデリートのため行は残る。表示時に除外する） |
| date | date | | 作る日 |
| created_at / updated_at | timestamp | ○ | |

- `(user_id, date, recipe_id)` 複合ユニーク（同じ日に同じレシピを二重登録させない）

## 15. recipe_views / レシピ閲覧履歴

「最近見たレシピ」（`/history`）のための閲覧履歴。ログインユーザーが公開済みレシピの詳細を開いたときだけ記録する（下書きのプレビュー・未ログインは記録しない）。
同じレシピは1件にまとめ、見るたびに viewed_at を更新する（upsert）。表示は viewed_at の新しい順に直近20件で、古い行は消さずに残す。

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id, onDelete cascade |
| recipe_id | bigint unsigned | | FK → recipes.id, onDelete cascade（レシピはソフトデリートのため行は残る。表示時に除外する） |
| viewed_at | timestamp | | 最後に見た時刻。created_at / updated_at は持たない |

- `(user_id, recipe_id)` 複合ユニーク（同じレシピの履歴を1件にまとめる）

## 16. notifications / 通知

Laravel 標準の database 通知（`php artisan make:notifications-table` で生成）。フォローされた・自分のレシピにコメントが付いた・自分のレシピがお気に入りされた・自分のレシピに「作った！」が付いた、の4種類を記録する。自分自身の操作では作らない。
キューは使わず、操作と同じリクエスト内で書き込む。ヘッダーに未読数を出し、通知一覧（`/notifications`）を開くと未読をすべて既読にする。古い行は消さない。

**設計方針の例外**: Laravel 標準に合わせ、PK は uuid、通知先は polymorphic（`notifiable_type` / `notifiable_id`）で FK 制約を張らない。

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | char(36) | | PK（uuid） |
| type | varchar(255) | | `follow` / `comment` / `favorite` / `cook_report`。クラス名を変えても読めるよう、各 Notification の `databaseType()` で短い名前を保存する |
| notifiable_type / notifiable_id | varchar(255) / bigint unsigned | | 通知を受け取るユーザー（`App\Models\User`）。複合インデックス |
| data | text | | 関連する ID だけの JSON。follow: `actor_id` / comment: `actor_id, recipe_id, comment_id` / favorite: `actor_id, recipe_id` / cook_report: `actor_id, recipe_id, cook_report_id` |
| read_at | timestamp | ○ | 既読にした時刻。null なら未読 |
| created_at / updated_at | timestamp | ○ | |

- 名前やレシピタイトルは保存せず、一覧の表示時に ID から種類ごとにまとめて引く（名前の変更を反映するため）
- フォロー解除・お気に入り解除・コメント削除・「作った！」の削除をしても通知は消さない。退会したユーザーや削除されたレシピ・コメント・「作った！」を指す通知は、一覧の表示時に除く
- 同じ相手が解除→再操作した場合の重複はまとめない（二重操作は firstOrCreate で新しく作られたときだけ通知するので増えない）

## 17. cook_reports / 「作った！」報告

レシピを実際に作ったことを、写真1枚と一言で報告する（クックパッドの「つくれぽ」にあたる）。レシピ詳細に件数と一覧を出し、レシピを選ぶときの安心材料にする。

- 写真と一言はどちらも必須。写真はレシピの画像と同じく JPEG に作り直して storage（`cook_reports/`）に置き、DB にはパスだけを持つ
- 同じユーザーが同じレシピに何度でも報告できる（作るたびに報告する想定。ユニーク制約なし）
- 自分のレシピには報告できない（403、`CookReportPolicy::create`）。下書きには報告できない（404、`RecipePolicy::interact`）
- 編集はできない。削除は本人のみ（`CookReportPolicy::delete`）の物理削除で、写真のファイルも消す
- 報告が付くとレシピの投稿者に `cook_report` 通知を作る
- 詳細では新しい順に12件ずつ出し、続きは「もっと見る」（`cook_reports_page` の partial reload）で後ろに連結する
- 退会したユーザーの報告は、コメントと同じく一覧にも件数にも含めない

| カラム | 型 | Null | 制約・備考 |
|---|---|---|---|
| id | bigint unsigned | | PK, AI |
| user_id | bigint unsigned | | FK → users.id, onDelete cascade |
| recipe_id | bigint unsigned | | FK → recipes.id, onDelete cascade（レシピはソフトデリートのため行は残る。詳細が 404 になるので表示されない） |
| image_path | varchar(255) | | 写真のパス（public ディスク） |
| comment | varchar(200) | | 一言 |
| created_at / updated_at | timestamp | ○ | |

## Topページ2フィードのクエリ方針

- **みんなのレシピ（ランダム）**: recipes をランダム順で取得。
  `inRandomOrder()` は件数が増えると全件スキャンになり重くなるため、
  実装時にパフォーマンスを検証する。件数が増えたらID範囲からランダム抽出する方式に切り替える。
- **フォロー中**: ログインユーザーの follows から followed_id を引き、
  その users が持つ recipes を新着順で取得。

いずれも一覧表示時に投稿者情報とお気に入り数を参照するため、
`with('user')` / `withCount('favorites')` で N+1 を回避すること。