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
//  7. Reference Demo SPA (plan-build-demoSPA.md): live filtering, create
//     validation/success, toggle, detail edit, priority slider survival,
//     settings theme signal and classic-HTTP task forms without JS.
//  8. Upgrade v2 Fase 2: catch-all + nested docs layout persistence,
//     intercepted GET form, data-stardato-loading and X-Stardato-Redirect;
//     PUT/PATCH/DELETE are accepted methods (405 now only for HEAD).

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

test.describe('Reference Demo SPA (TaskBoard)', () => {
  test('dashboard metrics link to /tasks without destroying the shell', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByText('Actividad reciente')).toBeVisible();
    await expect(page.getByText('Tareas totales')).toBeVisible();

    const bootTime = await page.locator('#layout-boot-time').textContent();
    await page.getByRole('link', { name: 'Abrir tablero de tareas' }).click();
    await expect(page).toHaveURL(/\/tasks$/);
    await expect(page).toHaveTitle(/Tareas/);
    await expect(page.locator('#task-list')).toContainText('Preparar el informe semanal');
    expect(await page.locator('#layout-boot-time').textContent()).toBe(bootTime);
  });

  test('live search and status filters patch only the task list', async ({ page }) => {
    await page.goto('/tasks');

    await page.getByPlaceholder('Buscar tareas…').fill('informe');
    await expect(page.locator('#task-list')).toContainText('Preparar el informe semanal');
    await expect(page.locator('#task-list')).not.toContainText('Corregir el enlace de Acerca');
    await expect(page.locator('[data-text="$taskShown"]')).toHaveText('1');

    await page.getByPlaceholder('Buscar tareas…').fill('');
    await page.getByRole('button', { name: 'Completadas', exact: true }).click();
    await expect(page.locator('#task-list')).toContainText('Revisar la navegación SPA');
    await expect(page.locator('#task-list')).not.toContainText('Preparar el informe semanal');

    await page.getByRole('button', { name: 'Pendientes', exact: true }).click();
    await expect(page.locator('#task-list')).toContainText('Preparar el informe semanal');
    await expect(page.locator('#task-list')).not.toContainText('Revisar la navegación SPA');
  });

  test('create validation keeps typed input; success patches list and slider survives', async ({ page }) => {
    await page.goto('/tasks');

    // Validation error patches only the error block (SSE), typed notes survive.
    await page.getByPlaceholder('Notas opcionales').fill('borrador e2e');
    await page.getByRole('button', { name: 'Crear tarea' }).click();
    await expect(page.locator('#task-create-errors')).toContainText('El título de la tarea es obligatorio.');
    await expect(page.getByPlaceholder('Notas opcionales')).toHaveValue('borrador e2e');

    // Priority slider: props-down value, events-up, survives a list patch.
    const slider = page.locator('stardato-priority-slider input[type="range"]').first();
    await slider.evaluate((el) => {
      el.value = '4';
      el.dispatchEvent(new Event('input', { bubbles: true }));
    });
    await expect(page.locator('stardato-priority-slider output').first()).toContainText('Alta (4)');

    await page.getByPlaceholder('Buscar tareas…').fill('informe');
    await expect(page.locator('#task-list')).toContainText('Preparar el informe semanal');
    await expect(slider).toHaveValue('4');
    await page.getByPlaceholder('Buscar tareas…').fill('');

    const title = `Tarea E2E ${Date.now()}`;
    await page.getByPlaceholder('Título de la tarea').fill(title);
    await page.getByRole('button', { name: 'Crear tarea' }).click();
    await expect(page.locator('#task-list')).toContainText(title);
    await expect(page.getByPlaceholder('Título de la tarea')).toHaveValue('');
    await expect(slider).toHaveValue('4');
  });

  test('toggle flips status in place and detail edit updates title, notes and priority', async ({ page }) => {
    await page.goto('/tasks');

    const item = page.locator('.task-item', { hasText: 'Preparar el informe semanal' });
    await item.getByRole('button', { name: 'Completar' }).click();
    await expect(item).toContainText('Completada');

    await item.getByRole('link', { name: 'Preparar el informe semanal' }).click();
    await expect(page).toHaveURL(/\/tasks\/1$/);
    await expect(page).toHaveTitle(/Tarea #1/);

    await page.locator('#task-detail textarea').fill('Notas editadas en el detalle');
    const slider = page.locator('#task-detail stardato-priority-slider input[type="range"]');
    await slider.evaluate((el) => {
      el.value = '5';
      el.dispatchEvent(new Event('input', { bubbles: true }));
    });
    await expect(page.locator('#task-detail stardato-priority-slider output')).toContainText('Alta (5)');

    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page.locator('#task-detail')).toContainText('Prioridad Alta (5)');
    await expect(page.locator('#task-detail')).toContainText('Completada');
    await expect(page.locator('#task-detail textarea')).toHaveValue('Notas editadas en el detalle');
  });

  test('demo flows produce zero console/page errors', async ({ page }) => {
    const errors = [];
    page.on('console', (msg) => {
      if (msg.type() === 'error') errors.push(msg.text());
    });
    page.on('pageerror', (err) => errors.push(err.message));

    await page.goto('/');
    await page.getByRole('button', { name: /Consultar al servidor/ }).click();
    await expect(page.locator('#server-output')).toContainText('Respuesta SSE desde PHP');

    await page.getByRole('link', { name: 'Tareas', exact: true }).click();
    await expect(page).toHaveURL(/\/tasks$/);
    await page.getByPlaceholder('Buscar tareas…').fill('informe');
    await expect(page.locator('#task-list')).toContainText('Preparar el informe semanal');

    await page.locator('.task-item', { hasText: 'Corregir el enlace de Acerca' }).getByRole('link').first().click();
    await expect(page).toHaveURL(/\/tasks\/6$/);
    await expect(page.locator('#task-detail')).toBeVisible();

    expect(errors).toEqual([]);
  });

  test('settings theme signal applies to the persistent document', async ({ page }) => {
    await page.goto('/settings');
    await page.getByRole('button', { name: 'Tema oscuro' }).click();
    await expect(page.locator('[data-text="$theme"]')).toHaveText('oscuro');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'oscuro');
  });

  test('web component hydrates its initial state from the JSON bridge', async ({ page }) => {
    await page.goto('/');
    const pad = page.locator('stardato-pad');
    const seeded = await pad.evaluate((el) => el.shadowRoot.querySelector('#wc-input')?.value);
    expect(seeded).toBe('Nota semilla desde PHP (JSON)');
  });
});

