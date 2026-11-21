import { expect, test } from '@playwright/test';
import { loginAs } from './helpers/auth.js';

async function installAttendanceMocks(page) {
    await page.addInitScript(() => {
        const location = {
            latitude: -5.147665,
            longitude: 119.432732,
            accuracy: 8,
            timestamp: Date.now(),
        };

        const createStream = () => {
            const canvas = document.createElement('canvas');
            canvas.width = 640;
            canvas.height = 480;

            const context = canvas.getContext('2d');
            context.fillStyle = '#dbeafe';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.fillStyle = '#1d4ed8';
            context.beginPath();
            context.arc(320, 190, 90, 0, Math.PI * 2);
            context.fill();
            context.fillStyle = '#fef3c7';
            context.beginPath();
            context.arc(320, 210, 62, 0, Math.PI * 2);
            context.fill();
            context.fillStyle = '#111827';
            context.fillRect(288, 195, 12, 8);
            context.fillRect(340, 195, 12, 8);
            context.fillRect(300, 245, 40, 6);

            const stream = canvas.captureStream(15);
            const track = stream.getVideoTracks()[0];
            const originalGetSettings = track.getSettings.bind(track);
            track.getSettings = () => ({
                ...originalGetSettings(),
                deviceId: 'synthetic-attendance-camera',
                facingMode: 'user',
            });

            return stream;
        };

        Object.defineProperty(navigator, 'mediaDevices', {
            configurable: true,
            value: {
                getUserMedia: async () => createStream(),
                enumerateDevices: async () => [{
                    kind: 'videoinput',
                    deviceId: 'synthetic-attendance-camera',
                    label: 'Synthetic attendance camera',
                }],
            },
        });

        const success = (callback) => window.setTimeout(() => callback({
            coords: { ...location },
            timestamp: location.timestamp,
        }), 0);

        Object.defineProperty(navigator, 'geolocation', {
            configurable: true,
            value: {
                getCurrentPosition: (callback) => success(callback),
                watchPosition: (callback) => {
                    success(callback);
                    return 1;
                },
                clearWatch: () => {},
            },
        });

        const permission = {
            state: 'granted',
            addEventListener: () => {},
            removeEventListener: () => {},
        };

        Object.defineProperty(navigator, 'permissions', {
            configurable: true,
            value: {
                query: async ({ name }) => {
                    if (name === 'geolocation') return permission;

                    return { state: 'prompt' };
                },
            },
        });
    });

    await page.route('**/absensi/reverse-geocode**', async (route) => {
        await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify({ address: 'Alamat foto uji, Makassar' }),
        });
    });
}

async function openAndUseTestPhoto(page) {
    await page.getByRole('button', { name: /Absen (Masuk|Pulang)/ }).click();

    const camera = page.getByRole('dialog', { name: 'Kamera absensi' });
    await expect(camera).toBeVisible();
    await expect(camera.getByRole('status')).toContainText('Lokasi berhasil ditemukan');

    await camera.getByRole('button', { name: 'Ambil foto' }).click();
    await expect(camera.getByRole('button', { name: 'Gunakan foto ini' })).toBeVisible();

    await camera.getByRole('button', { name: 'Foto ulang' }).click();
    await expect(camera.getByRole('button', { name: 'Ambil foto' })).toBeVisible();

    await camera.getByRole('button', { name: 'Ambil foto' }).click();
    await camera.getByRole('button', { name: 'Gunakan foto ini' }).click();
    await expect(camera).toBeHidden();
}

test.describe('Employee login and attendance flow', () => {
    test('redirects an employee from login to dashboard and then to attendance', async ({ page }) => {
        await loginAs(page, process.env.EMPLOYEE_EMAIL, process.env.EMPLOYEE_PASSWORD);

        await expect(page).toHaveURL(/\/dashboard$/);
        await expect(page.locator('[data-test="employee-attendance-hero"]')).toBeVisible();
        await expect(page.getByText('Dashboard Administrasi')).toBeHidden();

        await page.getByRole('link', { name: 'Buka Absensi' }).click();

        await expect(page).toHaveURL(/\/absensi$/);
        await expect(page.locator('#attendance-form')).toBeVisible();
        await expect(page.locator('script[data-csrf]')).toHaveCount(1);
    });

    test('uses a synthetic camera and GPS photo for the current attendance action', async ({ page }) => {
        const consoleErrors = [];
        page.on('console', (message) => {
            if (message.type() === 'error') consoleErrors.push(message.text());
        });

        await installAttendanceMocks(page);
        await loginAs(page, process.env.EMPLOYEE_EMAIL, process.env.EMPLOYEE_PASSWORD);
        await page.goto('/absensi');

        const actionButton = page.getByRole('button', { name: /Absen (Masuk|Pulang)/ });
        if (await actionButton.count() === 0) {
            test.skip(true, 'Akun lokal sudah menyelesaikan absensi hari ini.');
        }

        const actionLabel = await actionButton.first().innerText();
        const confirmationLabel = actionLabel.includes('Masuk') ? 'Ya, Absen Masuk' : 'Ya, Absen Pulang';
        const successMessage = actionLabel.includes('Masuk') ? 'Absensi masuk tercatat.' : 'Absensi pulang tercatat.';

        await openAndUseTestPhoto(page);
        await expect(page.locator('img[alt="Pratinjau foto absensi"]')).toBeVisible();

        await page.getByRole('button', { name: 'Lanjutkan' }).click();
        const confirmation = page.getByRole('dialog').filter({ hasText: 'Sumber foto' });
        await expect(confirmation).toBeVisible();
        await expect(confirmation).toContainText('Kamera');
        await expect(confirmation).toContainText('Alamat foto uji, Makassar');

        await confirmation.getByRole('button', { name: confirmationLabel }).click();
        await expect(page.getByText(successMessage)).toBeVisible();
        expect(consoleErrors).toEqual([]);
    });
});
