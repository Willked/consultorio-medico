const path = require('path');
const { defineConfig, devices } = require('@playwright/test');

/**
 * Configuración de pruebas E2E con Playwright.
 *
 * - Ejecuta la aplicación exclusivamente contra consultorio_medico_test.
 * - Levanta un servidor PHP Built-in aislado en 127.0.0.1:8899 usando
 *   tests/Support/router.php (mismo entorno que las pruebas funcionales).
 * - Nunca utiliza el servidor Apache ni la URL de producción
 *   http://localhost/consultorio-medico/.
 */

const TEST_DATABASE_NAME = 'consultorio_medico_test';
const TEST_HOST = '127.0.0.1';
const TEST_PORT = Number(process.env.E2E_PORT || 8899);
const BASE_URL = `http://${TEST_HOST}:${TEST_PORT}`;
const PROJECT_ROOT = __dirname;
const PHP_BINARY = process.env.E2E_PHP_BINARY || 'C:/xampp/php/php.exe';
const ROUTER_SCRIPT = path.join(PROJECT_ROOT, 'tests', 'Support', 'router.php');

module.exports = defineConfig({
  testDir: './tests/E2E',
  outputDir: 'test-results',

  // Un solo worker para evitar servidores simultáneos en el mismo puerto.
  fullyParallel: false,
  workers: 1,

  forbidOnly: Boolean(process.env.CI),
  retries: 0,
  timeout: 30_000,
  expect: {
    timeout: 5_000,
  },

  reporter: [['list']],

  use: {
    baseURL: BASE_URL,
    browserName: 'chromium',
    headless: true,
    actionTimeout: 10_000,
    navigationTimeout: 15_000,
    locale: 'es-CO',
    timezoneId: 'America/Bogota',
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
    video: 'off',
  },

  projects: [
    {
      name: 'chromium',
      use: {
        ...devices['Desktop Chrome'],
        browserName: 'chromium',
      },
    },
  ],

  webServer: {
    command: [
      `"${PHP_BINARY}"`,
      '-d display_errors=1',
      '-d log_errors=1',
      '-S',
      `${TEST_HOST}:${TEST_PORT}`,
      '-t',
      `"${PROJECT_ROOT}"`,
      `"${ROUTER_SCRIPT}"`,
    ].join(' '),
    cwd: PROJECT_ROOT,
    env: {
      ...process.env,
      DB_NAME: TEST_DATABASE_NAME,
    },
    url: `${BASE_URL}/index.php?url=home/status`,
    reuseExistingServer: false,
    timeout: 60_000,
  },
});
