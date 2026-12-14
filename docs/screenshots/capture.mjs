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
    ['halaman-konten', '/pages/kebijakan-retur'],
];

const CUSTOMER = [
    ['akun-saya', '/account'],
    ['pesanan-saya', '/orders'],
    ['alamat-pengiriman', '/account/addresses'],
    ['profil', '/settings/profile'],
    ['keamanan-akun', '/settings/security'],
    ['retur-saya', '/returns'],
];

const AGENT = [['program-agen', '/account/agent']];

const OWNER = [
    ['admin-dashboard', '/admin/analytics'],
    ['admin-sumber-campaign', '/admin/analytics/campaign-sources'],
    ['admin-ekspor-laporan', '/admin/analytics/exports'],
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
    ['admin-integrasi', '/admin/integrations'],
    ['admin-konten', '/admin/content'],
    ['admin-pengguna-internal', '/admin/users'],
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

// Flow belanja pelanggan: isi cart lewat tombol Tambah ke Cart, checkout, lalu buat
// instruksi pembayaran. Membuat 1 order baru setiap dijalankan.
async function customerFlow(page) {
    const shot = async (name) => {
        await page.waitForTimeout(700);
        await page.screenshot({
            path: path.join(OUT, `${name}.png`),
            fullPage: true,
        });
        return { name, url: page.url(), file: `docs/screenshots/${name}.png` };
    };
    const report = [];
    for (const slug of ['dress-batik-parang', 'blouse-shirt-oxford']) {
        await page.goto(`${BASE}/products/${slug}`, {
            waitUntil: 'networkidle',
        });
        await page.getByRole('button', { name: 'Tambah ke Cart' }).click();
        await page.waitForURL('**/cart');
    }
    report.push(await shot('keranjang-berisi'));

    await page.goto(`${BASE}/checkout`, { waitUntil: 'networkidle' });
    await page.fill('#phone', '081234567890');
    await page.fill('#address_line', 'Jl. Melati No. 12, RT 03/RW 05');
    await page.fill('#city', 'Bandung');
    await page.fill('#province', 'Jawa Barat');
    await page.fill('#postal_code', '40115');
    await page.getByRole('button', { name: 'Lanjut ke pengiriman' }).click();
    await page.getByText('MOCK-REG').click();
    report.push(await shot('checkout-pengiriman'));
    await page.getByRole('button', { name: 'Periksa ringkasan' }).click();
    await page.getByText('Saya sudah memeriksa').click();
    report.push(await shot('checkout-ringkasan'));
    await page.getByRole('button', { name: 'Konfirmasi pesanan' }).click();
    await page.waitForURL('**/confirmation');
    report.push(await shot('konfirmasi-pesanan'));

    await page.getByRole('link', { name: 'Bayar sekarang' }).click();
    await page
        .getByRole('button', { name: 'Buat instruksi pembayaran' })
        .click();
    await page.getByText('Nomor virtual account').waitFor();
    report.push(await shot('pembayaran'));

    return report;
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
        if (role === 'customer') {
            try {
                report.push(...(await customerFlow(page)));
            } catch (e) {
                report.push({ name: 'customer-flow', error: e.message });
            }
        }
    }
    return report;
}
