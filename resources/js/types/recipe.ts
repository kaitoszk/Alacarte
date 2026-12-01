import type { FormDataConvertible } from '@inertiajs/core';

export interface UserSummary {
    id: number;
    name: string;
    handle: string;
    user_image_url: string | null;
    /** フォロー一覧でログイン中のときだけ含まれる。閲覧者がこの人をフォローしているか */
    is_following?: boolean;
}

/** プロフィール画面で使う、件数付きのユーザー情報 */
export interface UserProfile extends UserSummary {
    recipes_count: number;
    followers_count: number;
    followings_count: number;
}

export interface Ingredient {
    id: number;
    order_number: number;
    name: string;
    quantity: string;
}

export interface StepImage {
    id: number;
    step_image_url: string;
}

export interface Step {
    id: number;
    order_number: number;
    description: string;
    images?: StepImage[];
}

export interface Recipe {
    id: number;
    title: string;
    description: string | null;
    /** 下書きは完成写真が未設定の場合がある */
    recipe_image_url: string | null;
    /** 下書きは未入力の場合がある */
    cooking_time: number | null;
    servings: number | null;
    view_count: number;
    user?: UserSummary;
    ingredients?: Ingredient[];
    steps?: Step[];
    favorites_count?: number;
    comments_count?: number;
    /** 詳細ページで数えたときだけ含まれる。「作った！」の件数 */
    cook_reports_count?: number;
    /** withFavoritedBy スコープを通したときだけ含まれる */
    is_favorited?: boolean;
    /** 冷蔵庫の材料から探したときだけ含まれる。一致した材料の行数 */
    matched_ingredients_count?: number;
    /** false なら下書き */
    is_published: boolean;
    created_at: string;
    updated_at: string;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    page: number | null;
    active: boolean;
}

/**
 * API Resource のコレクションを Inertia に渡したときの形。
 * ページ番号リンクの配列は links ではなく meta.links にある
 * （トップレベルの links は first / last / prev / next のオブジェクト）
 */
export interface Paginated<T> {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        path: string;
        per_page: number;
        to: number | null;
        total: number;
    };
}

export interface RecipeComment {
    id: number;
    description: string;
    user?: UserSummary;
    goods_count?: number;
    /** withGoodedBy スコープを通したときだけ含まれる */
    is_gooded?: boolean;
    created_at: string;
}

/** 「作った！」報告（写真と一言） */
export interface CookReport {
    id: number;
    image_url: string;
    comment: string;
    user?: UserSummary;
    created_at: string;
}

/**
 * Topフィードのプロップ。
 * 「みんなのレシピ」はランダム表示でページ送りしないため meta / links を持たず、
 * 「フォロー中」はページネーションするため持つ。
 */
export interface Feed<T> {
    data: T[];
    links?: Paginated<T>['links'];
    meta?: Paginated<T>['meta'];
}

/** フォーム入力中の材料。id を持たない点が Ingredient と異なる */
export interface IngredientInput {
    [key: string]: FormDataConvertible;
    name: string;
    quantity: string;
}

/** フォーム入力中の手順。images は新規アップロードするファイル、kept_image_ids は残す既存画像（編集時） */
export interface StepInput {
    [key: string]: FormDataConvertible;
    description: string;
    images: File[];
    kept_image_ids: number[];
}

export interface RecipeFormData {
    // useForm は FormDataType（FormDataConvertible のインデックスシグネチャ）を要求する
    [key: string]: FormDataConvertible;
    title: string;
    description: string;
    recipe_image: File | null;
    cooking_time: number | string;
    servings: number | string;
    ingredients: IngredientInput[];
    steps: StepInput[];
}

/** レシピ一覧の検索条件（URL のクエリと対応） */
export interface RecipeFilters {
    q: string | null;
    /** この分数以内で作れるレシピに絞る */
    time: 15 | 30 | 60 | null;
    sort: 'new' | 'popular';
}
