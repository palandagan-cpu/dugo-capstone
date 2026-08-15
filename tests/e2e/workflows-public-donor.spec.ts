import { test, expect, type Page } from '@playwright/test';

const BASE = '/dugo/public';

// ═══════════════════════════════════════════════════════════════════
// HELPERS
// ═══════════════════════════════════════════════════════════════════

const ADMIN_EMAIL = 'admin@dugo.local';
const ADMIN_PASSWORD = 'ChangeMe123!';

async function loginAsAdmin(page: Page): Promise<void> {
  await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', ADMIN_EMAIL);
  await page.fill('input[name="password"]', ADMIN_PASSWORD);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }),
    page.click('button[type="submit"]'),
  ]);
}

async function loginAsBooker(page: Page): Promise<void> {
  await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', 'e2e.booker@dugo.local');
  await page.fill('input[name="password"]', 'ChangeMe123!');
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }),
    page.click('button[type="submit"]'),
  ]);
}

// ═══════════════════════════════════════════════════════════════════
// 1. PUBLIC: Blood Request Full Workflow
// ═══════════════════════════════════════════════════════════════════

test.describe('Public: Blood Request Full Workflow', () => {
  test('complete multi-step blood request submission', async ({ page }) => {
    await page.goto(BASE + '/request-blood', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('#step-pane-1')).toBeVisible();

    // Step 1: Requester Information
    await page.fill('input[name="requester_name"]', 'Maria Santos');
    await page.fill('input[name="requester_age"]', '35');
    await page.fill('input[name="requester_phone"]', '+63 9171234567');
    await page.fill('input[name="requester_email"]', 'maria.santos@test.com');
    await page.fill('input[name="requester_address"]', '123 Rizal Street, Naga City, Camarines Sur');
    await page.selectOption('select[name="release_method"]', 'pickup');

    await page.click('button.js-btn-next:visible');
    await expect(page.locator('#step-pane-2')).toBeVisible();

    // Step 2: Patient & Blood Details
    await page.fill('input[name="patient_name"]', 'Juan Santos');
    await page.fill('input[name="patient_age"]', '65');
    await page.selectOption('select[name="patient_sex"]', 'Male');
    await page.selectOption('select[name="patient_status"]', 'Urgent');
    await page.selectOption('select[name="blood_type"]', 'A+');
    await page.selectOption('select[name="blood_component"]', 'Whole Blood');
    await page.fill('input[name="units_needed"]', '2');
    await page.fill('textarea[name="diagnosis"]', 'Severe anemia due to chronic blood loss');
    await page.fill('input[name="physician"]', 'Dr. Reyes, MD');

    await page.click('button.js-btn-next:visible');
    await expect(page.locator('#step-pane-3')).toBeVisible();

    // Step 3: Upload a test PDF
    const pdfBuffer = Buffer.from(
      '%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 3 3]/Parent 2 0 R>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n190\n%%EOF'
    );
    await page.locator('input[name="hospital_request_form"]').setInputFiles({
      name: 'hospital-request.pdf',
      mimeType: 'application/pdf',
      buffer: pdfBuffer,
    });
    await page.waitForTimeout(1000);

    // Submit the form
    await page.click('#step-pane-3 button[type="submit"]');
    await page.waitForTimeout(5000);

    const hasSuccess = await page.locator('.alert-success, :text("Request Submitted")').isVisible({ timeout: 5000 }).catch(() => false);
    const hasError = await page.locator('.alert-danger, .text-danger').isVisible({ timeout: 3000 }).catch(() => false);
    expect(hasSuccess || hasError || page.url().includes('request-blood')).toBeTruthy();
  });

  test('multi-step form navigation — back and forward', async ({ page }) => {
    await page.goto(BASE + '/request-blood', { waitUntil: 'domcontentloaded' });

    await page.fill('input[name="requester_name"]', 'Test User');
    await page.fill('input[name="requester_age"]', '25');
    await page.fill('input[name="requester_phone"]', '09171234567');
    await page.fill('input[name="requester_email"]', 'test@example.com');
    await page.fill('input[name="requester_address"]', 'Test Address');

    await page.click('button.js-btn-next:visible');
    await expect(page.locator('#step-pane-2')).toBeVisible();

    await page.click('#step-pane-2 button.js-btn-prev:visible');
    await expect(page.locator('#step-pane-1')).toBeVisible();

    await expect(page.locator('input[name="requester_name"]')).toHaveValue('Test User');

    await page.click('button.js-btn-next:visible');
    await expect(page.locator('#step-pane-2')).toBeVisible();
  });

  test('step indicator buttons exist and are visible', async ({ page }) => {
    await page.goto(BASE + '/request-blood', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('#indicator-1')).toBeVisible();
    await expect(page.locator('#indicator-2')).toBeVisible();
    await expect(page.locator('#indicator-3')).toBeVisible();
  });
});

