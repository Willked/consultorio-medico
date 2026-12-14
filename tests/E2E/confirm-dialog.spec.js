const { test, expect } = require('@playwright/test');

/**
 * Escenario 3 - Confirmación JavaScript cancelada.
 *
 * Las vistas reales solo renderizan formularios con data-confirm cuando
 * existen pacientes, médicos o citas. En esta etapa la base de pruebas
 * consultorio_medico_test permanece vacía y no se permite crear registros,
 * por lo que la prueba se marca como omitida mientras no haya datos.
 * Si en el futuro existen registros, la prueba ejecuta el flujo real:
 * intercepta el diálogo, pulsa Cancelar y verifica que no se envíe ningún POST.
 */
test.describe('Escenario 3 - Confirmación JavaScript cancelada', () => {
  test('cancelar el diálogo data-confirm no ejecuta la operación ni modifica registros', async ({ page, baseURL }) => {
    const candidatePaths = ['/pacientes', '/medicos', '/citas'];
    let targetPath = null;

    for (const path of candidatePaths) {
      const response = await page.goto(path, { waitUntil: 'domcontentloaded' });

      expect(response, `La ruta ${path} debe devolver una respuesta HTTP`).not.toBeNull();
      expect(response.status()).toBe(200);

      if ((await page.locator('form[data-confirm]').count()) > 0) {
        targetPath = path;
        break;
      }
    }

    test.skip(
      targetPath === null,
      'La base consultorio_medico_test está vacía (0 pacientes, 0 médicos, 0 citas). Las vistas reales solo renderizan form[data-confirm] cuando existen registros; crear datos está prohibido en esta etapa.'
    );

    await expect(page).toHaveURL(`${baseURL}${targetPath}`);

    const confirmForms = page.locator('form[data-confirm]');
    const initialCount = await confirmForms.count();
    const form = confirmForms.first();

    await expect(form).toBeVisible();

    const action = await form.getAttribute('action');
    expect(action, 'El formulario debe apuntar a una ruta real de la aplicación').toBeTruthy();
    expect(action.startsWith(`${baseURL}/`)).toBe(true);

    const postRequests = [];
    page.on('request', (request) => {
      if (request.method() === 'POST') {
        postRequests.push(request.url());
      }
    });

    let dialogHandled = false;
    let dialogType = '';
    let dialogMessage = '';

    page.once('dialog', async (dialog) => {
      dialogType = dialog.type();
      dialogMessage = dialog.message();
      dialogHandled = true;
      await dialog.dismiss();
    });

    const submitButton = form.getByRole('button').first();
    await expect(submitButton).toBeVisible();
    await submitButton.click();

    await expect.poll(() => dialogHandled).toBe(true);
    expect(dialogType).toBe('confirm');
    expect(dialogMessage.trim().length).toBeGreaterThan(0);

    // Al cancelar, el submit debe quedar prevenido: sin POST y sin navegación.
    expect(postRequests).toEqual([]);
    await expect(page).toHaveURL(`${baseURL}${targetPath}`);

    // Recargar con GET confirma que no se eliminó ni modificó ningún registro.
    await page.reload({ waitUntil: 'domcontentloaded' });
    await expect(page.locator('form[data-confirm]')).toHaveCount(initialCount);
  });
});
