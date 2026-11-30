import { expect, type Page } from '@playwright/test';

export const outputPath = (name: string) => `docs/images/${name}.png`;

/** 画面内の画像（lazy を含む）が読み終わるまで待つ。写真が欠けたまま撮らないため */
export const waitForImages = async (page: Page) => {
    await page.waitForLoadState('networkidle');
    await page.waitForFunction(() => Array.from(document.images).every((image) => image.complete));
};

/**
 * 手順写真のあるレシピの詳細を開く。
 * シードのレシピ名はランダムなので、新着一覧の先頭から順に開いて最初に見つかったものを使う。
 * ゲストで開くので閲覧履歴は残らない（view_count は増える）
 */
export const openRecipeWithStepImages = async (page: Page) => {
    await page.goto('/recipes');
    await expect(page.locator('a[href*="/recipes/"]:has(img)').first()).toBeVisible();
    const hrefs = await page
        .locator('a[href*="/recipes/"]:has(img)')
        .evaluateAll((links) => [...new Set(links.map((link) => link.getAttribute('href') ?? ''))]);

    for (const href of hrefs) {
        await page.goto(href);
        // count() は待たないので、描画が終わってから数える
        await expect(page.getByRole('heading', { name: '材料' })).toBeVisible();
        if ((await page.locator('img[alt^="手順"]').count()) > 0) {
            return;
        }
    }
    throw new Error('手順写真のあるレシピが見つからない。シードし直したか確認する');
};

/** 見出しが画面の上端近く（固定ヘッダーとパンくずの下）に来るまでスクロールする */
export const scrollToHeading = async (page: Page, name: RegExp) => {
    await page
        .getByRole('heading', { name })
        .first()
        .evaluate((heading) => {
            window.scrollTo(0, heading.getBoundingClientRect().top + window.scrollY - 136);
        });
};