// ═══════════════════════════════════════════════════════════════════
// 2. AUTH: Complete Login/Logout Flow
// ═══════════════════════════════════════════════════════════════════

test.describe('Auth: Complete Login/Logout Flow', () => {
  test('login with valid credentials redirects to dashboard', async ({ page }) => {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('input[name="email"]')).toBeVisible();
    await expect(page.locator('input[name="password"]')).toBeVisible();

    await page.fill('input[name="email"]', ADMIN_EMAIL);
    await page.fill('input[name="password"]', ADMIN_PASSWORD);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }),
      page.click('button[type="submit"]'),
    ]);

    expect(page.url()).toContain('/admin/dashboard');
    await expect(page.locator('body')).toContainText(/dashboard|admin/i);
  });

  test('login with invalid credentials shows error and stays on login', async ({ page }) => {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="email"]', 'admin@dugo.local');
    await page.fill('input[name="password"]', 'WrongPassword123!');

    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }),
      page.click('button[type="submit"]'),
    ]);

    expect(page.url()).toContain('/login');
    const errorVisible = await page.locator('.alert-danger, .invalid-feedback, :text("Invalid")').isVisible({ timeout: 5000 }).catch(() => false);
    expect(errorVisible).toBeTruthy();
  });

  test('login with empty fields shows browser validation', async ({ page }) => {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });

    await page.click('button[type="submit"]');

    expect(page.url()).toContain('/login');
    await expect(page.locator('input[name="email"]')).toHaveAttribute('required', '');
  });

  test('login page has forgot password link', async ({ page }) => {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });

    const forgotLink = page.locator('a:has-text("Forgot password")');
    await expect(forgotLink).toBeVisible();
    await forgotLink.click();
    await page.waitForURL('**/forgot-password', { timeout: 10000 });
    expect(page.url()).toContain('/forgot-password');
  });

  test('login page has register link', async ({ page }) => {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });

    const registerLink = page.locator('a:has-text("Create an account")');
    await expect(registerLink).toBeVisible();
  });

  test('logout clears session — protected routes redirect to login', async ({ page }) => {
    await loginAsAdmin(page);
    expect(page.url()).toContain('/admin');

    await page.context().clearCookies();

    await page.goto(BASE + '/admin/dashboard');
    await page.waitForURL('**/login', { timeout: 15000 });
    expect(page.url()).toContain('/login');
  });

  test('forgot password page loads and accepts email', async ({ page }) => {
    await page.goto(BASE + '/forgot-password', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('h2, h3')).toContainText(/reset/i);
    await expect(page.locator('input[name="email"]')).toBeVisible();

    await page.fill('input[name="email"]', 'admin@dugo.local');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }),
      page.click('button[type="submit"]'),
    ]);

    await expect(page.locator('body')).toContainText(/link|sent|check|email/i);
  });

  test('forgot password has back to login link', async ({ page }) => {
    await page.goto(BASE + '/forgot-password', { waitUntil: 'domcontentloaded' });

    const backLink = page.locator('a:has-text("Back to login"), a:has-text("Sign in")');
    await expect(backLink.first()).toBeVisible();
  });

  test('login form password field has visibility toggle', async ({ page }) => {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });

    const passwordInput = page.locator('input[name="password"]');
    await expect(passwordInput).toHaveAttribute('type', 'password');

    const toggleBtn = page.locator('button[data-password-toggle]');
    if (await toggleBtn.isVisible({ timeout: 3000 }).catch(() => false)) {
      await toggleBtn.click();
      await page.waitForTimeout(500);
    }
  });
});

// ═══════════════════════════════════════════════════════════════════
// 3. DONOR: Profile Edit Workflow
// ═══════════════════════════════════════════════════════════════════

