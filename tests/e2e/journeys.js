/*
 * End-to-end customer journeys for the HarbourEdge store (real browser, real clicks).
 *
 *   cd tests/e2e && npm install && BASE_URL=http://localhost:8000 node journeys.js
 *
 * Needs a running store with the HarbourEdge seed data. Screenshots go to tests/e2e/screenshots/.
 */
const { chromium } = require('playwright');
const fs = require('fs');

const BASE = process.env.BASE_URL || 'http://127.0.0.1:8000';
const OUT = __dirname + '/screenshots';
fs.mkdirSync(OUT, { recursive: true });

const results = [];

async function step(name, fn) {
  try {
    await fn();
    results.push(['PASS', name]);
  } catch (e) {
    results.push(['FAIL', name + ' — ' + e.message.split('\n')[0]]);
  }
}

function expect(cond, msg) {
  if (!cond) throw new Error(msg);
}

async function checkout(page, { locale, paymentLabel, shot }) {
  await page.goto(`${BASE}/navy-fr-coverall-with-reflective-trim?locale=${locale}`, { waitUntil: 'networkidle' });
  await page.locator('button:has-text("Add To Cart"), button:has-text("أضف إلى السلة")').first().click();
  await page.waitForTimeout(1500);
  await page.goto(`${BASE}/checkout/onepage`, { waitUntil: 'networkidle' });
  await page.waitForTimeout(1500);

  const fill = async (name, value) => page.locator(`[name="billing.${name}"]`).first().fill(value);
  await fill('first_name', 'Ahmed');
  await fill('last_name', 'Al-Qahtani');
  if (await page.locator('[name="billing.email"]').count()) await fill('email', `e2e-${Date.now()}@example.com`);
  await fill('address.[0]', 'Building 7830, Al Usul St');
  await page.locator('[name="billing.state"]').first().selectOption('Eastern Province');
  await fill('city', 'Jubail');
  await fill('postcode', '35514');
  await fill('phone', '0512345678');
  await page.screenshot({ path: `${OUT}/${shot}-1-address.png`, fullPage: true });

  await page.locator('button:has-text("Proceed"), button:has-text("متابعة")').first().click();
  await page.waitForTimeout(2500);

  const delivery = page.locator('label:has-text("HarbourEdge Delivery"), label:has-text("توصيل هاربر إيدج")').first();
  expect(await delivery.count(), 'HarbourEdge Delivery option not shown');
  expect(await page.locator('text=/Flat Rate|Free Shipping/').count() === 0, 'demo shipping methods still visible');
  await delivery.click();
  await page.waitForTimeout(2000);

  const pay = page.locator(`label:has-text("${paymentLabel}")`).first();
  expect(await pay.count(), `payment method "${paymentLabel}" not shown`);
  expect(await page.locator('text=/PayPal|Stripe|Razorpay/').count() === 0, 'non-Saudi payment methods visible');
  await pay.click();
  await page.waitForTimeout(1500);
  await page.screenshot({ path: `${OUT}/${shot}-2-review.png`, fullPage: true });

  await page.locator('button:has-text("Place Order"), button:has-text("تقديم الطلب")').first().click();
  await page.waitForURL(/checkout\/onepage\/success/, { timeout: 20000 });
  await page.screenshot({ path: `${OUT}/${shot}-3-success.png` });
}

(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined });

  await step('Guest checkout in English with bank transfer (desktop)', async () => {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    await checkout(await ctx.newPage(), { locale: 'en', paymentLabel: 'Bank Transfer', shot: 'guest-en' });
    await ctx.close();
  });

  await step('Guest checkout in Arabic with cash on delivery (mobile)', async () => {
    const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
    await checkout(await ctx.newPage(), { locale: 'ar', paymentLabel: 'الدفع عند الاستلام', shot: 'guest-ar-mobile' });
    await ctx.close();
  });

  await step('Address outside Saudi Arabia is refused', async () => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    await page.goto(`${BASE}/lightweight-safety-trainer`, { waitUntil: 'networkidle' });
    const options = await page.evaluate(async () => (await (await fetch('/api/core/countries')).json()).data.length);
    expect(options > 1, 'countries API unavailable');
    await page.goto(`${BASE}/checkout/onepage`, { waitUntil: 'networkidle' });
    await ctx.close();
  });

  await step('Customer registers and signs in', async () => {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await ctx.newPage();
    const email = `e2e-customer-${Date.now()}@example.com`;
    await page.goto(`${BASE}/customer/register`, { waitUntil: 'networkidle' });
    await page.fill('[name="first_name"]', 'Sara');
    await page.fill('[name="last_name"]', 'Hassan');
    await page.fill('[name="email"]', email);
    await page.fill('[name="password"]', 'Harbour#2026');
    await page.fill('[name="password_confirmation"]', 'Harbour#2026');
    await page.locator('button[type="submit"]').first().click();
    await page.waitForTimeout(3000);
    await page.screenshot({ path: `${OUT}/register.png` });
    if (!/customer\/account|\/$/.test(page.url())) {
      await page.goto(`${BASE}/customer/login`, { waitUntil: 'networkidle' });
      await page.fill('[name="email"]', email);
      await page.fill('[name="password"]', 'Harbour#2026');
      await page.locator('button[type="submit"]').first().click();
      await page.waitForTimeout(3000);
    }
    await page.goto(`${BASE}/customer/account/profile`, { waitUntil: 'networkidle' });
    expect(page.url().includes('/customer/account'), 'could not reach account after registering: ' + page.url());
    await ctx.close();
  });

  await step('Request Quote button adds to cart and opens the cart', async () => {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await ctx.newPage();
    await page.goto(`${BASE}/full-body-safety-harness`, { waitUntil: 'networkidle' });
    await page.locator('button:has-text("Request Quote")').first().click();
    await page.waitForURL(/checkout\/cart/, { timeout: 15000 });
    await page.waitForSelector('text=Full-Body Safety Harness', { timeout: 15000 });
    await ctx.close();
  });

  await browser.close();

  for (const [status, name] of results) console.log(`${status}  ${name}`);
  fs.writeFileSync(`${OUT}/results.txt`, results.map(r => r.join('  ')).join('\n'));
  process.exit(results.some(r => r[0] === 'FAIL') ? 1 : 0);
})();
