<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import Pagination from '@/components/Pagination.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRelativeTime } from '@/lib/date';
import { type BreadcrumbItem } from '@/types';
import type { AppNotification } from '@/types/notification';
import type { Paginated } from '@/types/recipe';
import { Head, Link } from '@inertiajs/vue3';
import { Bell } from 'lucide-vue-next';

defineProps<{
    notifications: Paginated<AppNotification>;
}>();

const { getInitials } = useInitials();

const breadcrumbs: BreadcrumbItem[] = [{ title: '通知', href: '/notifications' }];

/** フォローは相手のプロフィール、コメント・お気に入りは対象のレシピ、「作った！」はレシピの「作った！」欄へ */
const hrefOf = (notification: AppNotification): string => {
    switch (notification.type) {
        case 'follow':
            return route('users.show', { user: notification.actor.handle });
        case 'cook_report':
            return `${route('recipes.show', { recipe: notification.recipe.id })}#cook-reports`;
        default:
            return route('recipes.show', { recipe: notification.recipe.id });
    }
};

const messageOf = (notification: AppNotification): string => {
    switch (notification.type) {
        case 'follow':
            return 'あなたをフォローしました';
        case 'comment':
            return `「${notification.recipe.title}」にコメントしました`;
        case 'favorite':
            return `「${notification.recipe.title}」をお気に入りしました`;
        case 'cook_report':
            return `あなたのレシピ「${notification.recipe.title}」を作りました！`;
    }
};
</script>

<template>
    <Head title="通知" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6 p-4">
            <h1 class="text-2xl font-bold">通知</h1>

            <EmptyState
                v-if="notifications.data.length === 0"
                :icon="Bell"
                title="まだ通知はありません"
                description="フォローされたり、レシピにコメントやお気に入り、「作った！」が付くと、ここに届きます。"
            />

            <ul v-else class="divide-y rounded-xl border bg-card">
                <li v-for="notification in notifications.data" :key="notification.id">
                    <Link
                        :href="hrefOf(notification)"
                        class="flex items-start gap-3 p-4 hover:bg-accent"
                        :class="notification.is_unread ? 'bg-primary/5' : ''"
                        :data-unread="notification.is_unread || undefined"
                    >
                        <Avatar class="size-10 shrink-0 overflow-hidden rounded-full">
                            <AvatarImage
                                v-if="notification.actor.user_image_url"
                                :src="notification.actor.user_image_url"
                                :alt="notification.actor.name"
                            />
                            <AvatarFallback class="rounded-full">{{ getInitials(notification.actor.name) }}</AvatarFallback>
                        </Avatar>
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="text-sm">
                                <span class="font-semibold">{{ notification.actor.name }}</span
                                >さんが{{ messageOf(notification) }}
                            </p>
                            <p v-if="notification.type === 'comment'" class="truncate text-sm text-muted-foreground">
                                {{ notification.comment.excerpt }}
                            </p>
                            <time :datetime="notification.created_at" class="text-xs text-muted-foreground">
                                {{ formatRelativeTime(notification.created_at) }}
                            </time>
                        </div>
                        <span v-if="notification.is_unread" class="mt-2 size-2 shrink-0 rounded-full bg-primary">
                            <span class="sr-only">未読</span>
                        </span>
                    </Link>
                </li>
            </ul>

            <Pagination v-if="notifications.meta.last_page > 1" :links="notifications.meta.links" :only="['notifications']" />
        </div>
    </AppLayout>
</template>