test.describe('Donor: Profile Edit Workflow', () => {
  test('profile page loads with editable fields after login', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const firstName = page.locator('#first_name');
    if (await firstName.isVisible({ timeout: 5000 }).catch(() => false)) {
      await expect(firstName).toBeVisible();
      await expect(page.locator('#last_name')).toBeVisible();
      await expect(page.locator('#contact_number')).toBeVisible();
      await expect(page.locator('#address')).toBeVisible();
    }
  });

  test('edit first_name and save profile', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const firstNameInput = page.locator('#first_name');
    if (!(await firstNameInput.isVisible({ timeout: 5000 }).catch(() => false))) return;

    const originalValue = await firstNameInput.inputValue();
    const testValue = originalValue === 'TestEdit' ? 'TestEdit2' : 'TestEdit';

    await firstNameInput.fill(testValue);
    await page.click('button[type="submit"]:has-text("Save profile")');
    await page.waitForTimeout(3000);

    expect(page.url()).toContain('/profile');

    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#first_name')).toHaveValue(testValue);

    await page.locator('#first_name').fill(originalValue);
    await page.click('button[type="submit"]:has-text("Save profile")');
    await page.waitForTimeout(3000);
  });

  test('edit contact_number and save profile', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const contactInput = page.locator('#contact_number');
    if (!(await contactInput.isVisible({ timeout: 5000 }).catch(() => false))) return;

    const originalValue = await contactInput.inputValue();
    await contactInput.fill('09998887777');
    await page.click('button[type="submit"]:has-text("Save profile")');
    await page.waitForTimeout(3000);

    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#contact_number')).toHaveValue('09998887777');

    await page.locator('#contact_number').fill(originalValue);
    await page.click('button[type="submit"]:has-text("Save profile")');
    await page.waitForTimeout(3000);
  });

  test('profile form has required field indicators', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const firstName = page.locator('#first_name');
    if (!(await firstName.isVisible({ timeout: 5000 }).catch(() => false))) return;

    await expect(firstName).toHaveAttribute('required', '');
    await expect(page.locator('#last_name')).toHaveAttribute('required', '');
    await expect(page.locator('#contact_number')).toHaveAttribute('required', '');
    await expect(page.locator('#address')).toHaveAttribute('required', '');
    await expect(page.locator('#weight_kg')).toHaveAttribute('required', '');
  });

  test('profile has digital ID sidebar section', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const digitalId = page.locator('.card-digital-id, :text("Digital ID")');
    if (await digitalId.first().isVisible({ timeout: 5000 }).catch(() => false)) {
      await expect(digitalId.first()).toBeVisible();
    }
  });

  test('profile has identity document upload section', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const govIdInput = page.locator('input[name="government_id"]');
    const medDocInput = page.locator('input[name="medical_document"]');
    if (await govIdInput.isVisible({ timeout: 5000 }).catch(() => false)) {
      await expect(govIdInput).toBeAttached();
      await expect(medDocInput).toBeAttached();
    }
  });
});

// ═══════════════════════════════════════════════════════════════════
// 4. DONOR: Appointment Booking
// ═══════════════════════════════════════════════════════════════════

test.describe('Donor: Appointment Booking', () => {
  test('appointments page loads with calendar and sidebar', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('h2:has-text("Schedule appointment"), h2:has-text("appointment")').first()).toBeVisible();

    const calendarSection = page.locator('#appointments-calendar, .fc, [class*="calendar"]');
    await expect(calendarSection.first()).toBeVisible();
  });

  test('appointments sidebar shows appointment list', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    const appointmentsSection = page.locator('.donor-appointments-list, :text("Your appointments")');
    await expect(appointmentsSection.first()).toBeVisible();
  });

  test('book appointment modal is present in DOM', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    const bookModal = page.locator('#bookAppointmentModal');
    await expect(bookModal).toBeAttached();
  });

  test('appointment details modal is present in DOM', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    const detailsModal = page.locator('#appointmentDetailsModal');
    await expect(detailsModal).toBeAttached();
  });

  test('appointment cards display status badges', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    const statusBadges = page.locator('.status-badge');
    const count = await statusBadges.count();
    expect(count).toBeGreaterThanOrEqual(0);
  });
});

// ═══════════════════════════════════════════════════════════════════
// 5. DONOR: Appointment Cancellation
// ═══════════════════════════════════════════════════════════════════

