/* Production Angular + real Laravel browser smoke. Use a disposable SQLite backend. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const http = require('node:http');
const puppeteer = require('puppeteer-core');

const root = path.resolve('dist/fitmarket/browser');
const backend = new URL(process.env.FITMARKET_SMOKE_API || 'http://127.0.0.1:8988');
const origin = 'http://127.0.0.1:8877';
const password = process.env.FINANCE_DEMO_PASSWORD;
const chrome = process.env.CHROME_BIN;
const evidenceDir = process.env.FITMARKET_SMOKE_EVIDENCE || 'visual-evidence';
assert(password && chrome, 'Set FINANCE_DEMO_PASSWORD and CHROME_BIN.');
assert(fs.existsSync(path.join(root, 'index.html')), 'Run the Angular production build first.');
const mime = { '.html': 'text/html', '.js': 'text/javascript', '.css': 'text/css', '.svg': 'image/svg+xml', '.jpg': 'image/jpeg', '.webp': 'image/webp', '.png': 'image/png' };

const server = http.createServer((req, res) => {
  const pathname = decodeURIComponent(new URL(req.url, origin).pathname);
  if (/^\/(?:api|sanctum)\//.test(pathname)) {
    const proxy = http.request(new URL(req.url, backend), { method: req.method, headers: req.headers }, reply => {
      res.writeHead(reply.statusCode, reply.headers);
      reply.pipe(res);
    });
    proxy.on('error', () => { res.writeHead(502); res.end(); });
    req.pipe(proxy);
    return;
  }
  const requested = path.resolve(root, '.' + pathname);
  if (!requested.startsWith(root + path.sep) && requested !== root) {
    res.writeHead(403); res.end(); return;
  }
  const file = fs.existsSync(requested) && fs.statSync(requested).isFile()
    ? requested : path.join(root, 'index.html');
  res.writeHead(200, { 'Content-Type': mime[path.extname(file)] || 'application/octet-stream' });
  fs.createReadStream(file).pipe(res);
});

async function api(page, method, route, payload, withCsrf = true) {
  return page.evaluate(async ({ method, route, payload, withCsrf }) => {
    const headers = { Accept: 'application/json' };
    if (withCsrf && method !== 'GET') {
      await fetch('/sanctum/csrf-cookie');
      const token = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='));
      if (!token) throw new Error('Missing XSRF cookie.');
      headers['X-XSRF-TOKEN'] = decodeURIComponent(token.slice('XSRF-TOKEN='.length));
    }
    if (payload !== undefined) headers['Content-Type'] = 'application/json';
    const response = await fetch(route, { method, headers, body: payload === undefined ? undefined : JSON.stringify(payload) });
    return { status: response.status, body: await response.json() };
  }, { method, route, payload, withCsrf });
}

async function login(page, role) {
  await page.goto(origin + '/login');
  await page.waitForSelector('#username');
  await page.type('#username', 'finance-' + role);
  await page.type('#password', password);
  await page.click('form button[type=submit]');
  await page.waitForFunction(expected => document.querySelector('.login-success')?.textContent.includes(expected), {}, role);
}

async function capture(page, name, width) {
  await page.setViewport({ width, height: 900 });
  await page.waitForFunction(() => document.documentElement.scrollWidth <= innerWidth + 3, { timeout: 3000 })
    .catch(() => { throw new Error(name + ' overflows horizontally'); });
  await page.screenshot({ path: path.join(evidenceDir, name + '.png'), fullPage: true });
}

(async () => {
  await new Promise((resolve, reject) => server.once('error', reject).listen(8877, '127.0.0.1', resolve));
  const browser = await puppeteer.launch({ executablePath: chrome, headless: true, args: process.platform === 'linux' ? ['--no-sandbox'] : [] });
  fs.mkdirSync(evidenceDir, { recursive: true });
  try {
    const trainee = await browser.newPage();
    await trainee.setViewport({ width: 1440, height: 900 });
    await login(trainee, 'trainee');
    assert.equal((await api(trainee, 'GET', '/api/finance/summary')).status, 403);
    assert.equal((await api(trainee, 'POST', '/api/memberships', { planId: 'basic' }, false)).status, 419);

    const checkout = { checkoutKey: crypto.randomUUID(), method: 'test-visa', items: [{ productId: 1, quantity: 1 }] };
    const order = await api(trainee, 'POST', '/api/shop/orders', checkout);
    assert.equal(order.status, 201);
    assert.equal((await api(trainee, 'POST', '/api/shop/orders', checkout)).body.data.id, order.body.data.id);
    await trainee.goto(origin + '/shop/orders');
    await trainee.waitForFunction(() => document.body.innerText.includes('Adjustable Dumbbell'));
    await capture(trainee, 'orders-desktop', 1440);
    await capture(trainee, 'orders-mobile', 390);

    const membership = await api(trainee, 'POST', '/api/memberships', { planId: 'basic' });
    assert.equal(membership.status, 201);
    const invoice = await api(trainee, 'POST', '/api/invoices', { subscriptionId: membership.body.data.id });
    assert.equal(invoice.status, 201);
    const invoiceUrl = '/api/invoices/' + invoice.body.data.id;
    assert.equal((await api(trainee, 'POST', invoiceUrl + '/pay', { method: 'test-visa' })).status, 201);
    assert.equal((await api(trainee, 'POST', '/api/memberships/' + membership.body.data.id + '/cancel')).status, 200);
    assert.equal((await api(trainee, 'POST', invoiceUrl + '/refund')).status, 201);
    await trainee.goto(origin + '/student-fees');
    await trainee.waitForFunction(() => document.body.textContent.includes('refunded'));
    await capture(trainee, 'fees-desktop', 1440);

    // A separate browser context has its own Laravel cookie jar.
    const context = await browser.createBrowserContext();
    const staff = await context.newPage();
    await staff.setViewport({ width: 1440, height: 900 });
    await login(staff, 'accountant');
    const shop = await api(staff, 'GET', '/api/finance/summary?department=Shop');
    assert.equal(shop.body.totals.income, order.body.data.total);
    const training = await api(staff, 'GET', '/api/finance/summary?department=Training');
    assert.deepEqual(training.body.totals, { income: 500, expenses: 500, balance: 0 });
    await staff.goto(origin + '/budgets');
    await staff.waitForFunction(() => document.body.innerText.includes('Adjustable Dumbbell') || document.body.innerText.includes('Order payment'));
    await capture(staff, 'budgets-desktop', 1440);
    await capture(staff, 'budgets-mobile', 390);
    await staff.setViewport({ width: 1440, height: 900 });
    await staff.type('#record-description', 'Visual smoke expense');
    await staff.select('form select[name=department]', 'Events');
    await staff.select('form select[name=type]', 'expense');
    await staff.type('form input[name=amount]', '12.50');
    await staff.click('form:has(#record-description) button[type=submit]');
    await staff.waitForFunction(() => document.body.textContent.includes('Record added.'));
    await staff.click('details summary');
    await staff.waitForFunction(() => {
      const panel = document.querySelector('details[open]');
      return ['fm_route_load', 'fm_api_request', 'fm_finance_save'].every(metric => panel?.textContent.includes(metric));
    });
    await capture(staff, 'local-finance-metrics', 1440);
    console.log('Visual smoke passed: UI sign-in, role and CSRF checks, order retry, billing refund, finance reconciliation, and three local metrics.');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; }).finally(() => server.close());
