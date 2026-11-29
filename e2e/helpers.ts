import { test, type Page } from '@playwright/test';

/**
 * 実行中のプロジェクトでログインするユーザー。
 * レート制限はユーザーごとに数えるため、chromium と iPhone で分けて2周目が 429 にならないようにする
 */
export const testUser = () =>
    test.info().project.name === 'iphone'
        ? { name: 'Mobile Test User', email: 'test-mobile@example.com' }
        : { name: 'Test User', email: 'test@example.com' };

export const login = async (page: Page) => {
    await page.goto('/login');
    await page.getByLabel('メールアドレス').fill(testUser().email);
    await page.getByLabel('パスワード', { exact: true }).fill('password');
    await page.getByRole('button', { name: 'ログイン', exact: true }).click();
    // /dashboard は自分のプロフィール（マイページ）へリダイレクトする
    await page.waitForURL('**/users/**');
};
