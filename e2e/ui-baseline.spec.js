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
    // Form dan detail routes yang ditugaskan pada Fase 1.
    '/admin/clients/create',
    '/admin/projects/create',
    '/admin/pegawai/create',
    '/admin/locations/create',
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

const AUTH_ROUTES = [
    '/login',
    '/ajukan-reset-password',
];

const VIEWPORTS = [360, 768, 1280];

// Detail route membutuhkan id nyata, jadi id diambil dari halaman indeks
// masing-masing daftar. Bila daftarnya kosong, route detail dilewati.
const ADMIN_DETAIL_SOURCES = [
    { index: '/admin/clients', pattern: /\/admin\/clients\/(\d+)\/edit/, label: 'client' },
    { index: '/admin/projects', pattern: /\/admin\/projects\/(\d+)\/edit/, label: 'project' },
    { index: '/admin/pegawai', pattern: /\/admin\/pegawai\/(\d+)\/edit/, label: 'employee' },
    { index: '/admin/locations', pattern: /\/admin\/locations\/(\d+)\/edit/, label: 'location' },
    { index: '/admin/permohonan', pattern: /\/admin\/permohonan\/(\d+)(?!\/)/, label: 'leave-request' },
    { index: '/admin/lembur', pattern: /\/admin\/lembur\/(\d+)(?!\/)/, label: 'overtime-request' },
    { index: '/admin/koreksi-absensi', pattern: /\/admin\/koreksi-absensi\/(\d+)(?!\/)/, label: 'attendance-correction' },
];

function slug(route) {
    return route === '/' ? 'home' : route.replace(/^\//, '').replace(/\//g, '-');
}

async function capture(page, role, route) {
    for (const width of VIEWPORTS) {
        await page.setViewportSize({ width, height: 800 });
        const response = await page.goto(route, { waitUntil: 'domcontentloaded', timeout: 60000 });
        await page.waitForTimeout(1000);
        const status = response ? response.status() : 0;
        if (status >= 500) {
            throw new Error(`Route ${route} returned HTTP ${status}`);
        }

        const dir = `e2e/baseline-shots/${role}`;
        mkdirSync(dir, { recursive: true });
        await page.screenshot({
            path: `${dir}/${slug(route)}@${width}.png`,
            fullPage: true,
        });
    }

    // Dark theme pass: Flux appearance follows the system preference by default,
    // so emulating prefers-color-scheme renders the SanMal dark palette.
    await page.emulateMedia({ colorScheme: 'dark' });
    for (const width of VIEWPORTS) {
        await page.setViewportSize({ width, height: 800 });
        const response = await page.goto(route, { waitUntil: 'domcontentloaded', timeout: 60000 });
        await page.waitForTimeout(1000);
        const status = response ? response.status() : 0;
        if (status >= 500) {
            throw new Error(`Route ${route} returned HTTP ${status} (dark theme)`);
        }

        const dir = `e2e/baseline-shots/${role}`;
        mkdirSync(dir, { recursive: true });
        await page.screenshot({
            path: `${dir}/${slug(route)}@${width}-dark.png`,
            fullPage: true,
        });
    }
    await page.emulateMedia({ colorScheme: 'light' });
}

async function resolveAdminDetailRoutes(page) {
    const routes = [];

    for (const source of ADMIN_DETAIL_SOURCES) {
        const response = await page.goto(source.index, { waitUntil: 'domcontentloaded', timeout: 60000 });
        if (!response || response.status() >= 400) {
            continue;
        }

        const match = await page.locator('a[href]').evaluateAll((links, pattern) => {
            const expression = new RegExp(pattern);
            for (const link of links) {
                const found = expression.exec(link.getAttribute('href') || '');
                if (found) {
                    return found[1];
                }
            }
            return null;
        }, source.pattern.source);

        if (match) {
            const base = source.index.replace(/\/$/, '');
            routes.push(`${base}/${match}`);
            if (source.label === 'client') {
                routes.push(`${base}/${match}/edit`);
            }
            if (source.label === 'employee') {
                routes.push(`${base}/${match}/edit`);
            }
            if (source.label === 'location') {
                routes.push(`${base}/${match}/edit`);
            }
            if (source.label === 'project') {
                routes.push(`${base}/${match}/edit`);
            }
        }
    }

    return routes;
}

const accounts = [
    { role: 'admin', email: process.env.ADMIN_EMAIL, password: process.env.ADMIN_PASSWORD, routes: ADMIN_ROUTES },
    { role: 'employee', email: process.env.EMPLOYEE_EMAIL, password: process.env.EMPLOYEE_PASSWORD, routes: EMPLOYEE_ROUTES },
];

for (const account of accounts) {
    test(`baseline: ${account.role}`, async ({ page }) => {
        await loginAs(page, account.email, account.password);

        const routes = [...account.routes];

        if (account.role === 'admin') {
            routes.push(...(await resolveAdminDetailRoutes(page)));
        }

        for (const route of routes) {
            await capture(page, account.role, route);
        }
    });
}

test('baseline: auth', async ({ page }) => {
    for (const route of AUTH_ROUTES) {
        await capture(page, 'auth', route);
    }
});
