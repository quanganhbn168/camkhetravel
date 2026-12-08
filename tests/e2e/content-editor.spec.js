import { expect, test } from '@playwright/test';

test('chọn hai ảnh trong thư viện, chèn vào bài viết và lưu lại', async ({ page }) => {
    await page.goto('/admin/login');
    await page.locator('input[type="email"]').fill('e2e@example.test');
    await page.locator('input[type="password"]').fill('e2e-password');
    await page.locator('button[type="submit"]').click();
    await page.waitForURL((url) => !url.pathname.endsWith('/login'));

    await page.goto('/admin/posts/create');
    await page.getByLabel('Tiêu đề', { exact: false }).first().fill('Bài kiểm tra chèn ảnh');

    const editor = page.locator('.fi-fo-rich-editor').first();
    await editor.locator('.tiptap').click();
    await editor.locator('.fi-fo-rich-editor-tool[x-on\\:click*="attachCuratorMedia"]').click();

    const panel = page.locator('.curator-panel');
    await panel.locator('img[alt="e2e-fleet-vf8"]').click();
    await panel.locator('img[alt="e2e-fleet-vf9"]').click();
    await panel.getByRole('button', { name: /use selected|sử dụng|chèn/i }).click();

    const images = editor.locator('.tiptap img[src]');
    await expect(images).toHaveCount(2);
    await expect(images.nth(0)).toHaveAttribute('src', /fleet-vf8/);
    await expect(images.nth(1)).toHaveAttribute('src', /fleet-vf9/);

    // Nút gửi của form bài viết; ô "Thẻ" cũng có nút "Tạo" riêng nên phải chọn đúng nút submit.
    await page.locator('form button[type="submit"]', { hasText: /^\s*Tạo\s*$/ }).click();
    // Tạo xong thì về danh sách; mở lại bài để chắc ảnh đã nằm trong CSDL.
    await page.waitForURL(/\/admin\/posts$/);
    const editUrl = await page.getByRole('link', { name: 'Bài kiểm tra chèn ảnh' }).first().getAttribute('href');
    expect(editUrl).toMatch(/\/admin\/posts\/\d+\/edit$/);
    await page.goto(editUrl);
    const saved = page.locator('.fi-fo-rich-editor .tiptap img[src]');
    await expect(saved).toHaveCount(2);
    await expect(saved.nth(0)).toHaveAttribute('src', /fleet-vf8/);
});
