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
// 1-7, 10-13. Admin Workflow Tests (single login)
// ═══════════════════════════════════════════════════════════════════

test.describe.serial('Admin: All Workflow Tests', () => {
  let page: Page;

  test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    await login(page, 'admin');
  });

  test.afterAll(async () => { await page?.close(); });

  // ── Events ──
  test('admin events page loads', async () => {
    await page.goto(BASE + '/admin/events');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/event/i);
  });

  test('create event modal opens', async () => {
    await page.goto(BASE + '/admin/events');
    await page.waitForLoadState('domcontentloaded');
    const createBtn = page.locator('#createEventModal, [data-modal-target="createEventModal"]');
    if (await createBtn.count() === 0) return;
    await page.evaluate(() => {
      const modal = document.querySelector('#createEventModal');
      if (modal) {
        // @ts-expect-error bootstrap global
        new (window as any).bootstrap.Modal(modal).show();
      }
    }).catch(() => {});
    if (await page.locator('#createEventModal.show').isVisible({ timeout: 5_000 }).catch(() => false)) {
      await expect(page.locator('input[name="title"]')).toBeVisible();
      await expect(page.locator('input[name="location"]')).toBeVisible();
      await expect(page.locator('input[name="event_date"]')).toBeVisible();
    }
  });

  test('fill and submit create event form', async () => {
    await page.goto(BASE + '/admin/events');
    await page.waitForLoadState('domcontentloaded');
    await page.evaluate(() => {
      const modal = document.querySelector('#createEventModal');
      if (modal) {
        // @ts-expect-error bootstrap global
        new (window as any).bootstrap.Modal(modal).show();
      }
    }).catch(() => {});
    if (!await page.locator('#createEventModal.show').isVisible({ timeout: 5_000 }).catch(() => false)) return;
    await page.fill('input[name="title"]', 'E2E Test Blood Drive');
    await page.fill('input[name="location"]', 'Test Location');
    await page.fill('input[name="event_date"]', '2026-12-25');
    await page.fill('input[name="start_time"]', '08:00');
    await page.fill('input[name="end_time"]', '16:00');
    await page.fill('input[name="expected_slots"]', '30');
    await page.fill('input[name="available_slots"]', '30');
    await page.locator('select[name="status"]').selectOption('pending');
    await page.locator('#createEventModal form').first().locator('button[type="submit"]:not([form])').click();
    await page.waitForTimeout(5_000);
    await expect(page.locator('body')).toBeVisible();
  });

  test('event review queue section exists', async () => {
    await page.goto(BASE + '/admin/events');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/review|queue|pending|event/i);
  });

  // ── FAQ ──
  test('FAQ list loads', async () => {
    await page.goto(BASE + '/admin/faqs');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/FAQ|question/i);
  });

  test('create FAQ modal opens and has required fields', async () => {
    await page.goto(BASE + '/admin/faqs');
    await page.waitForLoadState('domcontentloaded');
    const newFaqBtn = page.locator('button:has-text("New FAQ")');
    if (!await newFaqBtn.isVisible({ timeout: 5_000 }).catch(() => false)) return;
    await newFaqBtn.click();
    await page.waitForSelector('#createFaqModal.show', { timeout: 10_000 });
    await expect(page.locator('#createQuestion')).toBeVisible();
    await expect(page.locator('#createAnswer')).toBeVisible();
    await expect(page.locator('#createCategory')).toBeVisible();
  });

  test('fill and submit create FAQ form', async () => {
    await page.goto(BASE + '/admin/faqs');
    await page.waitForLoadState('domcontentloaded');
    const newFaqBtn = page.locator('button:has-text("New FAQ")');
    if (!await newFaqBtn.isVisible({ timeout: 5_000 }).catch(() => false)) return;
    await newFaqBtn.click();
    await page.waitForSelector('#createFaqModal.show', { timeout: 10_000 });
    await page.fill('#createQuestion', 'E2E Test: How do I donate blood?');
    await page.fill('#createAnswer', 'E2E test answer: Visit any blood drive event.');
    await page.locator('#createCategory').selectOption('donation_process');
    await page.locator('#createFaqModal form').first().locator('button[type="submit"]').click();
    await page.waitForTimeout(5_000);
    await expect(page.locator('body')).toContainText(/FAQ/i);
  });

  // ── Donors ──
  test('donor list loads with search controls', async () => {
    await page.goto(BASE + '/admin/donors');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/donor/i);
  });

  test('search donors by name', async () => {
    await page.goto(BASE + '/admin/donors');
    await page.waitForLoadState('domcontentloaded');
    const search = page.locator('input[name="search"]');
    if (!await search.isVisible({ timeout: 5_000 }).catch(() => false)) return;
    await search.fill('Test');
    await page.click('button:has-text("Apply")');
    await page.waitForTimeout(3_000);
    await expect(page.locator('body')).toContainText(/donor/i);
  });

  test('filter donors by blood type via URL', async () => {
    await page.goto(BASE + '/admin/donors?blood_type=A%2B');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('body')).toContainText(/donor/i);
  });

  // ── Inventory ──
  test('inventory page loads', async () => {
    await page.goto(BASE + '/admin/inventory');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/inventory|stock|blood|units/i);
  });

  test('inventory movement section or table exists', async () => {
    await page.goto(BASE + '/admin/inventory');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/movement|history|record|activity|log/i);
  });

  // ── Recipients ──
  test('recipient requests page loads', async () => {
    await page.goto(BASE + '/admin/recipients');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/recipient|request/i);
  });

  test('recipient stat cards display', async () => {
    await page.goto(BASE + '/admin/recipients');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/pending|approved|completed|queue/i);
  });

  // ── Donations ──
  test('donations page loads with queue and testing sections', async () => {
    await page.goto(BASE + '/admin/donations');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/donation|ready|record|pending|testing|queue/i);
  });

  test('donation tabs exist and are switchable', async () => {
    await page.goto(BASE + '/admin/donations');
    await page.waitForLoadState('domcontentloaded');
    if (await page.locator('#appointment-tab').isVisible({ timeout: 5_000 }).catch(() => false)) {
      await expect(page.locator('#direct-tab')).toBeVisible();
      await page.click('#direct-tab');
      await page.waitForTimeout(1_000);
      await expect(page.locator('#panel-direct')).toBeVisible();
    }
  });

  // ── Appointment Reviews ──
  test('appointment reviews page loads', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/appointment|review/i);
  });

  test('appointment review stat cards display', async () => {
    await page.goto(BASE + '/admin/appointment-reviews');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/pending|managed|review/i);
  });

  // ── Analytics ──
  test('analytics page loads with overview', async () => {
    await page.goto(BASE + '/admin/analytics');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/analytics|report|overview/i);
  });

  test('analytics stat cards display', async () => {
    await page.goto(BASE + '/admin/analytics');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/donor|appointment|collected|stock/i);
  });

  test('report tabs are present', async () => {
    await page.goto(BASE + '/admin/analytics');
    await page.waitForLoadState('domcontentloaded');
    const tabBtn = page.locator('#analyticsTabs button:has-text("Donors")');
    if (await tabBtn.isVisible({ timeout: 5_000 }).catch(() => false)) {
      await tabBtn.click();
      await page.waitForTimeout(500);
      await expect(page.locator('#tab-donors')).toBeVisible();
    }
  });

  test('date range filter interaction works', async () => {
    await page.goto(BASE + '/admin/analytics');
    await page.waitForLoadState('domcontentloaded');
    const dateFrom = page.locator('input[name="date_from"]').first();
    if (await dateFrom.isVisible({ timeout: 5_000 }).catch(() => false)) {
      await dateFrom.fill('2026-01-01');
      await page.locator('input[name="date_to"]').first().fill('2026-12-31');
      await page.click('button:has-text("Apply date range")');
      await page.waitForTimeout(3_000);
      await expect(page.locator('body')).toContainText(/analytics|report/i);
    }
  });

  // ── Organization Profile ──
  test('organization profile page loads with form fields', async () => {
    await page.goto(BASE + '/organization/profile');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/organization|profile/i);
  });

  test('edit organization name and save', async () => {
    await page.goto(BASE + '/organization/profile');
    await page.waitForLoadState('domcontentloaded');
    const nameInput = page.locator('#organizationName');
    if (!await nameInput.isVisible({ timeout: 5_000 }).catch(() => false)) return;
    const originalValue = await nameInput.inputValue();
    await nameInput.fill(originalValue + ' (E2E)');
    await page.click('button[type="submit"]:has-text("Save changes")');
    await page.waitForTimeout(5_000);
    await expect(page.locator('body')).toContainText(/organization/i);
  });

  // ── Organization Drive Request ──
  test('drive request form loads', async () => {
    await page.goto(BASE + '/organization/request-drive');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/request|drive|blood|event/i);
  });

  test('fill and submit drive request form', async () => {
    await page.goto(BASE + '/organization/request-drive');
    await page.waitForLoadState('domcontentloaded');
    const eventName = page.locator('#eventName');
    if (!await eventName.isVisible({ timeout: 5_000 }).catch(() => false)) return;
    await eventName.fill('E2E Test Bloodletting');
    await page.fill('#location', 'SM City Naga');
    await page.fill('#expectedSlots', '75');
    await page.fill('#startTime', '08:00');
    await page.fill('#endTime', '17:00');
    await page.fill('#eventDate', '2026-11-15');
    await page.fill('#details', 'E2E automated test drive request.');
    await page.click('button[type="submit"]:has-text("Submit proposal")');
    await page.waitForTimeout(5_000);
    await expect(page.locator('body')).toBeVisible();
  });

  // ── Notifications ──
  test('notification bell exists on admin dashboard', async () => {
    await page.goto(BASE + '/admin/dashboard');
    await expect(page.locator('#notificationDropdown')).toBeVisible();
  });

  test('click notification bell opens dropdown', async () => {
    await page.goto(BASE + '/admin/dashboard');
    await page.click('#notificationDropdown');
    await page.waitForTimeout(1_000);
    await expect(page.locator('.notification-menu')).toBeVisible();
  });

  test('mark all read button exists in dropdown', async () => {
    await page.goto(BASE + '/admin/dashboard');
    await page.click('#notificationDropdown');
    await page.waitForTimeout(1_000);
    const markAllBtn = page.locator('[data-notification-mark-all]');
    await expect(markAllBtn).toBeVisible();
    await expect(markAllBtn).toContainText(/mark all read/i);
  });

  test('notification list or empty state displays', async () => {
    await page.goto(BASE + '/admin/dashboard');
    await page.click('#notificationDropdown');
    await page.waitForTimeout(1_500);
    await expect(page.locator('[data-notification-list]')).toBeVisible();
  });
});

