import { test } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { loginAs } from './helpers/auth.js';

const ADMIN_ROUTES = [
    '/',
    '/admin/pegawai',
    '/admin/clients',
    '/admin/projects',
    '/admin/locations',
    '/admin/kehadiran',
    '/admin/rekap-harian',
    '/admin/koreksi-absensi',
    '/admin/permohonan',
    '/admin/lembur',
    '/admin/audit-log',
    '/admin/permintaan-reset-password',
    '/dashboard-saya',
    '/notifikasi',
];

const EMPLOYEE_ROUTES = [
    '/dashboard-saya',
    '/absensi',
    '/riwayat-absensi',
    '/permohonan',
    '/permohonan/buat',
    '/koreksi-absensi/buat',
    '/lembur',
    '/profil',
    '/keamanan-akun',
    '/notifikasi',
];

const VIEWPORTS = [360, 768, 1280];

function slug(route) {
    return route === '/' ? 'home' : route.replace(/^\//, '').replace(/\//g, '-');
}

const accounts = [
    { role: 'admin', email: process.env.ADMIN_EMAIL, password: process.env.ADMIN_PASSWORD, routes: ADMIN_ROUTES },
    { role: 'employee', email: process.env.EMPLOYEE_EMAIL, password: process.env.EMPLOYEE_PASSWORD, routes: EMPLOYEE_ROUTES },
];

for (const account of accounts) {
    test(`baseline: ${account.role}`, async ({ page }) => {
        await loginAs(page, account.email, account.password);

        for (const route of account.routes) {
            for (const width of VIEWPORTS) {
                await page.setViewportSize({ width, height: 800 });
                const response = await page.goto(route, { waitUntil: 'domcontentloaded', timeout: 60000 });
                await page.waitForTimeout(1000);
                const status = response ? response.status() : 0;
                if (status >= 500) {
                    throw new Error(`Route ${route} returned HTTP ${status}`);
                }

                const dir = `e2e/baseline-shots/${account.role}`;
                mkdirSync(dir, { recursive: true });
                await page.screenshot({
                    path: `${dir}/${slug(route)}@${width}.png`,
                    fullPage: true,
                });
            }
        }
    });
}
