import { test, expect, type Page } from '@playwright/test';

const BASE = '/dugo/public';

const SCREENSHOT_DIR = 'tests/e2e/screenshots';

async function loginOnce(page: Page) {
  await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', 'admin@dugo.local');
  await page.fill('input[name="password"]', 'ChangeMe123!');
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }),
    page.click('button[type="submit"]'),
  ]);
}

async function ss(page: Page, name: string) {
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(500);
  await page.screenshot({ path: `${SCREENSHOT_DIR}/${name}.png`, fullPage: true });
}

async function nav(page: Page, url: string) {
  await page.evaluate((u) => { window.location.href = u; }, BASE + url);
  await page.waitForLoadState('networkidle');
}

const VIEWPORTS = [
  { name: 'desktop-1920', width: 1920, height: 1080 },
  { name: 'desktop-1440', width: 1440, height: 900 },
  { name: 'tablet-768', width: 768, height: 1024 },
  { name: 'mobile-375', width: 375, height: 812 },
];

// PUBLIC PAGES — all viewports
for (const vp of VIEWPORTS) {
  for (const [name, url] of [['public-landing', '/'], ['public-login', '/login'], ['public-register', '/register'], ['public-blood-request', '/request-blood'], ['public-faqs', '/faqs']]) {
    test(`${name} - ${vp.name}`, async ({ page }) => {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto(BASE + url);
      await ss(page, `${name}-${vp.name}`);
    });
  }
}

// ADMIN PAGES — all viewports, navigate via JS to maintain session
const adminPages = [
  ['admin-dashboard', '/admin/dashboard'],
  ['admin-donors', '/admin/donors'],
  ['admin-events', '/admin/events'],
  ['admin-organizations', '/admin/organizations'],
  ['admin-accounts', '/admin/accounts'],
  ['admin-questionnaires', '/admin/questionnaires'],
  ['admin-faqs', '/admin/faqs'],
  ['admin-analytics', '/admin/analytics'],
  ['admin-inventory', '/admin/inventory'],
  ['admin-donations', '/admin/donations'],
  ['admin-recipients', '/admin/recipients'],
  ['admin-reviews', '/admin/appointment-reviews'],
  ['admin-profile', '/admin/profile'],
];

for (const vp of VIEWPORTS) {
  for (const [name, url] of adminPages) {
    test(`${name} - ${vp.name}`, async ({ page }) => {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await loginOnce(page);
      await nav(page, url);
      await ss(page, `${name}-${vp.name}`);
    });
  }
}