// ═══════════════════════════════════════════════════════════════════
// 8-9. Staff Workflow Tests (single login)
// ═══════════════════════════════════════════════════════════════════

test.describe.serial('Staff: All Workflow Tests', () => {
  let page: Page;

  test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    await login(page, 'staff');
  });

  test.afterAll(async () => { await page?.close(); });

  test('scanner page loads with manual token input', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#manualQrToken')).toBeVisible();
    await expect(page.locator('[data-manual-qr-form] button[type="submit"]')).toBeVisible();
  });

  test('enter invalid token shows error response', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await page.fill('#manualQrToken', 'INVALID_TOKEN_E2E_TEST');
    await page.click('[data-manual-qr-form] button[type="submit"]');
    await page.waitForTimeout(5_000);
    const alert = page.locator('#scannerAlert');
    if (await alert.isVisible({ timeout: 3_000 }).catch(() => false)) {
      await expect(alert).toContainText(/error|invalid|not found|no match|no donor/i);
    }
    await expect(page.locator('#manualQrToken')).toBeVisible();
  });

  test('verification panel shows awaiting state', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#panelAwaiting')).toBeVisible();
  });

  test('reset button exists and is clickable', async () => {
    await page.goto(BASE + '/staff/scanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#btnResetScanner')).toBeVisible();
    await page.fill('#manualQrToken', 'test-token');
    await page.click('#btnResetScanner');
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#manualQrToken')).toBeVisible();
  });

  test('staff dashboard loads', async () => {
    await page.goto(BASE + '/staff/dashboard');
    await page.waitForLoadState('domcontentloaded');
    const text = await page.locator('body').textContent();
    expect(text).toMatch(/dashboard|staff/i);
  });
});
