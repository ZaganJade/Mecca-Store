import fs from 'node:fs';
import path from 'node:path';

const BASE = 'http://localhost:8000';
const OUT = path.resolve('docs/screenshots');

const PUBLIC = [
    ['beranda', '/'],
    ['katalog', '/catalog'],
    ['katalog-dress', '/catalog?category=dress'],
    ['detail-produk', '/products/dress-batik-parang'],
    ['keranjang-kosong', '/cart'],
    ['masuk', '/login'],
    ['daftar', '/register'],
    ['lupa-kata-sandi', '/forgot-password'],
];

const CUSTOMER = [
    ['pesanan-saya', '/orders'],
    ['alamat-pengiriman', '/account/addresses'],
    ['profil', '/settings/profile'],
    ['keamanan-akun', '/settings/security'],
];

const AGENT = [['program-agen', '/account/agent']];

const OWNER = [
    ['admin-dashboard', '/admin/analytics'],
    ['admin-sumber-campaign', '/admin/analytics/campaign-sources'],
    ['admin-pesanan', '/admin/orders'],
    ['admin-retur', '/admin/returns'],
    ['admin-pengiriman', '/admin/fulfillment'],
    ['admin-pembayaran', '/admin/payments'],
    ['admin-setoran-cod', '/admin/payments/cod-settlements'],
    ['admin-refund', '/admin/payments/refunds'],
    ['admin-produk', '/admin/products'],
    ['admin-kategori', '/admin/categories'],
    ['admin-stok', '/admin/inventory'],
    ['admin-stok-menipis', '/admin/inventory/low-stock'],
    ['admin-mutasi-stok', '/admin/inventory/movements'],
    ['admin-stock-opname', '/admin/inventory/opnames'],
    ['admin-pelanggan', '/admin/customers'],
    ['admin-agen', '/admin/agents'],
    ['admin-level-agen', '/admin/agent-levels'],
    ['admin-campaign', '/admin/campaigns'],
    ['admin-voucher', '/admin/vouchers'],
    ['admin-harga', '/admin/pricing/prices'],
    ['admin-simulator-margin', '/admin/pricing/simulator'],
    ['admin-hpp', '/admin/hpp'],
    ['admin-pengaturan', '/admin/settings'],
    ['admin-permission', '/admin/permissions'],
    ['admin-activity-log', '/admin/activity-log'],
    ['admin-job-failures', '/admin/job-failures'],
];

async function apiLogin(page, email, password) {
    await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
    const res = await page.evaluate(
        async ({ email, password }) => {
            const token = decodeURIComponent(
                document.cookie
                    .split('; ')
                    .find((c) => c.startsWith('XSRF-TOKEN='))
                    ?.split('=')[1] || '',
            );
            const r = await fetch('/login', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': token,
                },
                body: JSON.stringify({ email, password }),
            });
            return r.status;
        },
        { email, password },
    );
    return res;
}

async function shoot(page, [name, url]) {
    try {
        await page.goto(BASE + url, {
            waitUntil: 'networkidle',
            timeout: 30000,
        });
    } catch {
        await page.goto(BASE + url, {
            waitUntil: 'domcontentloaded',
            timeout: 30000,
        });
    }
    await page.waitForTimeout(700);
    const title = await page.title();
    const h1 = await page
        .locator('h1')
        .first()
        .innerText()
        .catch(() => '');
    const file = path.join(OUT, `${name}.png`);
    await page.screenshot({ path: file, fullPage: true });
    return {
        name,
        url,
        title,
        h1: h1.replace(/\s+/g, ' ').trim(),
        file: `docs/screenshots/${name}.png`,
    };
}

export default async function run(page) {
    fs.mkdirSync(OUT, { recursive: true });
    await page.setViewportSize({ width: 1440, height: 900 });
    const report = [];
    const groups = [
        ['public', null, PUBLIC],
        ['customer', 'customer.demo@meccastore.test', CUSTOMER],
        ['agent', 'agent.demo@meccastore.test', AGENT],
        ['owner', 'owner@meccastore.test', OWNER],
    ];
    for (const [role, email, jobs] of groups) {
        if (email) {
            await page.context().clearCookies();
            const status = await apiLogin(page, email, 'password');
            report.push({ role, login: status });
        }
        for (const job of jobs) {
            try {
                report.push(await shoot(page, job));
            } catch (e) {
                report.push({ name: job[0], url: job[1], error: e.message });
            }
        }
    }
    return report;
}
