// @ts-check
const { test, expect } = require('@playwright/test');

// Scenario map (rfc-002.md:163-169 mandatory browser scenarios):
//  1. SPA navigation + history + title + layout node persistence
//  2. Scroll restoration on popstate
//  3. SSE patch of elements + signals (Datastar)
//  4. Web Component state survives a Datastar patch; events up consumed
//  5. No-JS fallback (real URLs, full documents)
//  6. Errors 404/405 in full and SPA modes (500 is covered by PHPUnit:
//     ApplicationTest::testInternalServerError*, without shipping a
//     deliberately broken route in production)

test.describe('SPA navigation', () => {
  test('navigates without destroying #stardato-app; back/forward restore URL and title', async ({ page }) => {
    await page.goto('/');
    await expect(page).toHaveTitle(/Inicio/);

    const sameLayoutNode = async () =>
      page.evaluate(() => window.__stardatoAppNode === document.getElementById('stardato-app'));

    await page.evaluate(() => {
      window.__stardatoAppNode = document.getElementById('stardato-app');
    });
    expect(await sameLayoutNode()).toBe(true);

    await page.getByRole('link', { name: 'Acerca', exact: true }).click();
    await expect(page).toHaveURL(/\/about$/);
    await expect(page).toHaveTitle(/Acerca/);
    await expect(page.getByText('Acerca de Stardato')).toBeVisible();
    expect(await sameLayoutNode()).toBe(true);

    await page.goBack();
    await expect(page).toHaveURL(/\/$/);
    await expect(page).toHaveTitle(/Inicio/);
    expect(await sameLayoutNode()).toBe(true);

    await page.goForward();
    await expect(page).toHaveURL(/\/about$/);
    await expect(page).toHaveTitle(/Acerca/);
    expect(await sameLayoutNode()).toBe(true);
  });

  test('restores scroll position on popstate', async ({ page }) => {
    await page.setViewportSize({ width: 800, height: 350 });
    await page.goto('/');
    await expect(page).toHaveTitle(/Inicio/);

    await page.evaluate(() => window.scrollTo(0, 600));
    await page.waitForFunction(() => (history.state?.scrollY ?? 0) > 100);

    await page.evaluate(() => document.querySelector('a[href$="/about"]')?.click());
    await expect(page).toHaveURL(/\/about$/);

    await page.goBack();
    await expect(page).toHaveURL(/\/$/);
    await page.waitForFunction(() => window.scrollY > 100);
  });
});

test.describe('Datastar SSE', () => {
  test('server ping patches elements and signals', async ({ page }) => {
    await page.goto('/');

    await page.getByRole('button', { name: /Consultar al servidor/ }).click();

    await expect(page.locator('#server-output')).toContainText('Respuesta SSE desde PHP');
    await expect(page.locator('#server-output')).toContainText('Nuevo count:');
    await expect(page.locator('[data-text="$count"]')).toHaveText('1');
  });

  test('web component state survives a Datastar patch and pad-change is consumed', async ({ page }) => {
    await page.goto('/');

    const pad = page.locator('stardato-pad');
    await expect(pad).toBeVisible();

    await pad.evaluate((el) => {
      const input = el.shadowRoot.querySelector('#wc-input');
      input.value = 'hola wc';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      el.shadowRoot.querySelector('#wc-btn').click();
    });

    await expect(page.locator('[data-text="$padNote"]')).toHaveText('hola wc');

    await page.getByRole('button', { name: /Consultar al servidor/ }).click();
    await expect(page.locator('#server-output')).toContainText('Respuesta SSE desde PHP');

    const preserved = await pad.evaluate((el) => ({
      count: el.shadowRoot.querySelector('#wc-count')?.textContent,
      note: el.shadowRoot.querySelector('#wc-input')?.value,
    }));
    expect(preserved.count).toBe('1');
    expect(preserved.note).toBe('hola wc');
    await expect(page.locator('[data-text="$padNote"]')).toHaveText('hola wc');
  });
});

test.describe('No-JS fallback', () => {
  test.use({ javaScriptEnabled: false });

  test('direct URLs and links work without JavaScript', async ({ page }) => {
    await page.goto('/about');
    await expect(page.getByText('Acerca de Stardato')).toBeVisible();

    await page.getByRole('link', { name: 'Productos', exact: true }).click();
    await expect(page).toHaveURL(/\/products$/);
    await expect(page.getByText('Productos (File-Based Routing)')).toBeVisible();
  });
});

test.describe('Errors', () => {
  test('404 full document and SPA patch', async ({ page }) => {
    const full = await page.goto('/definitely-missing');
    expect(full?.status()).toBe(404);
    await expect(page.locator('body')).toContainText('404');

    const spa = await page.request.get('/definitely-missing', {
      headers: { 'X-Stardato-Navigation': '1' },
    });
    expect(spa.status()).toBe(404);
    expect(spa.headers()['content-type']).toContain('text/event-stream');
    expect(decodeURIComponent(spa.headers()['x-stardato-title'] ?? '')).toContain('Error 404');
    const body = await spa.text();
    expect(body).toContain('event: datastar-patch-elements');
    expect(body).toContain('404');
    expect(body).not.toContain('<!DOCTYPE html>');
  });

  test('405 with Allow header in full and SPA modes', async ({ page }) => {
    const full = await page.request.put('/about');
    expect(full.status()).toBe(405);
    expect(full.headers()['allow']).toBe('GET, POST');

    const spa = await page.request.delete('/about', {
      headers: { 'X-Stardato-Navigation': '1' },
    });
    expect(spa.status()).toBe(405);
    expect(spa.headers()['allow']).toBe('GET, POST');
    expect(decodeURIComponent(spa.headers()['x-stardato-title'] ?? '')).toContain('Error 405');
    expect(await spa.text()).toContain('event: datastar-patch-elements');
  });
});
