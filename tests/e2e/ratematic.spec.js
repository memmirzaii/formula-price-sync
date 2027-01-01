const { test, expect } = require('@playwright/test');

const USER = process.env.RATEMATIC_ADMIN_USER || 'admin';
const PASS = process.env.RATEMATIC_ADMIN_PASS || 'password';
const SIMPLE_TITLE = process.env.RATEMATIC_SIMPLE_TITLE || 'RateMatic E2E Simple Gold';
const VARIABLE_TITLE = process.env.RATEMATIC_VARIABLE_TITLE || 'RateMatic E2E Variable Gold';

async function navigate(page, url) {
  await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 60_000 });
}

async function login(page) {
  await navigate(page, '/wp-admin/');
  if (page.url().includes('wp-login.php')) {
    await page.locator('#user_login').fill(USER);
    await page.locator('#user_pass').fill(PASS);
    await page.locator('#wp-submit').click();
  }
  await expect(page).toHaveURL(/wp-admin/);
}

async function rowForProduct(page, title) {
  await navigate(page, '/wp-admin/edit.php?post_type=product');
  const row = page.locator('#the-list tr').filter({ hasText: title }).first();
  await expect(row).toBeVisible();
  return row;
}

async function storefrontPrice(page, url) {
  const target = new URL(url, page.url());
  target.searchParams.set('ratematic_e2e', String(Date.now()));
  const response = await page.request.get(target.href, { timeout: 45_000 });
  expect(response.ok(), `Storefront request failed with HTTP ${response.status()}`).toBeTruthy();
  const html = await response.text();
  const price = html.match(/<span\b[^>]*class="[^"]*\bwoocommerce-Price-amount\b[^"]*"[^>]*>\s*<bdi>([\s\S]*?)<\/bdi>/i);
  expect(price, 'Rendered storefront HTML did not contain a WooCommerce product price').not.toBeNull();
  return price[1].replace(/<[^>]*>/g, '').replace(/&[^;]+;/g, '').replace(/[^0-9]/g, '');
}

async function syncAll(page) {
  await navigate(page, '/wp-admin/admin.php?page=fps-bulk');
  await page.locator('#fps-bulk-sync-btn').click();
  await expect(page.locator('body')).toContainText(/همگام‌سازی آغاز شد/);
}

async function waitForPriceChange(page, url, before) {
  const deadline = Date.now() + 90_000;
  let latest = before;
  while (Date.now() < deadline) {
    latest = await storefrontPrice(page, url);
    if (latest && latest !== before) {
      return latest;
    }
    await page.waitForTimeout(1500);
  }
  throw new Error(`Frontend price did not change after sync (before=${before}, latest=${latest}).`);
}

test('Quick Edit then real sync updates a simple WooCommerce product on the storefront', async ({ page }) => {
  await login(page);
  const row = await rowForProduct(page, SIMPLE_TITLE);
  const productRowId = await row.getAttribute('id');
  const productId = productRowId.replace('post-', '');
  const productUrl = process.env.RATEMATIC_SIMPLE_URL || `/?post_type=product&p=${productId}`;
  const before = await storefrontPrice(page, productUrl);
  const editRow = await rowForProduct(page, SIMPLE_TITLE);
  await editRow.hover();
  const quickEditButton = editRow.locator('button.editinline');
  await quickEditButton.focus();
  await quickEditButton.press('Enter');

  const quickEdit = page.locator('#the-list tr.inline-edit-row').last();
  await expect(quickEdit).toBeVisible();
  await quickEdit.locator('select[name="_fps_qe[_fps_source_type]"]').selectOption('gold_24k');
  await quickEdit.locator('input[name="_fps_qe[_fps_base_foreign_price]"]').fill('3');
  await quickEdit.locator('input[name="_fps_qe[_fps_enable]"]').check();
  await quickEdit.locator('input[name="_fps_qe[_fps_price_locked]"]').uncheck();
  await quickEdit.locator('.inline-edit-save .button-primary').click();
  await expect(editRow.locator('a.row-title')).toBeVisible();

  await syncAll(page);
  const after = await waitForPriceChange(page, productUrl, before);
  expect(Number(after)).toBeGreaterThan(0);
});

