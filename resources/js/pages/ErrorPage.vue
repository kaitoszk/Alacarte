<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

// ルート未一致の 404 では共有 props（auth / flash）が無いので、AppLayout は使わない
interface Props {
    status: 403 | 404 | 500 | 503;
}

const props = defineProps<Props>();

const messages: Record<Props['status'], { title: string; description: string }> = {
    403: { title: 'アクセスできません', description: 'このページを表示する権限がありません。' },
    404: { title: 'ページが見つかりません', description: 'お探しのページは削除されたか、URL が間違っている可能性があります。' },
    500: { title: 'エラーが発生しました', description: '時間をおいて再度お試しください。' },
    503: { title: 'メンテナンス中です', description: 'しばらくしてから再度アクセスしてください。' },
};

const message = computed(() => messages[props.status]);
</script>

<template>
    <Head :title="message.title" />
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 bg-background px-6 text-center">
        <div class="flex items-center">
            <AppLogo />
        </div>
        <p class="text-5xl font-bold text-primary">{{ status }}</p>
        <div class="space-y-2">
            <h1 class="text-xl font-semibold">{{ message.title }}</h1>
            <p class="text-sm text-muted-foreground">{{ message.description }}</p>
        </div>
        <Link
            :href="route('home')"
            class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
        >
            トップへ戻る
        </Link>
    </div>
</template>
