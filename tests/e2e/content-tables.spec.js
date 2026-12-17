import { expect, test } from '@playwright/test';

test.beforeEach(async ({ page }) => {
    await page.goto('/admin/login');
    await page.locator('input[type="email"]').fill('e2e@example.test');
    await page.locator('input[type="password"]').fill('e2e-password');
    await page.locator('button[type="submit"]').click();
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));
});

// Một lần đăng nhập cho mọi bảng: trang đăng nhập chặn sau 5 lần mỗi phút.
test('ảnh trong các bảng đều 48x48', async ({ page }, testInfo) => {
    for (const path of ['services', 'service-categories', 'hero-slides', 'posts']) {
        await page.goto(`/admin/${path}`);
        const images = page.locator('.fi-ta-row .curator-column img');
        await expect(images.first(), path).toBeVisible();

        for (const image of await images.all()) {
            await image.scrollIntoViewIfNeeded();
            await expect.poll(() => image.evaluate((node) => node.complete && node.naturalWidth > 0), path).toBe(true);
            const box = await image.boundingBox();
            expect([Math.round(box.width), Math.round(box.height)], path).toEqual([48, 48]);
        }

        await page.screenshot({ path: testInfo.outputPath(`${path}.png`) });
    }
});

test('gạt công tắc Công khai thì dịch vụ ẩn khỏi website, gạt lại thì hiện', async ({ page }) => {
    await page.goto('/admin/services');
    const row = page.locator('.fi-ta-row', { has: page.locator('.curator-column') }).first();
    const url = await row.getByRole('link', { name: 'Xem dịch vụ' }).getAttribute('href');
    const toggle = row.getByRole('switch', { name: 'Công khai' });

    await expect(toggle).toHaveAttribute('aria-checked', 'true');
    expect((await page.request.get(url)).status()).toBe(200);

    await toggle.click();
    await expect.poll(async () => (await page.request.get(url)).status()).toBe(404);

    await page.reload();
    await expect(toggle).toHaveAttribute('aria-checked', 'false');
    await toggle.click();
    await expect.poll(async () => (await page.request.get(url)).status()).toBe(200);
});

test('form bài viết có khối hỏi đáp và khung soạn thảo tự cuộn khi dài', async ({ page }, testInfo) => {
    await page.goto('/admin/posts/create');
    await page.getByRole('button', { name: 'Thêm câu hỏi' }).click();
    await expect(page.getByLabel('Trả lời')).toBeVisible();

    const content = page.locator('.fi-fo-rich-editor-content').first();
    await content.locator('.tiptap').click();
    for (let line = 0; line < 45; line++) {
        await page.keyboard.press('Enter');
    }
    const { height, scroll } = await content.evaluate((node) => ({ height: node.clientHeight, scroll: node.scrollHeight }));
    expect(height).toBeLessThanOrEqual(900 * 0.6 + 1);
    expect(scroll).toBeGreaterThan(height);

    await page.screenshot({ path: testInfo.outputPath('post-form.png'), fullPage: true });
});
