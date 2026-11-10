import { expect, test } from '@playwright/test';
import { loginAs } from './helpers/auth.js';

const CALENDAR = '.flatpickr-calendar.attendance-date-picker__calendar';
const TRIGGER = '.attendance-date-picker__trigger';

function isLivewireUpdate(response) {
    return response.url().includes('/livewire/update')
        && response.request().method() === 'POST';
}

async function openCalendar(page) {
    const trigger = page.locator(TRIGGER);

    await expect(trigger).toBeVisible();
    await trigger.click();
    await expect(page.locator(CALENDAR)).toBeVisible();
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');

    return { trigger, calendar: page.locator(CALENDAR) };
}

test.describe('Employee attendance Flatpickr calendar', () => {
    test('navigates months, refreshes indicators, selects a future date, and restores focus', async ({ page }) => {
        await loginAs(page, process.env.EMPLOYEE_EMAIL, process.env.EMPLOYEE_PASSWORD);
        await page.goto('/absensi');
        await expect(page.getByText('Memuat indikator absensi…')).toBeHidden();

        const { trigger, calendar } = await openCalendar(page);
        const previousMonth = await calendar.locator('.flatpickr-current-month .cur-month').textContent();
        const monthUpdate = page.waitForResponse(isLivewireUpdate);

        await calendar.locator('.flatpickr-next-month').click();
        await monthUpdate;

        await expect(calendar.locator('.flatpickr-current-month .cur-month')).not.toHaveText(previousMonth);
        await expect(page.getByText('Indikator kalender tidak dapat dimuat. Pemilihan tanggal tetap tersedia.')).toBeHidden();

        const dayIndex = await calendar.locator('.flatpickr-day').evaluateAll((days) => (
            days.findIndex((day) => day.dateObj?.getDate() === 15
                && !day.classList.contains('prevMonthDay')
                && !day.classList.contains('nextMonthDay')
                && !day.classList.contains('flatpickr-disabled'))
        ));

        expect(dayIndex).toBeGreaterThanOrEqual(0);

        const selectionUpdate = page.waitForResponse(isLivewireUpdate);
        await calendar.locator('.flatpickr-day').nth(dayIndex).click();
        await selectionUpdate;

        await expect(calendar).toBeHidden();
        await expect(trigger).toHaveAttribute('aria-expanded', 'false');
        await expect(trigger).toBeFocused();
        await expect(page.locator('.attendance-calendar__week-day.is-selected')).toContainText('15');
    });

    test('opens and dismisses from the keyboard with focus returned to the trigger', async ({ page }) => {
        await loginAs(page, process.env.EMPLOYEE_EMAIL, process.env.EMPLOYEE_PASSWORD);
        await page.goto('/absensi');

        const trigger = page.locator(TRIGGER);
        await trigger.focus();
        await page.keyboard.press('Enter');

        const calendar = page.locator(CALENDAR);
        await expect(calendar).toBeVisible();
        await expect(trigger).toHaveAttribute('aria-expanded', 'true');

        await page.keyboard.press('Escape');

        await expect(calendar).toBeHidden();
        await expect(trigger).toHaveAttribute('aria-expanded', 'false');
        await expect(trigger).toBeFocused();
    });

    test('keeps the popup within mobile and desktop viewports and follows the active theme', async ({ page }) => {
        await loginAs(page, process.env.EMPLOYEE_EMAIL, process.env.EMPLOYEE_PASSWORD);
        await page.goto('/absensi');

        const trigger = page.locator(TRIGGER);
        const calendar = page.locator(CALENDAR);

        for (const width of [360, 1280]) {
            await page.setViewportSize({ width, height: 800 });
            await trigger.click();
            await expect(calendar).toBeVisible();

            const bounds = await calendar.boundingBox();
            expect(bounds).not.toBeNull();
            expect(bounds.x).toBeGreaterThanOrEqual(0);
            expect(bounds.x + bounds.width).toBeLessThanOrEqual(width);
            expect(bounds.y).toBeGreaterThanOrEqual(0);
            expect(bounds.y + bounds.height).toBeLessThanOrEqual(800);

            const lightBackground = await calendar.evaluate((element) => getComputedStyle(element).backgroundColor);
            await page.locator('html').evaluate((element) => element.classList.add('dark'));
            const darkBackground = await calendar.evaluate((element) => getComputedStyle(element).backgroundColor);
            expect(darkBackground).not.toBe(lightBackground);
            await page.locator('html').evaluate((element) => element.classList.remove('dark'));

            await page.keyboard.press('Escape');
            await expect(calendar).toBeHidden();
        }
    });

    test('respects reduced motion and coarse-pointer date target sizing', async ({ browser }) => {
        const context = await browser.newContext({
            viewport: { width: 390, height: 844 },
            isMobile: true,
            hasTouch: true,
            reducedMotion: 'reduce',
        });
        const page = await context.newPage();

        try {
            await loginAs(page, process.env.EMPLOYEE_EMAIL, process.env.EMPLOYEE_PASSWORD);
            await page.goto('/absensi');

            const { calendar } = await openCalendar(page);
            const day = calendar.locator('.flatpickr-day').first();
            const metrics = await day.evaluate((element) => ({
                height: element.getBoundingClientRect().height,
                transitionDuration: getComputedStyle(element).transitionDuration,
            }));

            expect(metrics.height).toBeGreaterThanOrEqual(40);
            expect(metrics.transitionDuration).toBe('0s');
        } finally {
            await context.close();
        }
    });
});
