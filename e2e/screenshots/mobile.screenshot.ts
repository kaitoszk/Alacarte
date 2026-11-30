import { test } from '@playwright/test';
import { openRecipeWithStepImages, outputPath, waitForImages } from './helpers';

test('スマホ幅のレシピ詳細', async ({ page }) => {
    await openRecipeWithStepImages(page);
    await waitForImages(page);
    await page.screenshot({ path: outputPath('recipe-show-mobile') });
});
