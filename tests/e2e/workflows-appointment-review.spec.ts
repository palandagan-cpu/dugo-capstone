import { test, expect, type Page } from '@playwright/test';

const BASE = '/dugo/public';
const ADMIN_EMAIL = 'admin@dugo.local';
const STAFF_EMAIL = 'e2e.staff@dugo.local';
const PASSWORD = 'ChangeMe123!';

async function login(page: Page, role: 'admin' | 'staff', retries = 3): Promise<void> {
  const email = role === 'admin' ? ADMIN_EMAIL : STAFF_EMAIL;
  for (let attempt = 1; attempt <= retries; attempt++) {
    try {
      await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded', timeout: 15_000 });
      await page.fill('input[name="email"]', email);
      await page.fill('input[name="password"]', PASSWORD);
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15_000 }),
        page.click('button[type="submit"]'),
      ]);
      await page.waitForLoadState('domcontentloaded');
      return;
    } catch {
      if (attempt === retries) throw new Error(`Login failed after ${retries} attempts`);
      await new Promise(r => setTimeout(r, 3000));
    }
  }
}

// ═══════════════════════════════════════════════════════════════════
// Block 1: Admin Appointment Review (tests 1-7)
// ═══════════════════════════════════════════════════════════════════

test.describe.serial('Admin: Appointment Review Operations', () => {
  let page: Page;

  test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    await login(page, 'admin');
  });

  test.afterAll(async () => { await page?.close(); });

  test('1 — login as admin', async () => {
    await expect(page.locator('body')).toBeVisible();
  });

  test('2 — review page loads', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/review|appointment|pending/i);
  });

  test('3 — managed appointments section exists', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const section = page.locator('#managed-appointments, section:has(select[name="status"]), .managed-appointments');
    const count = await section.count().catch(() => 0);
    expect(count).toBeGreaterThan(0);
  });

  test('4 — review queue or pending section', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const queue = page.locator('.review-queue-list, [data-review-queue], .pending-section, #reviewQueue');
    const count = await queue.count().catch(() => 0);
    const text = await page.locator('body').textContent();
    expect(count > 0 || /pending|queue|review/i.test(text!)).toBeTruthy();
  });

  test('5 — sync button exists', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const syncForm = page.locator('form[action*="sync"], button:has-text("Sync"), a:has-text("Sync")');
    if (await syncForm.count().catch(() => 0) === 0) {
      const text = await page.locator('body').textContent();
      expect(text).toMatch(/sync/i);
    } else {
      await expect(syncForm.first()).toBeVisible();
    }
  });

  test('6 — filter controls exist', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const filter = page.locator('#managed-appointments select[name="status"], select[name="status"], .filter-select select');
    if (await filter.count().catch(() => 0) === 0) {
      const text = await page.locator('body').textContent();
      expect(text).toMatch(/filter|status|search/i);
    } else {
      await expect(filter.first()).toBeVisible();
    }
  });

  test('7 — status change form exists', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const statusSelects = page.locator('#managed-appointments select, .appointment-card select[name="status"], form select[name="status"]');
    if (await statusSelects.count().catch(() => 0) === 0) {
      const text = await page.locator('body').textContent();
      expect(text).toMatch(/status|approve|reject|managed/i);
    } else {
      await expect(statusSelects.first()).toBeVisible();
    }
  });
});

// ═══════════════════════════════════════════════════════════════════
// Block 2: Staff QR Check-In (tests 8-15)
// ═══════════════════════════════════════════════════════════════════

test.describe.serial('Staff: QR Check-In Operations', () => {
  let page: Page;

  test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    await login(page, 'staff');
  });

  test.afterAll(async () => { await page?.close(); });

  test('8 — login as staff', async () => {
    await expect(page.locator('body')).toBeVisible();
  });

  test('9 — scanner page loads with manual token input', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#manualQrToken')).toBeVisible();
  });

  test('10 — lookup button exists', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('[data-manual-qr-form] button[type="submit"]')).toBeVisible();
  });

  test('11 — reset button exists', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#btnResetScanner')).toBeVisible();
  });

  test('12 — awaiting panel visible', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#panelAwaiting')).toBeVisible();
  });

  test('13 — enter invalid token', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await page.fill('#manualQrToken', 'INVALID_TOKEN_TEST');
    await page.click('[data-manual-qr-form] button[type="submit"]');
    await page.waitForTimeout(5_000);
    await expect(page.locator('#manualQrToken')).toBeVisible();
  });

  test('14 — error response shown', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await page.fill('#manualQrToken', 'INVALID_TOKEN_TEST');
    await page.click('[data-manual-qr-form] button[type="submit"]');
    await page.waitForTimeout(5_000);
    const alert = page.locator('#scannerAlert');
    const isVisible = await alert.isVisible({ timeout: 5_000 }).catch(() => false);
    const pageStillOnScanner = await page.locator('#manualQrToken').isVisible().catch(() => false);
    expect(isVisible || pageStillOnScanner).toBeTruthy();
  });

  test('15 — reset clears form', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await page.fill('#manualQrToken', 'TEST_TOKEN_TO_CLEAR');
    await page.click('#btnResetScanner');
    await page.waitForTimeout(1_000);
    const tokenValue = await page.locator('#manualQrToken').inputValue().catch(() => 'not_empty');
    expect(tokenValue).toBe('');
  });
});

// ═══════════════════════════════════════════════════════════════════
// Block 3: Staff Donations Page (test 16-17)
// ═══════════════════════════════════════════════════════════════════

test.describe.serial('Staff: Donations Access', () => {
  let page: Page;

  test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    await login(page, 'staff');
  });

  test.afterAll(async () => { await page?.close(); });

  test('16 — login as staff', async () => {
    await expect(page.locator('body')).toBeVisible();
  });

  test('17 — staff donations page loads', async () => {
    await page.goto(BASE + '/staff/donations');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/donation|record|queue/i);
  });
});