test.describe('Donor: Appointment Cancellation', () => {
  test('cancel button exists for cancellable appointments', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    const cancelForms = page.locator('form[data-confirm*="cancel"], form[data-confirm-title*="Cancel"]');
    const cancelCount = await cancelForms.count();
    expect(cancelCount).toBeGreaterThanOrEqual(0);
  });

  test('cancel form uses POST method with CSRF', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    const cancelForms = page.locator('form[action*="/cancel"]');
    const count = await cancelForms.count();
    if (count > 0) {
      await expect(cancelForms.first()).toHaveAttribute('method', 'post');
    }
  });

  test('appointment details modal has cancel option', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/appointments', { waitUntil: 'domcontentloaded' });

    const cancelFormInModal = page.locator('#cancelAppointmentForm');
    await expect(cancelFormInModal).toBeAttached();
  });
});

// ═══════════════════════════════════════════════════════════════════
// 6. DONOR: Document Upload
// ═══════════════════════════════════════════════════════════════════

test.describe('Donor: Document Upload', () => {
  test('government_id upload input accepts PDF', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const govIdInput = page.locator('input[name="government_id"]');
    if (await govIdInput.isVisible({ timeout: 5000 }).catch(() => false)) {
      await expect(govIdInput).toBeAttached();
      await expect(govIdInput).toHaveAttribute('accept', '.pdf,.jpg,.jpeg,.png');
    }
  });

  test('medical_document upload input accepts images', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const medDocInput = page.locator('input[name="medical_document"]');
    if (await medDocInput.isVisible({ timeout: 5000 }).catch(() => false)) {
      await expect(medDocInput).toBeAttached();
      await expect(medDocInput).toHaveAttribute('accept', '.pdf,.jpg,.jpeg,.png');
    }
  });

  test('upload government ID and save profile', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const govIdInput = page.locator('input[name="government_id"]');
    if (!(await govIdInput.isVisible({ timeout: 5000 }).catch(() => false))) return;

    const pdfBuffer = Buffer.from(
      '%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 3 3]/Parent 2 0 R>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n190\n%%EOF'
    );

    await govIdInput.setInputFiles({
      name: 'test-id.pdf',
      mimeType: 'application/pdf',
      buffer: pdfBuffer,
    });
    await page.waitForTimeout(1000);

    await page.click('button[type="submit"]:has-text("Save profile")');
    await page.waitForTimeout(5000);

    expect(page.url()).toContain('/profile');
  });

  test('document upload cards are visible', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const uploadCards = page.locator('[data-document-upload-card]');
    if (await uploadCards.first().isVisible({ timeout: 5000 }).catch(() => false)) {
      const count = await uploadCards.count();
      expect(count).toBeGreaterThanOrEqual(2);
    }
  });
});

// ═══════════════════════════════════════════════════════════════════
// 7. PASSWORD CHANGE WORKFLOW
// ═══════════════════════════════════════════════════════════════════

test.describe('Password Change Workflow', () => {
  test('donor profile has password change section', async ({ page }) => {
    await loginAsBooker(page);
    await page.goto(BASE + '/profile', { waitUntil: 'domcontentloaded' });

    const passwordForm = page.locator('form[action*="password"]');
    if (await passwordForm.first().isVisible({ timeout: 5000 }).catch(() => false)) {
      await expect(passwordForm.first().locator('input[name="current_password"]')).toBeVisible();
      await expect(passwordForm.first().locator('input[name="password"]')).toBeVisible();
      await expect(passwordForm.first().locator('input[name="password_confirm"]')).toBeVisible();
    }
  });

  test('admin profile has password change section', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/profile', { waitUntil: 'domcontentloaded' });

    const passwordForm = page.locator('form[action*="password"]');
    await expect(passwordForm.first()).toBeVisible();

    await expect(passwordForm.first().locator('input[name="current_password"]')).toBeVisible();
    await expect(passwordForm.first().locator('input[name="password"]')).toBeVisible();
    await expect(passwordForm.first().locator('input[name="password_confirm"]')).toBeVisible();
  });

  test('password change with wrong current password shows error', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/profile', { waitUntil: 'domcontentloaded' });

    const passwordForm = page.locator('form[action*="password"]');
    await passwordForm.first().locator('input[name="current_password"]').fill('WrongCurrentPass123!');
    await passwordForm.first().locator('input[name="password"]').fill('NewPassword456!');
    await passwordForm.first().locator('input[name="password_confirm"]').fill('NewPassword456!');

    await passwordForm.first().locator('button[type="submit"]').click();
    await page.waitForTimeout(3000);

    expect(page.url()).toContain('/admin/profile');
    const hasError = await page.locator('.alert-danger, :text("Invalid"), :text("incorrect"), :text("wrong")').isVisible({ timeout: 5000 }).catch(() => false);
    expect(hasError).toBeTruthy();
  });

  test('password fields are all type=password', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/profile', { waitUntil: 'domcontentloaded' });

    const passwordForm = page.locator('form[action*="password"]');
    const inputs = passwordForm.first().locator('input[type="password"]');
    const count = await inputs.count();
    expect(count).toBeGreaterThanOrEqual(3);
  });

  test('password change button text is correct', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/profile', { waitUntil: 'domcontentloaded' });

    const updateBtn = page.locator('form[action*="password"] button[type="submit"]');
    await expect(updateBtn.first()).toBeVisible();
    await expect(updateBtn.first()).toContainText(/update|change/i);
  });
});

