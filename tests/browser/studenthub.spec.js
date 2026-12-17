import { expect, test } from '@playwright/test';

test('guests are redirected away from the student dashboard', async ({ page }) => {
    await page.goto('/student/dashboard');

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('heading', { name: 'Sign in' })).toBeVisible();
});

test('admin analytics render and the dashboard fits a mobile viewport', async ({ page }) => {
    await page.goto('/login');
    await page.locator('input[name="email"]').fill(process.env.E2E_ADMIN_EMAIL);
    await page.locator('input[name="password"]').fill(process.env.E2E_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Sign in' }).click();

    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.locator('#monthlyRegistrationChart')).toBeVisible();
    await expect.poll(async () => page.evaluate(() => typeof window.Chart)).toBe('function');

    const initializedCharts = await page.evaluate(() =>
        Array.from(document.querySelectorAll('canvas'))
            .filter((canvas) => window.Chart.getChart(canvas)).length
    );
    expect(initializedCharts).toBe(4);

    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page.locator('.sidebar')).toBeVisible();

    const pageWidths = await page.evaluate(() => ({
        client: document.documentElement.clientWidth,
        scroll: document.documentElement.scrollWidth,
    }));
    expect(pageWidths.scroll).toBeLessThanOrEqual(pageWidths.client + 1);
});

test('admin accounts without a student profile cannot enter the student portal', async ({ page }) => {
    await page.goto('/login');
    await page.locator('input[name="email"]').fill(process.env.E2E_ADMIN_EMAIL);
    await page.locator('input[name="password"]').fill(process.env.E2E_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    const response = await page.goto('/student/dashboard');
    expect(response.status()).toBe(403);
});
