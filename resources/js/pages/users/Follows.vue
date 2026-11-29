<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import FollowButton from '@/components/FollowButton.vue';
import Pagination from '@/components/Pagination.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type SharedData } from '@/types';
import type { Paginated, UserProfile, UserSummary } from '@/types/recipe';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Users } from 'lucide-vue-next';
import { computed } from 'vue';

type FollowListType = 'following' | 'followers';

const props = defineProps<{
    user: { data: UserProfile };
    users: Paginated<UserSummary>;
    type: FollowListType;
}>();

const page = usePage<SharedData>();
const { getInitials } = useInitials();

const user = computed(() => props.user.data);
const authUserId = computed(() => page.props.auth.user?.id ?? null);

/** ゲストと自分自身の行にはフォローボタンを出さない */
const canFollow = (row: UserSummary): boolean => authUserId.value !== null && authUserId.value !== row.id;

const tabs = computed<{ type: FollowListType; label: string; count: number; routeName: string }[]>(() => [
    { type: 'following', label: 'フォロー中', count: user.value.followings_count, routeName: 'users.following' },
    { type: 'followers', label: 'フォロワー', count: user.value.followers_count, routeName: 'users.followers' },
]);

const currentLabel = computed(() => (props.type === 'following' ? 'フォロー中' : 'フォロワー'));
const emptyTitle = computed(() => (props.type === 'following' ? 'まだ誰もフォローしていません' : 'まだフォロワーはいません'));

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: user.value.name, href: route('users.show', { user: user.value.handle }) },
    { title: currentLabel.value, href: route(props.type === 'following' ? 'users.following' : 'users.followers', { user: user.value.handle }) },
]);
</script>

<template>
    <Head :title="`${user.name}さんの${currentLabel}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6 p-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold">
                    <Link :href="route('users.show', { user: user.handle })" class="hover:underline">{{ user.name }}</Link>
                </h1>
                <p class="text-sm text-muted-foreground">@{{ user.handle }}</p>
            </div>

            <nav class="grid grid-cols-2 rounded-xl border bg-card p-1 text-sm">
                <Link
                    v-for="tab in tabs"
                    :key="tab.type"
                    :href="route(tab.routeName, { user: user.handle })"
                    class="rounded-lg py-2 text-center font-medium"
                    :class="tab.type === type ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent'"
                >
                    {{ tab.label }} {{ tab.count }}
                </Link>
            </nav>

            <EmptyState v-if="users.data.length === 0" :icon="Users" :title="emptyTitle" />

            <ul v-else class="divide-y rounded-xl border bg-card">
                <li v-for="row in users.data" :key="row.id" class="flex items-center justify-between gap-3 p-4">
                    <Link :href="route('users.show', { user: row.handle })" class="flex min-w-0 items-center gap-3">
                        <Avatar class="size-10 overflow-hidden rounded-full">
                            <AvatarImage v-if="row.user_image_url" :src="row.user_image_url" :alt="row.name" />
                            <AvatarFallback class="rounded-full">{{ getInitials(row.name) }}</AvatarFallback>
                        </Avatar>
                        <div class="flex min-w-0 flex-col">
                            <span class="truncate font-medium">{{ row.name }}</span>
                            <span class="truncate text-sm text-muted-foreground">@{{ row.handle }}</span>
                        </div>
                    </Link>

                    <!-- 解除しても行は残す（誤操作をすぐ戻せるように）。取り直すのは上部の件数だけ -->
                    <FollowButton v-if="canFollow(row)" :handle="row.handle" :is-following="row.is_following ?? false" :only="['user']" size="sm" />
                </li>
            </ul>

            <Pagination v-if="users.meta.last_page > 1" :links="users.meta.links" :only="['users']" />
        </div>
    </AppLayout>
</template>
