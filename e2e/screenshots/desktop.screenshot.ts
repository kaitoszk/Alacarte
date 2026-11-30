import { expect, test } from '@playwright/test';
import { login } from '../helpers';
import { openRecipeWithStepImages, outputPath, scrollToHeading, waitForImages } from './helpers';

// 撮影はログイン以外の書き込みをしない（開発DBと E2E のテストユーザーを共有しているため）

test('Top（みんなのレシピ）', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { name: '今日、何つくる？' })).toBeVisible();
    await waitForImages(page);
    await page.screenshot({ path: outputPath('top') });
});

test('レシピ詳細', async ({ page }) => {
    await openRecipeWithStepImages(page);
    // 完成写真は Top で見せているので、材料と手順が写る位置から撮る（見出しは「材料（2人分）」の形）
    await scrollToHeading(page, /^材料/);
    await waitForImages(page);
    await page.screenshot({ path: outputPath('recipe-show') });
});

test('冷蔵庫の材料から探す', async ({ page }) => {
    await page.goto('/recipes/by-ingredients?ingredients[]=卵&ingredients[]=玉ねぎ');
    await expect(page.getByText(/つ一致/).first()).toBeVisible();
    await waitForImages(page);
    await page.screenshot({ path: outputPath('by-ingredients') });
});

test('ログイン後の画面', async ({ page }) => {
    // ログインするとマイページ（ユーザーページ）に着く
    await login(page);
    await waitForImages(page);
    await page.screenshot({ path: outputPath('user-page') });

    // 投稿フォームは入力するだけで送信しない
    await page.goto('/recipes/create');
    await expect(page.getByRole('heading', { name: 'レシピを投稿' })).toBeVisible();
    const ingredients = [
        ['鶏もも肉', '1枚'],
        ['玉ねぎ', '1/2個'],
        ['卵', '2個'],
    ];
    for (const [index, [name, quantity]] of ingredients.entries()) {
        if (index > 0) {
            await page.getByRole('button', { name: '材料を追加' }).click();
        }
        await page.getByLabel(`材料${index + 1}の名前`).fill(name);
        await page.getByLabel(`材料${index + 1}の分量`).fill(quantity);
    }
    await page.getByLabel('手順1の説明').fill('鶏肉をひと口大に切り、玉ねぎは薄切りにする。');
    await page.getByLabel('手順1の説明').blur();
    await scrollToHeading(page, /^材料$/);
    await page.screenshot({ path: outputPath('recipe-form') });
});
