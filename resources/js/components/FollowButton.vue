<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { router } from '@inertiajs/vue3';
import { UserCheck, UserPlus } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    handle: string;
    isFollowing: boolean;
    /** フォロー後に取り直すプロップ。一覧の行を消さないよう、件数など必要な分だけを指定する */
    only: string[];
}>();

/** 表示状態はボタン自身が持つ。一覧を取り直さなくても切り替わるようにするため */
const following = ref(props.isFollowing);
const processing = ref(false);

// 別ユーザーのプロフィールへ遷移したときなど、親から渡る値が変わったら合わせる
watch(
    () => props.isFollowing,
    (value) => {
        following.value = value;
    },
);

const toggle = () => {
    const params = { user: props.handle };
    const next = !following.value;
    const options = {
        only: props.only,
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            processing.value = true;
        },
        onSuccess: () => {
            following.value = next;
        },
        onFinish: () => {
            processing.value = false;
        },
    };

    if (following.value) {
        router.delete(route('follows.destroy', params), options);

        return;
    }

    router.post(route('follows.store', params), {}, options);
};
</script>

<template>
    <Button :variant="following ? 'secondary' : 'default'" class="gap-1.5" :disabled="processing" @click="toggle">
        <UserCheck v-if="following" class="h-4 w-4" />
        <UserPlus v-else class="h-4 w-4" />
        {{ following ? 'フォロー中' : 'フォロー' }}
    </Button>
</template>
