<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use Throwable;

/**
 * Controlador del panel de control (dashboard administrativo).
 */
final class HomeController extends Controller
{
    /**
     * GET / — Dashboard con indicadores generales del consultorio.
     */
    public function index(): void
    {
        // Fecha actual del servidor (zona horaria America/Bogota definida en config.php).
        $hoy = date('Y-m-d');

        $dbStatus       = Database::status();
        $errorDashboard = null;

        $indicadores = [
            'pacientes'         => 0,
            'medicos_activos'   => 0,
            'citas_pendientes'  => 0,
            'citas_confirmadas' => 0,
            'citas_hoy'         => 0,
        ];

        $citasHoy      = [];
        $proximasCitas = [];

        if ($dbStatus['connected']) {
            try {
                $pacientesModel = new Paciente();
                $medicosModel   = new Medico();
                $citasModel     = new Cita();

                // Indicadores calculados con consultas agregadas (COUNT),
                // sin cargar registros innecesarios en memoria.
                $indicadores = [
                    'pacientes'         => $pacientesModel->contar(),
                    'medicos_activos'   => $medicosModel->contarActivos(),
                    'citas_pendientes'  => $citasModel->contarPorEstado(Cita::ESTADO_PENDIENTE),
                    'citas_confirmadas' => $citasModel->contarPorEstado(Cita::ESTADO_CONFIRMADA),
                    'citas_hoy'         => $citasModel->contarPorFecha($hoy),
                ];

                $citasHoy      = $citasModel->listarHoy($hoy);
                $proximasCitas = $citasModel->listarProximas($hoy, 8);
            } catch (Throwable $exception) {
                error_log('[DASHBOARD] ' . $exception->getMessage());

                $errorDashboard = APP_DEBUG
                    ? 'No se pudieron cargar los indicadores: ' . $exception->getMessage()
                    : 'No se pudieron cargar los indicadores del panel.';
            }
        }

        $this->view('home/index', [
            'pageTitle'      => 'Panel de control',
            'dbStatus'       => $dbStatus,
            'indicadores'    => $indicadores,
            'fechaHoy'       => $hoy,
            'citasHoy'       => $citasHoy,
            'proximasCitas'  => $proximasCitas,
            'errorDashboard' => $errorDashboard,
        ]);
    }

    /**
     * GET /home/status
     * Endpoint JSON con el diagnóstico de la aplicación y de la base de datos.
     */
    public function status(): void
    {
        $this->json([
            'app'         => APP_NAME,
            'version'     => APP_VERSION,
            'environment' => APP_ENV,
            'php_version' => PHP_VERSION,
            'timestamp'   => date(DATE_ATOM),
            'database'    => Database::status(),
        ]);
    }
}
