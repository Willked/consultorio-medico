/* ==========================================================================
   Sistema de Gestión de Citas Médicas - Interacciones básicas
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
    initDatabaseTestButton();
    initConfirmForms();
});

/**
 * Muestra una confirmación nativa antes de enviar formularios marcados con
 * el atributo data-confirm (por ejemplo, eliminaciones).
 */
function initConfirmForms() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || '¿Confirmar esta acción?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
}

/**
 * Permite volver a consultar el endpoint de diagnóstico de la base de datos
 * y actualizar la tarjeta de estado sin recargar la página.
 */
function initDatabaseTestButton() {
    const button = document.getElementById('btn-test-db');

    if (!button || !window.APP_CONFIG) {
        return;
    }

    const badge = document.getElementById('db-status-badge');
    const versionCell = document.getElementById('db-server-version');
    const errorContainer = document.getElementById('db-error-container');

    button.addEventListener('click', async () => {
        const originalLabel = button.textContent;

        button.disabled = true;
        button.textContent = 'Comprobando...';
        badge.className = 'badge text-bg-warning';
        badge.textContent = 'Comprobando...';

        try {
            const response = await fetch(window.APP_CONFIG.dbStatusUrl, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error(`Respuesta HTTP ${response.status}`);
            }

            const payload = await response.json();
            const database = payload.database || {};

            if (database.connected) {
                badge.className = 'badge text-bg-success';
                badge.textContent = 'Conectado';

                if (versionCell) {
                    versionCell.textContent = database.server_version || '—';
                }

                if (errorContainer) {
                    errorContainer.innerHTML = '';
                }
            } else {
                badge.className = 'badge text-bg-danger';
                badge.textContent = 'Sin conexión';
                renderError(errorContainer, database.error || 'Error desconocido.');
            }
        } catch (error) {
            badge.className = 'badge text-bg-danger';
            badge.textContent = 'Sin conexión';
            renderError(errorContainer, `No se pudo consultar el diagnóstico: ${error.message}`);
        } finally {
            button.disabled = false;
            button.textContent = originalLabel;
        }
    });
}

/**
 * Muestra un bloque de alerta de error de conexión.
 */
function renderError(container, message) {
    if (!container) {
        return;
    }

    container.innerHTML = '';

    const alert = document.createElement('div');
    alert.className = 'alert alert-danger mt-3 mb-0';
    alert.setAttribute('role', 'alert');

    const label = document.createElement('strong');
    label.textContent = 'Error de conexión: ';

    const detail = document.createElement('span');
    detail.id = 'db-error-message';
    detail.textContent = message;

    alert.append(label, detail);
    container.appendChild(alert);
}