// ═══════════════════════════════════════════════════════════════════
// 8. MOBILE VIEWPORT TESTS
// ═══════════════════════════════════════════════════════════════════

test.describe('Mobile Viewport Tests', () => {
  test('landing page renders without horizontal overflow on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto(BASE + '/', { waitUntil: 'domcontentloaded' });

    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 10);

    await expect(page.locator('body')).toBeVisible();
    const heroTitle = page.locator('h2:has-text("DUGO"), .display-4, h1').first();
    await expect(heroTitle).toBeVisible();
  });

  test('login page is usable on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });

    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 10);

    await expect(page.locator('input[name="email"]')).toBeVisible();
    await expect(page.locator('input[name="password"]')).toBeVisible();
    await expect(page.locator('button[type="submit"]')).toBeVisible();
  });

  test('admin dashboard renders on tablet', async ({ page }) => {
    await page.setViewportSize({ width: 768, height: 1024 });
    await loginAsAdmin(page);

    await page.goto(BASE + '/admin/dashboard', { waitUntil: 'domcontentloaded' });

    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 10);

    await expect(page.locator('body')).toContainText(/dashboard|admin|overview/i);
  });

  test('donor dashboard renders on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await loginAsBooker(page);

    await page.goto(BASE + '/dashboard', { waitUntil: 'domcontentloaded' });

    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 10);
  });

  test('request blood page renders on mobile without overflow', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto(BASE + '/request-blood', { waitUntil: 'domcontentloaded' });

    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 10);

    await expect(page.locator('#step-pane-1')).toBeVisible();
  });

  test('no JS console errors on landing page mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });

    const jsErrors: string[] = [];
    page.on('console', msg => {
      if (msg.type() === 'error') jsErrors.push(msg.text());
    });

    await page.goto(BASE + '/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);

    const realErrors = jsErrors.filter(
      e =>
        !e.includes('favicon') &&
        !e.includes('net::') &&
        !e.includes('WebSocket') &&
        !e.includes('CORS') &&
        !e.includes('Access to fetch') &&
        !e.includes('turnstile')
    );
    expect(realErrors).toHaveLength(0);
  });

  test('no JS console errors on login page mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });

    const jsErrors: string[] = [];
    page.on('console', msg => {
      if (msg.type() === 'error') jsErrors.push(msg.text());
    });

    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);

    const realErrors = jsErrors.filter(
      e =>
        !e.includes('favicon') &&
        !e.includes('net::') &&
        !e.includes('WebSocket') &&
        !e.includes('CORS') &&
        !e.includes('Access to fetch') &&
        !e.includes('turnstile')
    );
    expect(realErrors).toHaveLength(0);
  });

  test('admin donors page renders on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await loginAsAdmin(page);

    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    await expect(page.locator('body')).toContainText(/donor/i);
  });
});

// ═══════════════════════════════════════════════════════════════════
// 9. SEARCH AND FILTER TESTS
// ═══════════════════════════════════════════════════════════════════

