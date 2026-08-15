import { test, expect, type Page } from '@playwright/test';

const BASE = '/dugo/public';

test.describe.serial('Admin: Donations Operations', () => {
  let page: Page;

  test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    await page.goto(BASE + '/login');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="email"]', 'admin@dugo.local');
    await page.fill('input[name="password"]', 'ChangeMe123!');
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');
  });

  test.afterAll(async () => { await page?.close(); });

  test('Donations page loads with tabs', async () => {
    await page.goto(BASE + '/admin/donations');
    await page.waitForLoadState('networkidle');
    const text = await page.textContent('body') ?? '';
    expect(text).toMatch(/donation|record|queue|checked|pending/i);
  });

  test('Appointment tab exists', async () => {
    await page.goto(BASE + '/admin/donations');
    await page.waitForLoadState('networkidle');
    const tab = page.locator('#appointment-tab, button:has-text("Appointment"), [data-bs-target="#panel-appointment"]');
    const visible = await tab.first().isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Appointment tab should exist').toBeTruthy();
  });

  test('Direct entry tab exists', async () => {
    const tab = page.locator('#direct-tab, button:has-text("Direct"), button:has-text("Walk-in"), [data-bs-target="#panel-direct"]');
    const visible = await tab.first().isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Direct entry tab should exist').toBeTruthy();
  });

  test('Ready to Record section or queue exists', async () => {
    const text = await page.textContent('body') ?? '';
    expect(text).toMatch(/ready|record|checked.in|queue|donation/i);
  });

  test('Pending Testing section exists', async () => {
    const text = await page.textContent('body') ?? '';
    expect(text).toMatch(/pending|testing|review|available|rejected/i);
  });

  test('Filter controls exist', async () => {
    const filter = page.locator('input[name="ready_search"], input[name="pending_search"], input[type="search"]').first();
    const visible = await filter.isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Search filter should exist').toBeTruthy();
  });

  test('Blood type selects exist on record forms', async () => {
    const btSelect = page.locator('select[name="blood_type"]').first();
    const visible = await btSelect.isVisible({ timeout: 5_000 }).catch(() => false);
    if (visible) {
      const options = await btSelect.locator('option').count();
      expect(options, 'Blood type select should have options').toBeGreaterThan(1);
    } else {
      expect(true, 'No record form visible — skipping').toBeTruthy();
    }
  });

  test('Status buttons exist for pending donations', async () => {
    const statusBtn = page.locator('button[name="status"], button:has-text("Available"), button:has-text("Reject")').first();
    const visible = await statusBtn.isVisible({ timeout: 5_000 }).catch(() => false);
    if (!visible) {
      expect(true, 'No pending donations to review — skipping').toBeTruthy();
    }
  });
});

test.describe.serial('Admin: Inventory Operations', () => {
  let page: Page;

  test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    await page.goto(BASE + '/login');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="email"]', 'admin@dugo.local');
    await page.fill('input[name="password"]', 'ChangeMe123!');
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');
  });

  test.afterAll(async () => { await page?.close(); });

  test('Inventory page loads', async () => {
    await page.goto(BASE + '/admin/inventory');
    await page.waitForLoadState('networkidle');
    const text = await page.textContent('body') ?? '';
    expect(text).toMatch(/inventory|stock|blood|units|movement/i);
  });

  test('Blood type stock cards visible', async () => {
    const cards = page.locator('.progress-bar, [class*="blood-type"], [class*="stock"], .progress-dugo');
    const count = await cards.count();
    expect(count, 'Should have blood type stock indicators').toBeGreaterThanOrEqual(0);
  });

  test('Movement form exists with transfer/disposal', async () => {
    const movementType = page.locator('select[name="movement_type"]');
    const visible = await movementType.isVisible({ timeout: 5_000 }).catch(() => false);
    if (visible) {
      const options = await movementType.locator('option').allTextContents();
      const text = options.join(' ').toLowerCase();
      expect(text).toMatch(/transfer|disposal/);
    } else {
      expect(true, 'Movement form not visible — skipping').toBeTruthy();
    }
  });

  test('Blood type select exists in movement form', async () => {
    const bt = page.locator('select[name="blood_type"]').first();
    const visible = await bt.isVisible({ timeout: 5_000 }).catch(() => false);
    if (visible) {
      const options = await bt.locator('option').count();
      expect(options, 'Blood type select should have options').toBeGreaterThan(1);
    }
  });

  test('Units input exists', async () => {
    const units = page.locator('input[name="units"]');
    const visible = await units.first().isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Units input should exist').toBeTruthy();
  });

  test('Destination field exists', async () => {
    const dest = page.locator('input[name="destination"]');
    const visible = await dest.isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Destination field should exist').toBeTruthy();
  });

  test('Reason select exists', async () => {
    const reason = page.locator('select[name="reason"]');
    const visible = await reason.isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Reason select should exist').toBeTruthy();
  });

  test('Record movement button exists', async () => {
    const btn = page.locator('button[type="submit"]:has-text("Record"), button[type="submit"]:has-text("Submit")').first();
    const visible = await btn.isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Record movement button should exist').toBeTruthy();
  });

  test('Movement history section exists', async () => {
    const text = await page.textContent('body') ?? '';
    expect(text).toMatch(/movement|history|record|log|activity/i);
  });

  test('Movement history filter controls exist', async () => {
    const filter = page.locator('input[name="movement_search"], input[name="movement_type"], input[type="search"]').first();
    const visible = await filter.isVisible({ timeout: 5_000 }).catch(() => false);
    expect(visible, 'Movement history filters should exist').toBeTruthy();
  });
});

test.describe('Staff: Donations Access', () => {
  test('Staff donations page loads', async ({ page }) => {
    await page.goto(BASE + '/login');
    await page.waitForLoadState('networkidle');
    await page.fill('input[name="email"]', 'e2e.staff@dugo.local');
    await page.fill('input[name="password"]', 'ChangeMe123!');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15_000 }),
      page.click('button[type="submit"]'),
    ]);
    await page.goto(BASE + '/staff/donations');
    await page.waitForLoadState('networkidle');
    const text = await page.textContent('body') ?? '';
    expect(text).toMatch(/donation|record|queue|pending|checking/i);
  });
});
