<script setup lang="ts">
import ConfirmModal from '@/components/ConfirmModal.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { getInitials } from '@/composables/useInitials';
import { formatRelativeTime } from '@/lib/date';
import { type SharedData } from '@/types';
import type { CookReport } from '@/types/recipe';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Camera, ImagePlus } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{
    recipeId: number;
    /** 「作った！」の総件数 */
    count: number;
    /** 表示中の報告（「もっと見る」で後ろに連結されていく） */
    reports: CookReport[];
    /** 次に読み込むページ。null なら全件表示済み */
    nextPage: number | null;
    /** レシピの投稿者本人か（自分のレシピには報告できない） */
    isOwner: boolean;
}>();

const page = usePage<SharedData>();
const currentUserId = computed(() => page.props.auth.user?.id ?? null);
const isLoggedIn = computed(() => currentUserId.value !== null);

const MAX_COMMENT_LENGTH = 200;
// RecipeForm と同じ理由で HEIC は入れない（Safari が JPEG に変換して渡すため）
const IMAGE_ACCEPT = 'image/jpeg,image/png,image/webp';

/** 報告フォーム（モーダル） */
const isFormOpen = ref(false);
const form = useForm<{ image: File | null; comment: string }>({ image: null, comment: '' });

const previewUrl = ref<string | null>(null);
const revokePreview = () => {
    if (previewUrl.value !== null) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
};
watch(
    () => form.image,
    (image) => {
        revokePreview();
        previewUrl.value = image ? URL.createObjectURL(image) : null;
    },
);
onBeforeUnmount(revokePreview);

const onImageChange = (event: Event) => {
    form.image = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const openForm = () => {
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(route('cook-reports.store', { recipe: props.recipeId }), {
        preserveScroll: true,
        onSuccess: () => {
            isFormOpen.value = false;
            form.reset();
        },
    });
};

const destroy = (report: CookReport) => {
    router.delete(route('cook-reports.destroy', { cookReport: report.id }), { preserveScroll: true });
};

/** 次のページを partial reload で取り、表示中の一覧の後ろに連結する（URL は変えない） */
const isLoadingMore = ref(false);
const loadMore = () => {
    if (props.nextPage === null) {
        return;
    }

    router.reload({
        only: ['cookReports', 'cookReportsNextPage'],
        data: { cook_reports_page: props.nextPage },
        preserveUrl: true,
        onStart: () => (isLoadingMore.value = true),
        onFinish: () => (isLoadingMore.value = false),
    });
};
</script>

<template>
    <section id="cook-reports" class="flex scroll-mt-28 flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">作った！（{{ count }}）</h2>

            <template v-if="!isOwner">
                <ConfirmModal
                    v-if="isLoggedIn"
                    v-model:open="isFormOpen"
                    title="作った！を報告"
                    description="できあがりの写真と一言を投稿しましょう。"
                    confirm-label="投稿する"
                    variant="default"
                    :processing="form.processing"
                    @confirm="submit"
                >
                    <template #trigger>
                        <Button size="sm" class="gap-1.5" @click="openForm"><Camera class="h-4 w-4" />作った！</Button>
                    </template>

                    <div class="flex flex-col gap-2">
                        <label
                            for="cook_report_image"
                            class="relative flex aspect-[4/3] w-full cursor-pointer items-center justify-center overflow-hidden rounded-lg border-2 border-dashed bg-muted/50 transition hover:border-primary"
                        >
                            <img v-if="previewUrl" :src="previewUrl" alt="写真のプレビュー" class="h-full w-full object-cover" />
                            <span v-else class="flex flex-col items-center gap-2 text-sm text-muted-foreground">
                                <ImagePlus class="h-8 w-8" />
                                クリックして写真を選ぶ
                            </span>
                        </label>
                        <input id="cook_report_image" name="image" type="file" :accept="IMAGE_ACCEPT" class="sr-only" @change="onImageChange" />
                        <InputError :message="form.errors.image" />
                    </div>

                    <label class="flex flex-col gap-2 text-sm">
                        <span class="font-medium">一言</span>
                        <textarea
                            v-model="form.comment"
                            name="comment"
                            rows="3"
                            :maxlength="MAX_COMMENT_LENGTH"
                            placeholder="作ってみた感想やアレンジを一言で"
                            class="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <span class="self-end text-xs text-muted-foreground">{{ form.comment.length }}/{{ MAX_COMMENT_LENGTH }}</span>
                    </label>
                    <InputError :message="form.errors.comment" />
                </ConfirmModal>

                <Button v-else size="sm" variant="outline" class="gap-1.5" as-child>
                    <Link :href="route('login')"><Camera class="h-4 w-4" />作った！</Link>
                </Button>
            </template>
        </div>

        <p v-if="reports.length === 0" class="py-6 text-center text-sm text-muted-foreground">
            まだ「作った！」はありません。{{ isOwner ? '' : '作ったら写真で教えてください。' }}
        </p>

        <ul v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <li v-for="report in reports" :key="report.id" class="flex flex-col overflow-hidden rounded-xl border bg-card" data-test="cook-report">
                <img
                    :src="report.image_url"
                    :alt="`${report.user?.name ?? ''}さんの作った写真`"
                    class="aspect-square w-full object-cover"
                    loading="lazy"
                />
                <div class="flex flex-1 flex-col gap-2 p-3">
                    <p class="whitespace-pre-wrap break-words text-sm">{{ report.comment }}</p>
                    <div class="mt-auto flex items-center justify-between gap-2">
                        <Link
                            v-if="report.user"
                            :href="route('users.show', { user: report.user.handle })"
                            class="flex min-w-0 items-center gap-2 text-xs hover:underline"
                        >
                            <Avatar class="size-6">
                                <AvatarImage v-if="report.user.user_image_url" :src="report.user.user_image_url" :alt="report.user.name" />
                                <AvatarFallback class="text-[10px]">{{ getInitials(report.user.name) }}</AvatarFallback>
                            </Avatar>
                            <span class="truncate">{{ report.user.name }}</span>
                        </Link>
                        <time :datetime="report.created_at" class="shrink-0 text-xs text-muted-foreground">
                            {{ formatRelativeTime(report.created_at) }}
                        </time>
                    </div>
                    <ConfirmModal
                        v-if="report.user && report.user.id === currentUserId"
                        title="この「作った！」を削除しますか？"
                        description="写真と一言が削除されます。"
                        @confirm="destroy(report)"
                    >
                        <template #trigger>
                            <Button variant="ghost" size="sm" class="self-start px-2 text-xs text-muted-foreground">削除</Button>
                        </template>
                    </ConfirmModal>
                </div>
            </li>
        </ul>

        <Button v-if="nextPage !== null" variant="outline" class="self-center" :disabled="isLoadingMore" @click="loadMore">もっと見る</Button>
    </section>
</template>