test.describe('Upgrade v2 Fase 2', () => {
  test('catch-all docs route renders deep slugs inside the nested layout; shell persists', async ({ page }) => {
    await page.goto('/');
    await page.evaluate(() => {
      window.__stardatoAppNode = document.getElementById('stardato-app');
    });

    await page.getByRole('link', { name: 'Docs', exact: true }).click();
    await expect(page).toHaveURL(/\/docs\/getting-started$/);
    await expect(page).toHaveTitle(/Docs: getting-started/);
    await expect(page.locator('[data-docs-layout]')).toBeVisible();
    await expect(page.locator('[data-docs-layout]')).toContainText('getting-started');

    await page.getByRole('link', { name: 'Referencia de API' }).click();
    await expect(page).toHaveURL(/\/docs\/api-reference$/);
    await expect(page.locator('[data-docs-layout]')).toContainText('api-reference');

    const sameNode = await page.evaluate(() => window.__stardatoAppNode === document.getElementById('stardato-app'));
    expect(sameNode).toBe(true);
  });

  test('deep catch-all URLs load directly as full documents', async ({ page }) => {
    await page.goto('/docs/guia/instalacion/linux');
    await expect(page).toHaveTitle(/Docs: guia\/instalacion\/linux/);
    await expect(page.locator('[data-docs-layout]')).toContainText('guia/instalacion/linux');
    await expect(page.locator('#stardato-app')).toBeVisible();
  });

  test('GET form submission is intercepted as SPA navigation', async ({ page }) => {
    await page.goto('/tasks');
    await page.evaluate(() => {
      window.__stardatoAppNode = document.getElementById('stardato-app');
    });

    await page.getByPlaceholder('Buscar tareas…').fill('informe');
    await page.getByRole('button', { name: 'Filtrar', exact: true }).click();

    await expect(page).toHaveURL(/\/tasks\?q=informe/);
    await expect(page.locator('#task-list')).toContainText('Preparar el informe semanal');
    const sameNode = await page.evaluate(() => window.__stardatoAppNode === document.getElementById('stardato-app'));
    expect(sameNode).toBe(true);
  });

  test('exposes data-stardato-loading while a navigation fetch is in flight', async ({ page }) => {
    await page.goto('/');
    await page.route('**/about', async (route) => {
      await new Promise((resolve) => setTimeout(resolve, 500));
      await route.continue();
    });

    await page.getByRole('link', { name: 'Acerca', exact: true }).click();
    await expect(page.locator('html')).toHaveAttribute('data-stardato-loading', 'true');
    await expect(page).toHaveURL(/\/about$/);
    await expect(page.locator('html')).not.toHaveAttribute('data-stardato-loading', 'true');
  });

  test('follows X-Stardato-Redirect from a navigation response', async ({ page }) => {
    await page.goto('/');
    await page.route('**/about', async (route) => {
      if (route.request().headers()['x-stardato-navigation'] === '1') {
        await route.fulfill({
          status: 200,
          headers: { 'Content-Type': 'text/event-stream', 'X-Stardato-Redirect': '/products' },
          body: '',
        });
        return;
      }
      await route.continue();
    });

    await page.getByRole('link', { name: 'Acerca', exact: true }).click();
    await expect(page).toHaveURL(/\/products$/);
    await expect(page).toHaveTitle(/Productos/);
    await expect(page.getByText('Productos (File-Based Routing)')).toBeVisible();
  });
});

