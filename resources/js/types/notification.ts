import type { UserSummary } from '@/types/recipe';

/** NotificationResource が返す形。type で中身が決まる */
interface NotificationBase {
    id: string;
    /** 一覧を開いた時点で未読だったか（開いた直後に既読になる） */
    is_unread: boolean;
    actor: UserSummary;
    created_at: string;
}

export interface NotificationRecipe {
    id: number;
    title: string;
}

export interface FollowNotification extends NotificationBase {
    type: 'follow';
}

export interface CommentNotification extends NotificationBase {
    type: 'comment';
    recipe: NotificationRecipe;
    comment: { excerpt: string };
}

export interface FavoriteNotification extends NotificationBase {
    type: 'favorite';
    recipe: NotificationRecipe;
}

export interface CookReportNotification extends NotificationBase {
    type: 'cook_report';
    recipe: NotificationRecipe;
}

export type AppNotification = FollowNotification | CommentNotification | FavoriteNotification | CookReportNotification;
