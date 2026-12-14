const { test, expect } = require('@playwright/test');

const STATUS_URL_PATTERN = /\/index\.php\?url=home\/status$/;

async function openDashboard(page, baseURL) {
  const response = await page.goto('/', { waitUntil: 'domcontentloaded' });

  expect(response, 'El Dashboard debe devolver una respuesta HTTP').not.toBeNull();
  expect(response.status()).toBe(200);
  await expect(page).toHaveURL(`${baseURL}/`);
  await expect(
    page.getByRole('heading', { level: 1, name: 'Panel de control', exact: true })
  ).toBeVisible();
}

test.describe('Escenario 4 - Botón de conexión exitoso', () => {
  test('el botón #btn-test-db consulta el estado real y muestra conexión, versión y base de pruebas', async ({ page, request, baseURL }) => {
    const statusResponse = await request.get('/index.php?url=home/status');
    expect(statusResponse.status()).toBe(200);

    const statusPayload = await statusResponse.json();
    expect(statusPayload.database.connected).toBe(true);
    expect(statusPayload.database.database).toBe('consultorio_medico_test');
    expect(statusPayload.database.server_version).toBeTruthy();

    await openDashboard(page, baseURL);

    const button = page.locator('#btn-test-db');
    const badge = page.locator('#db-status-badge');
    const version = page.locator('#db-server-version');
    const databaseValue = page
      .locator('#db-status-card span', { hasText: 'Base de datos:' })
      .locator('strong');

    await expect(button).toBeEnabled();
    await expect(databaseValue).toHaveText('consultorio_medico_test');

    // Retiene la respuesta real el tiempo necesario para verificar el estado
    // intermedio ("Comprobando...") sin usar esperas artificiales.
    let releaseResponse;
    const responseGate = new Promise((resolve) => {
      releaseResponse = resolve;
    });

    await page.route(STATUS_URL_PATTERN, async (route) => {
      const response = await route.fetch();
      await responseGate;
      await route.fulfill({ response });
    });

    const requestPromise = page.waitForRequest((request) => STATUS_URL_PATTERN.test(request.url()));
    await button.click();
    await requestPromise;

    await expect(button).toBeDisabled();
    await expect(button).toHaveText('Comprobando...');
    await expect(badge).toHaveText('Comprobando...');
    await expect(badge).toHaveClass(/text-bg-warning/);

    releaseResponse();

    await expect(badge).toHaveText('Conectado');
    await expect(badge).toHaveClass(/text-bg-success/);
    await expect(button).toBeEnabled();
    await expect(button).toHaveText('Probar conexión nuevamente');
    await expect(version).toHaveText(String(statusPayload.database.server_version));
    await expect(databaseValue).toHaveText('consultorio_medico_test');
    await expect(page.locator('#db-error-container')).toBeEmpty();
  });
});

test.describe('Escenario 5 - Error simulado de conexión', () => {
  test('muestra Sin conexión, el mensaje de error y vuelve a habilitar el botón', async ({ page, baseURL }) => {
    await openDashboard(page, baseURL);

    const button = page.locator('#btn-test-db');
    const badge = page.locator('#db-status-badge');
    const errorContainer = page.locator('#db-error-container');
    const errorAlert = errorContainer.locator('.alert.alert-danger');
    const errorMessage = page.locator('#db-error-message');

    await expect(badge).toHaveText('Conectado');
    await expect(button).toBeEnabled();

    const simulatedError = {
      app: 'Sistema de Gestión de Citas Médicas',
      version: '1.0.0',
      environment: 'development',
      php_version: '8.0.30',
      timestamp: new Date().toISOString(),
      database: {
        connected: false,
        driver: 'mysql',
        host: '127.0.0.1',
        port: 3306,
        database: 'consultorio_medico_test',
        charset: 'utf8mb4',
        server_version: null,
        error: 'Error simulado de conexión para pruebas E2E.',
      },
    };

    await page.route(STATUS_URL_PATTERN, async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json; charset=utf-8',
        body: JSON.stringify(simulatedError),
      });
    });

    const requestPromise = page.waitForRequest((request) => STATUS_URL_PATTERN.test(request.url()));
    await button.click();
    await requestPromise;

    await expect(badge).toHaveText('Sin conexión');
    await expect(badge).toHaveClass(/text-bg-danger/);
    await expect(errorAlert).toBeVisible();
    await expect(errorAlert).toContainText('Error de conexión:');
    await expect(errorMessage).toHaveText('Error simulado de conexión para pruebas E2E.');
    await expect(button).toBeEnabled();
    await expect(button).toHaveText('Probar conexión nuevamente');
  });
});