test.describe('Upgrade v2 Fase 3', () => {
  test('streaming SSR patches deferred regions progressively without console errors', async ({ page }) => {
    const errors = [];
    page.on('console', (msg) => {
      if (msg.type() === 'error') errors.push(msg.text());
    });
    page.on('pageerror', (err) => errors.push(err.message));

    await page.goto('/');
    // Synthetic click without a preceding hover: a real hover would
    // prefetch (and thus pre-resolve) the whole deferred stream.
    await page.evaluate(() => {
      document.querySelector('a[href$="/streaming"]')?.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
    });

    // Shell arrives immediately with the slow region still pending
    // (producers run sequentially: fast ~300 ms, then slow ~900 ms).
    await expect(page.getByText('Streaming SSR (Suspense-like)')).toBeVisible();
    await expect(page.locator('#stream-slow')).toContainText('Resolviendo bloque lento');

    // Regions then patch in progressively over the same SSE stream.
    await expect(page.locator('#stream-fast')).toContainText('Bloque rápido resuelto');
    await expect(page.locator('#stream-slow')).toContainText('Bloque lento resuelto');

    expect(errors).toEqual([]);
  });

  test('direct load of the streaming page resolves regions without fallbacks', async ({ page }) => {
    await page.goto('/streaming');
    await expect(page.locator('#stream-fast')).toContainText('Bloque rápido resuelto');
    await expect(page.locator('#stream-slow')).toContainText('Bloque lento resuelto');
    await expect(page.locator('body')).not.toContainText('Resolviendo bloque');
  });

  test('hover prefetches the link target and click reuses the cache', async ({ page }) => {
    let aboutFetches = 0;
    page.on('request', (req) => {
      if (req.url().endsWith('/about') && req.headers()['x-stardato-navigation']) {
        aboutFetches++;
      }
    });

    await page.goto('/');
    await page.getByRole('link', { name: 'Acerca', exact: true }).hover();
    await expect.poll(() => aboutFetches).toBeGreaterThan(0);

    await page.getByRole('link', { name: 'Acerca', exact: true }).click();
    await expect(page).toHaveURL(/\/about$/);
    await expect(page.getByText('Acerca de Stardato')).toBeVisible();
    expect(aboutFetches).toBe(1);
  });

  test('task list and detail share the same view-transition-name', async ({ page }) => {
    await page.goto('/tasks');

    const item = page.locator('.task-item[style="view-transition-name: task-1"]');
    await expect(item).toBeVisible();

    await item.getByRole('link', { name: 'Preparar el informe semanal' }).click();
    await expect(page).toHaveURL(/\/tasks\/1$/);
    await expect(page.locator('#task-detail[style="view-transition-name: task-1"]')).toBeVisible();
  });
});