test('editing a WooCommerce variation then real sync updates its purchasable storefront price', async ({ page }) => {
  await login(page);
  const productList = await rowForProduct(page, VARIABLE_TITLE);
  const editUrl = await productList.locator('a.row-title').getAttribute('href');
  expect(editUrl).toBeTruthy();
  const productId = new URL(editUrl, page.url()).searchParams.get('post');
  expect(productId).toBeTruthy();

  const productUrl = process.env.RATEMATIC_VARIABLE_URL || `/?post_type=product&p=${productId}`;
  const before = await storefrontPrice(page, productUrl);
  await navigate(page, `/wp-admin/post.php?post=${productId}&action=edit`);
  await page.locator('a[href="#variable_product_options"]').click();
  await page.locator('a.edit_variation').first().click();
  await page.locator('[name="_fps_base_foreign_price[0]"]').fill('3');
  await page.locator('[name="_fps_enable[0]"]').check();
  await page.locator('[name="_fps_price_locked[0]"]').uncheck();
  const variationSaveResponse = page.waitForResponse((response) => {
    const postData = response.request().postData() || '';
    return response.url().includes('/wp-admin/admin-ajax.php') && postData.includes('action=woocommerce_save_variations');
  });
  await page.locator('button.save-variation-changes').click();
  expect((await variationSaveResponse).ok()).toBeTruthy();
  await navigate(page, `/wp-admin/post.php?post=${productId}&action=edit`);
  await page.locator('a[href="#variable_product_options"]').click();
  await page.locator('a.edit_variation').first().click();
  await expect(page.locator('[name="_fps_base_foreign_price[0]"]')).toHaveValue('3');
  await expect(page.locator('[name="_fps_enable[0]"]')).toBeChecked();
  await expect(page.locator('[name="_fps_price_locked[0]"]')).not.toBeChecked();

  await syncAll(page);
  const after = await waitForPriceChange(page, productUrl, before);
  expect(Number(after)).toBeGreaterThan(0);
});

test('installs and activates the release ZIP on a clean WordPress site', async ({ page }) => {
  const archive = process.env.RATEMATIC_RELEASE_ZIP;
  test.skip(!archive, 'RATEMATIC_RELEASE_ZIP must point to a freshly built archive.');

  await login(page);
  await navigate(page, '/wp-admin/plugin-install.php?tab=upload');
  const zipInput = page.locator('#pluginzip');
  await expect(zipInput).toBeVisible();
  await zipInput.setInputFiles(archive);
  await page.locator('#install-plugin-submit').click();

  const activateLink = page.getByRole('link', { name: 'Activate Plugin' });
  await expect(activateLink).toBeVisible({ timeout: 120_000 });
  await activateLink.click();
  await navigate(page, '/wp-admin/plugins.php');
  const pluginRow = page.locator('#the-list tr').filter({ hasText: 'Formula Price Sync' }).first();
  await expect(pluginRow).toBeVisible();
  await expect(pluginRow).toContainText('Deactivate');
});

test('Elementor editor registers all five RateMatic widgets on an existing published page', async ({ page }) => {
  await login(page);
  await navigate(page, '/wp-admin/edit.php?post_type=page');
  let pageRow = page.locator('#the-list tr').filter({ hasText: 'RateMatic Widgets E2E' }).first();
  if (!(await pageRow.count())) {
    pageRow = page.locator('#the-list tr').filter({ hasText: 'Sample Page' }).first();
  }
  await expect(pageRow).toBeVisible();
  const editUrl = await pageRow.locator('a.row-title').getAttribute('href');
  const pageId = new URL(editUrl, page.url()).searchParams.get('post');
  expect(pageId).toBeTruthy();
  await navigate(page, `/wp-admin/post.php?post=${pageId}&action=elementor`);
  await page.getByRole('button', { name: 'Add Element' }).click();

  const widgetTypes = ['fps-gold', 'fps-coin', 'fps-currency', 'fps-calculator', 'fps-rates-table'];
  for (const type of widgetTypes) {
    await expect(page.locator(`[data-library-element-type="${type}"]`).first()).toBeAttached({ timeout: 30_000 });
  }
});
