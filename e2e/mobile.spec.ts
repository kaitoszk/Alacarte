import { expect, test, type Page } from '@playwright/test';
import { login, testUser } from './helpers';

// iPhone 13（390px）より狭い 375px（iPhone SE など）でも崩れないことを見る
test.use({ viewport: { width: 375, height: 667 } });

/** 横スクロールが出ていない（中身が画面幅からはみ出していない）ことを確かめる */
const expectNoHorizontalOverflow = async (page: Page) => {
    const { scrollWidth, clientWidth } = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
    }));
    expect(scrollWidth).toBe(clientWidth);
};

test.describe('ゲスト', () => {
    test('Top が横にはみ出さない', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByRole('heading', { name: '今日、何つくる？' })).toBeVisible();
        await expectNoHorizontalOverflow(page);
    });

    test('レシピ一覧が横にはみ出さない', async ({ page }) => {
        await page.goto('/recipes');
        await expect(page.getByRole('heading', { name: 'レシピ', exact: true })).toBeVisible();
        await expectNoHorizontalOverflow(page);
    });

    test('レシピ詳細が横にはみ出さない', async ({ page }) => {
        await page.goto('/recipes');
        const href = await page.locator('a[href*="/recipes/"]:has(img)').first().getAttribute('href');
        await page.goto(href!);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        await expectNoHorizontalOverflow(page);
    });
});

test.describe('ログイン', () => {
    test.beforeEach(async ({ page }) => {
        await login(page);
    });

    test('マイページが横にはみ出さない', async ({ page }) => {
        // login() はマイページで止まる
        await expect(page.getByRole('heading', { name: testUser().name, exact: true })).toBeVisible();
        await expectNoHorizontalOverflow(page);
    });

    for (const { path, heading } of [
        { path: '/recipes/create', heading: 'レシピを投稿' },
        { path: '/favorites', heading: 'お気に入り' },
        { path: '/history', heading: '最近見たレシピ' },
        { path: '/meal-plan', heading: '献立' },
        { path: '/shopping-list', heading: '買い物リスト' },
    ]) {
        test(`${heading}が横にはみ出さない`, async ({ page }) => {
            await page.goto(path);
            await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
            await expectNoHorizontalOverflow(page);
        });
    }

    test('投稿フォームの材料名は1段目の全幅で入力できる', async ({ page }) => {
        await page.goto('/recipes/create');
        const name = page.getByLabel('材料1の名前');
        const quantity = page.getByLabel('材料1の分量');
        await name.fill('じゃがいも');

        const nameBox = (await name.boundingBox())!;
        const quantityBox = (await quantity.boundingBox())!;
        const rowBox = (await name.locator('xpath=../..').boundingBox())!;

        // 分量は材料名より下の段にある
        expect(quantityBox.y).toBeGreaterThanOrEqual(nameBox.y + nameBox.height);
        // 材料名は行のほぼ全幅を使う
        expect(nameBox.width).toBeGreaterThanOrEqual(rowBox.width * 0.8);
    });
});