test.describe('Upgrade v2 Fase 5', () => {
  test('mutations without a valid Origin are rejected with 403; same-origin passes', async ({ page }) => {
    const blocked = await page.request.post('/tasks', {
      form: { action: 'create', title: 'Mutación bloqueada', notes: '', priority: '3' },
      headers: { Origin: 'https://evil.example' },
    });
    expect(blocked.status()).toBe(403);

    const allowed = await page.request.post('/tasks', {
      form: { action: 'create', title: 'Mutación permitida', notes: '', priority: '3' },
      headers: { Origin: 'http://127.0.0.1:8765' },
      maxRedirects: 0,
    });
    expect(allowed.status()).toBe(303);
    expect(allowed.headers()['location']).toContain('/tasks');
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

  test('tasks filtering and creation work as classic HTTP forms', async ({ page }) => {
    const title = `Tarea sin JS ${Date.now()}`;

    // Independent of test order: earlier scenarios complete task #1, so
    // filter by a task that stays pending for the whole run.
    await page.goto('/tasks?q=accesibilidad&status=pending');
    await expect(page.locator('#task-list')).toContainText('Revisar la accesibilidad del tablero');
    await expect(page.locator('#task-list')).not.toContainText('Revisar la navegación SPA');

    await page.getByPlaceholder('Título de la tarea').fill(title);
    await page.locator('stardato-priority-slider input[type="range"]').evaluate((el) => {
      el.value = '2';
    });
    await page.getByRole('button', { name: 'Crear tarea' }).click();
    await expect(page).toHaveURL(/\/tasks$/);
    await expect(page.locator('#task-list')).toContainText(title);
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
    const full = await page.request.head('/about');
    expect(full.status()).toBe(405);
    expect(full.headers()['allow']).toBe('GET, POST, PUT, PATCH, DELETE');

    // OPTIONS (not HEAD) so the SSE body is not stripped by HTTP semantics.
    const spa = await page.request.fetch('/about', {
      method: 'OPTIONS',
      headers: { 'X-Stardato-Navigation': '1' },
    });
    expect(spa.status()).toBe(405);
    expect(spa.headers()['allow']).toBe('GET, POST, PUT, PATCH, DELETE');
    expect(decodeURIComponent(spa.headers()['x-stardato-title'] ?? '')).toContain('Error 405');
    expect(await spa.text()).toContain('event: datastar-patch-elements');

    // Fase 2: PUT/PATCH/DELETE are supported methods on existing routes.
    // Fase 5: mutations must carry a same-origin Origin header.
    const put = await page.request.put('/about', {
      headers: { Origin: 'http://127.0.0.1:8765' },
    });
    expect(put.status()).toBe(200);
    const del = await page.request.delete('/about', {
      headers: { 'X-Stardato-Navigation': '1', Origin: 'http://127.0.0.1:8765' },
    });
    expect(del.status()).toBe(200);
    expect(await del.text()).toContain('Acerca de Stardato');
  });
});
