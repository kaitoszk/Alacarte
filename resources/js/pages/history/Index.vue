<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import RecipeCard from '@/components/recipes/RecipeCard.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import type { Recipe } from '@/types/recipe';
import { Head, Link } from '@inertiajs/vue3';
import { History } from 'lucide-vue-next';

defineProps<{
    recipes: { data: Recipe[] };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: '最近見たレシピ', href: '/history' }];
</script>

<template>
    <Head title="最近見たレシピ" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div>
                <h1 class="text-2xl font-bold">最近見たレシピ</h1>
                <p class="mt-1 text-sm text-muted-foreground">最近開いたレシピを新しい順に20件まで表示します。</p>
            </div>

            <EmptyState
                v-if="recipes.data.length === 0"
                :icon="History"
                title="まだ見たレシピがありません"
                description="レシピ詳細を開くと、ここに並びます。"
            >
                <Button as-child>
                    <Link :href="route('home')">レシピを探す</Link>
                </Button>
            </EmptyState>

            <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <RecipeCard v-for="recipe in recipes.data" :key="recipe.id" :recipe="recipe" />
            </div>
        </div>
    </AppLayout>
</template>
