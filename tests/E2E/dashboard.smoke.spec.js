const { test, expect } = require('@playwright/test');

/**
 * Prueba técnica mínima de Playwright.
 *
 * Verifica que Chromium abre el Dashboard servido por el entorno de pruebas
 * (127.0.0.1:8899 con consultorio_medico_test) y que responde correctamente.
 * No crea, edita ni elimina registros.
 */
test.describe('Dashboard - smoke técnico E2E', () => {
  test('abre Chromium y carga el panel de control en el entorno de pruebas', async ({ page, baseURL }) => {
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });

    expect(response, 'La navegación al Dashboard debe devolver una respuesta HTTP').not.toBeNull();
    expect(response.status()).toBe(200);
    expect(response.ok()).toBeTruthy();

    // Debe haberse cargado el servidor de pruebas, nunca Apache/producción.
    const requestedUrl = new URL(response.url());
    const expectedBaseUrl = new URL(baseURL);

    expect(requestedUrl.origin).toBe(expectedBaseUrl.origin);
    expect(requestedUrl.hostname).toBe('127.0.0.1');
    expect(requestedUrl.port).toBe(expectedBaseUrl.port);

    // Título y encabezado principal del Dashboard.
    await expect(page).toHaveTitle(/^Panel de control \| /);
    await expect(
      page.getByRole('heading', { level: 1, name: 'Panel de control' })
    ).toBeVisible();

    // La tarjeta de base de datos debe confirmar el entorno aislado de pruebas.
    const dbCard = page.locator('#db-status-card');

    await expect(page.locator('#db-status-badge')).toHaveText('Conectado');
    await expect(dbCard).toContainText('Estado de la conexión a MySQL');

    const dbName = await dbCard
      .locator('span', { hasText: 'Base de datos:' })
      .locator('strong')
      .textContent();

    expect(dbName?.trim()).toBe('consultorio_medico_test');
  });
});
