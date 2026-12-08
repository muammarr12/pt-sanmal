import { expect } from '@playwright/test';

export async function loginAs(page, email, password) {
    if (!email || !password) {
        throw new Error('loginAs requires email and password (set via env).');
    }

    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.includes('/login'), { timeout: 15000 }),
        page.click('button[type="submit"]'),
    ]);
    await page.waitForLoadState('domcontentloaded');
}