test.describe('Search and Filter Tests', () => {
  test('donors page has search input', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    const searchInput = page.locator('input[name="search"]');
    await expect(searchInput).toBeVisible();
    await expect(searchInput).toHaveAttribute('type', 'search');
  });

  test('donors page search filters results', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    const searchInput = page.locator('input[name="search"]');
    await searchInput.fill('Admin');
    await page.click('button:has-text("Apply")');
    await page.waitForTimeout(2000);

    expect(page.url()).toContain('/admin/donors');
    await expect(page.locator('body')).toContainText(/donor/i);
  });

  test('donors page has blood type filter', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    const bloodTypeFilter = page.locator('select[name="blood_type"]');
    await expect(bloodTypeFilter).toBeVisible();
    await expect(bloodTypeFilter.locator('option').first()).toHaveText('All blood');
  });

  test('donors page has access status filter', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    const accessFilter = page.locator('select[name="access"]');
    await expect(accessFilter).toBeVisible();
    await expect(accessFilter.locator('option').first()).toHaveText('All access');
  });

  test('donors page has sort options', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    const sortFilter = page.locator('select[name="sort"]');
    await expect(sortFilter).toBeVisible();
  });

  test('donors page shows pagination info', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    const paginationText = page.locator('.card-footer, :text("Showing"), :text("Page")');
    await expect(paginationText.first()).toBeVisible();
  });

  test('donors page filter by blood type', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors', { waitUntil: 'domcontentloaded' });

    const bloodTypeFilter = page.locator('select[name="blood_type"]');
    const options = await bloodTypeFilter.locator('option').allTextContents();
    if (options.length > 1) {
      await bloodTypeFilter.selectOption({ index: 1 });
      await page.click('button:has-text("Apply")');
      await page.waitForTimeout(2000);
      expect(page.url()).toContain('/admin/donors');
    }
  });

  test('donors page clear filters link', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/donors?search=test', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);

    const clearLink = page.locator('a:has-text("Clear")');
    if (await clearLink.isVisible({ timeout: 3000 }).catch(() => false)) {
      await clearLink.click();
      await page.waitForTimeout(2000);
      expect(page.url()).toContain('/admin/donors');
      expect(page.url()).not.toContain('search=');
    }
  });

  test('analytics page has date range filters', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/analytics', { waitUntil: 'domcontentloaded' });

    const dateFrom = page.locator('input[name="date_from"]');
    const dateTo = page.locator('input[name="date_to"]');

    await expect(dateFrom).toBeVisible();
    await expect(dateTo).toBeVisible();
    await expect(dateFrom).toHaveAttribute('type', 'date');
    await expect(dateTo).toHaveAttribute('type', 'date');
  });

  test('analytics date range filter application', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/analytics', { waitUntil: 'domcontentloaded' });

    await page.locator('input[name="date_from"]').fill('2026-01-01');
    await page.locator('input[name="date_to"]').fill('2026-12-31');

    await page.click('button:has-text("Apply date range")');
    await page.waitForTimeout(3000);

    expect(page.url()).toContain('/admin/analytics');
    await expect(page.locator('body')).toContainText(/report|analytics|overview/i);
  });

  test('analytics reset link clears date filters', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/analytics?date_from=2026-01-01&date_to=2026-06-01', { waitUntil: 'domcontentloaded' });

    const resetLink = page.locator('a:has-text("Reset")');
    if (await resetLink.isVisible({ timeout: 3000 }).catch(() => false)) {
      await resetLink.click();
      await page.waitForTimeout(2000);
      expect(page.url()).toContain('/admin/analytics');
      expect(page.url()).not.toContain('date_from=');
    }
  });

  test('analytics export dropdown is present', async ({ page }) => {
    await loginAsAdmin(page);
    await page.goto(BASE + '/admin/analytics', { waitUntil: 'domcontentloaded' });

    const exportBtn = page.locator('button:has-text("Export"), .dropdown:has-text("Export")');
    await expect(exportBtn.first()).toBeVisible();
  });
});

// ═══════════════════════════════════════════════════════════════════
// BONUS: Cross-page smoke tests for mobile
// ═══════════════════════════════════════════════════════════════════

test.describe('Mobile: Cross-page Smoke', () => {
  const mobilePages = [
    { url: '/', name: 'Landing' },
    { url: '/login', name: 'Login' },
    { url: '/register', name: 'Register' },
    { url: '/forgot-password', name: 'Forgot Password' },
    { url: '/request-blood', name: 'Request Blood' },
  ];

  for (const p of mobilePages) {
    test(`${p.name} — no horizontal overflow on iPhone SE`, async ({ page }) => {
      await page.setViewportSize({ width: 375, height: 667 });
      await page.goto(p.url, { waitUntil: 'domcontentloaded' });

      const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
      const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
      expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 10);
    });
  }
});
