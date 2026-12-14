const { test, expect } = require('@playwright/test');

function escapeRegExp(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

async function openDashboard(page, baseURL) {
  const response = await page.goto('/', { waitUntil: 'domcontentloaded' });

  expect(response, 'El Dashboard debe devolver una respuesta HTTP').not.toBeNull();
  expect(response.status()).toBe(200);
  await expect(page).toHaveURL(`${baseURL}/`);
  await expect(page).toHaveTitle(/^Panel de control \| /);
  await expect(
    page.getByRole('heading', { level: 1, name: 'Panel de control', exact: true })
  ).toBeVisible();
}

async function clickNavLinkAndExpect(page, baseURL, options) {
  const { linkName, path, titlePrefix, headingName, createLinkName } = options;
  const navLink = page
    .getByRole('navigation')
    .getByRole('link', { name: linkName, exact: true });

  await expect(navLink).toBeVisible();

  const responsePromise = page.waitForResponse((response) => {
    const url = new URL(response.url());
    return url.pathname === path && response.request().method() === 'GET';
  });

  await navLink.click();
  const response = await responsePromise;

  expect(response.status()).toBe(200);
  await expect(page).toHaveURL(`${baseURL}${path}`);
  await expect(page).toHaveTitle(new RegExp(`^${escapeRegExp(titlePrefix)} \\| `));
  await expect(
    page.getByRole('heading', { level: 1, name: headingName, exact: true })
  ).toBeVisible();
  await expect(
    page.getByRole('link', { name: createLinkName, exact: true })
  ).toBeVisible();
}

async function clickHomeLinkAndExpect(page, baseURL) {
  const homeLink = page
    .getByRole('navigation')
    .getByRole('link', { name: 'Inicio', exact: true });

  await expect(homeLink).toBeVisible();

  const responsePromise = page.waitForResponse((response) => {
    const url = new URL(response.url());
    return url.pathname === '/' && response.request().method() === 'GET';
  });

  await homeLink.click();
  const response = await responsePromise;

  expect(response.status()).toBe(200);
  await expect(page).toHaveURL(`${baseURL}/`);
  await expect(
    page.getByRole('heading', { level: 1, name: 'Panel de control', exact: true })
  ).toBeVisible();
}

test.describe('Escenario 1 - Navegación principal', () => {
  test('navega entre el Dashboard y los módulos de pacientes, médicos y citas', async ({ page, baseURL }) => {
    await openDashboard(page, baseURL);

    await clickNavLinkAndExpect(page, baseURL, {
      linkName: 'Pacientes',
      path: '/pacientes',
      titlePrefix: 'Pacientes',
      headingName: 'Pacientes',
      createLinkName: '+ Registrar paciente',
    });
    await clickHomeLinkAndExpect(page, baseURL);

    await clickNavLinkAndExpect(page, baseURL, {
      linkName: 'Médicos',
      path: '/medicos',
      titlePrefix: 'Médicos',
      headingName: 'Médicos',
      createLinkName: '+ Registrar médico',
    });
    await clickHomeLinkAndExpect(page, baseURL);

    await clickNavLinkAndExpect(page, baseURL, {
      linkName: 'Citas',
      path: '/citas',
      titlePrefix: 'Citas',
      headingName: 'Citas',
      createLinkName: '+ Registrar cita',
    });
  });
});

const quickAccessCases = [
  {
    linkName: '+ Registrar paciente',
    path: '/pacientes/crear',
    titlePrefix: 'Registrar paciente',
    headingName: 'Registrar paciente',
    formActionSuffix: '/pacientes/guardar',
    fieldSelectors: ['#documento', '#nombres', '#apellidos'],
  },
  {
    linkName: '+ Registrar médico',
    path: '/medicos/crear',
    titlePrefix: 'Registrar médico',
    headingName: 'Registrar médico',
    formActionSuffix: '/medicos/guardar',
    fieldSelectors: ['#documento', '#nombres', '#apellidos', '#especialidad'],
  },
  {
    linkName: '+ Registrar cita',
    path: '/citas/crear',
    titlePrefix: 'Registrar cita',
    headingName: 'Registrar cita',
    formActionSuffix: '/citas/guardar',
    fieldSelectors: ['#paciente_id', '#medico_id', '#fecha', '#hora', '#motivo'],
  },
];

test.describe('Escenario 2 - Accesos rápidos', () => {
  test('cada acceso rápido abre el formulario de registro correspondiente', async ({ page, baseURL }) => {
    for (const scenario of quickAccessCases) {
      await test.step(`Abrir ${scenario.headingName}`, async () => {
        await openDashboard(page, baseURL);

        const quickAccess = page.locator('section[aria-label="Accesos rápidos"]');
        const link = quickAccess.getByRole('link', { name: scenario.linkName, exact: true });

        await expect(link).toBeVisible();

        const responsePromise = page.waitForResponse((response) => {
          const url = new URL(response.url());
          return url.pathname === scenario.path && response.request().method() === 'GET';
        });

        await link.click();
        const response = await responsePromise;

        expect(response.status()).toBe(200);
        await expect(page).toHaveURL(`${baseURL}${scenario.path}`);
        await expect(page).toHaveTitle(
          new RegExp(`^${escapeRegExp(scenario.titlePrefix)} \\| `)
        );
        await expect(
          page.getByRole('heading', { level: 1, name: scenario.headingName, exact: true })
        ).toBeVisible();

        const form = page.locator(`form[action$="${scenario.formActionSuffix}"]`);
        await expect(form).toBeVisible();

        for (const selector of scenario.fieldSelectors) {
          await expect(form.locator(selector)).toBeVisible();
        }
      });
    }
  });
});
