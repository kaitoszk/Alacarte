import type { Page } from '@playwright/test';

export const login = async (page: Page) => {
    await page.goto('/login');
    await page.getByLabel('メールアドレス').fill('test@example.com');
    await page.getByLabel('パスワード', { exact: true }).fill('password');
    await page.getByRole('button', { name: 'ログイン', exact: true }).click();
    // /dashboard は自分のプロフィール（マイページ）へリダイレクトする
    await page.waitForURL('**/users/**');
};
