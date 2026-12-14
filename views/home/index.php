<?php
/**
 * Dashboard administrativo: indicadores, citas del día, próximas citas
 * y accesos rápidos.
 *
 * @var array{
 *     connected: bool,
 *     driver: string,
 *     host: string,
 *     port: int,
 *     database: string,
 *     charset: string,
 *     server_version: ?string,
 *     error: ?string
 * } $dbStatus
 * @var array{pacientes: int, medicos_activos: int, citas_pendientes: int, citas_confirmadas: int, citas_hoy: int} $indicadores
 * @var string                           $fechaHoy
 * @var array<int, array<string, mixed>> $citasHoy
 * @var array<int, array<string, mixed>> $proximasCitas
 * @var string|null                      $errorDashboard
 */
$connected = (bool) $dbStatus['connected'];

$clasesEstado = [
    'Pendiente'  => 'text-bg-warning',
    'Confirmada' => 'text-bg-info',
    'Atendida'   => 'text-bg-success',
    'Cancelada'  => 'text-bg-secondary',
];

$metricas = [
    [
        'etiqueta'     => 'Pacientes registrados',
        'valor'        => (int) $indicadores['pacientes'],
        'icono'        => '&#128101;',
        'clase'        => 'primary',
        'enlace'       => url('pacientes'),
        'textoEnlace'  => 'Ver pacientes',
    ],
    [
        'etiqueta'     => 'Médicos activos',
        'valor'        => (int) $indicadores['medicos_activos'],
        'icono'        => '&#129658;',
        'clase'        => 'success',
        'enlace'       => url('medicos'),
        'textoEnlace'  => 'Ver médicos',
    ],
    [
        'etiqueta'     => 'Citas pendientes',
        'valor'        => (int) $indicadores['citas_pendientes'],
        'icono'        => '&#9203;',
        'clase'        => 'warning',
        'enlace'       => url('citas'),
        'textoEnlace'  => 'Ver citas',
    ],
    [
        'etiqueta'     => 'Citas confirmadas',
        'valor'        => (int) $indicadores['citas_confirmadas'],
        'icono'        => '&#9989;',
        'clase'        => 'info',
        'enlace'       => url('citas'),
        'textoEnlace'  => 'Ver citas',
    ],
    [
        'etiqueta'     => 'Citas programadas hoy',
        'valor'        => (int) $indicadores['citas_hoy'],
        'icono'        => '&#128197;',
        'clase'        => 'secondary',
        'enlace'       => '#citas-hoy',
        'textoEnlace'  => 'Ver agenda',
    ],
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Panel de control</h1>
        <p class="text-secondary mb-0">
            Resumen general del consultorio
            &middot; <span class="fw-semibold"><?= e(fecha_es($fechaHoy)) ?></span>
        </p>
    </div>
    <a href="<?= e(url('citas')) ?>" class="btn btn-outline-secondary btn-sm">Ver todas las citas</a>
</div>

<?php if (!$connected): ?>
    <div class="alert alert-danger" role="alert">
        <strong>Sin conexión con la base de datos.</strong>
        Los indicadores y listados no están disponibles. Revisa el estado de la conexión al final de esta página.
    </div>
<?php endif; ?>

<?php if ($errorDashboard !== null): ?>
    <div class="alert alert-warning" role="alert">
        <strong>No se pudieron cargar los indicadores:</strong> <?= e($errorDashboard) ?>
    </div>
<?php endif; ?>

<section class="mb-4" aria-label="Indicadores generales">
    <div class="row g-3">
        <?php foreach ($metricas as $metrica): ?>
            <div class="col-sm-6 col-xl">
                <div class="card dashboard-card h-100 shadow-sm border-0 border-top border-4 border-<?= e($metrica['clase']) ?>">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="metric-icon rounded-3 d-flex align-items-center justify-content-center bg-<?= e($metrica['clase']) ?>-subtle text-<?= e($metrica['clase']) ?>-emphasis fs-4"
                                 aria-hidden="true">
                                <?= $metrica['icono'] ?>
                            </div>
                            <a href="<?= e($metrica['enlace']) ?>" class="small text-decoration-none">
                                <?= e($metrica['textoEnlace']) ?> &rarr;
                            </a>
                        </div>
                        <p class="metric-value mb-1"><?= e((string) $metrica['valor']) ?></p>
                        <p class="text-secondary mb-0 small fw-semibold text-uppercase"><?= e($metrica['etiqueta']) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-4" aria-label="Accesos rápidos">
    <div class="card shadow-sm border-0">
        <div class="card-body d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div>
                <h2 class="h6 fw-bold mb-1">Accesos rápidos</h2>
                <p class="text-secondary small mb-0">Registra nuevos pacientes, médicos o agenda una cita.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('pacientes/crear')) ?>" class="btn btn-outline-primary">+ Registrar paciente</a>
                <a href="<?= e(url('medicos/crear')) ?>" class="btn btn-outline-primary">+ Registrar médico</a>
                <a href="<?= e(url('citas/crear')) ?>" class="btn btn-primary">+ Registrar cita</a>
            </div>
        </div>
    </div>
</section>

<section class="mb-4" id="citas-hoy" aria-label="Citas programadas para hoy">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="h6 fw-bold mb-0">Citas programadas para hoy</h2>
                <small class="text-secondary"><?= e(fecha_es($fechaHoy)) ?></small>
            </div>
            <span class="badge text-bg-primary">
                <?= e((string) count($citasHoy)) ?> cita<?= count($citasHoy) === 1 ? '' : 's' ?>
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Hora</th>
                        <th scope="col">Paciente</th>
                        <th scope="col">Médico</th>
                        <th scope="col">Especialidad</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($citasHoy === []): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-secondary">
                                No hay citas programadas para hoy.
                                <a href="<?= e(url('citas/crear')) ?>">Agendar una cita</a>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($citasHoy as $cita): ?>
                            <?php
                            $estado      = (string) $cita['estado'];
                            $claseEstado = $clasesEstado[$estado] ?? 'text-bg-secondary';
                            ?>
                            <tr>
                                <td class="text-nowrap fw-semibold"><?= e(substr((string) $cita['hora'], 0, 5)) ?></td>
                                <td><?= e((string) $cita['paciente_apellidos'] . ', ' . (string) $cita['paciente_nombres']) ?></td>
                                <td><?= e((string) $cita['medico_apellidos'] . ', ' . (string) $cita['medico_nombres']) ?></td>
                                <td><?= e((string) $cita['medico_especialidad']) ?></td>
                                <td class="text-nowrap">
                                    <span class="badge <?= e($claseEstado) ?>"><?= e($estado) ?></span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(url('citas/ver/' . $cita['id'])) ?>"
                                       class="btn btn-sm btn-outline-secondary">Ver</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="mb-4" aria-label="Próximas citas">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="h6 fw-bold mb-0">Próximas citas</h2>
                <small class="text-secondary">Citas Pendientes o Confirmadas a partir de mañana</small>
            </div>
            <a href="<?= e(url('citas')) ?>" class="btn btn-sm btn-outline-primary">Ver todas</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Hora</th>
                        <th scope="col">Paciente</th>
                        <th scope="col">Médico</th>
                        <th scope="col">Especialidad</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($proximasCitas === []): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary">
                                No hay próximas citas programadas.
                                <a href="<?= e(url('citas/crear')) ?>">Agendar una cita</a>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($proximasCitas as $cita): ?>
                            <?php
                            $estado      = (string) $cita['estado'];
                            $claseEstado = $clasesEstado[$estado] ?? 'text-bg-secondary';
                            ?>
                            <tr>
                                <td class="text-nowrap"><?= e(fecha_es((string) $cita['fecha'])) ?></td>
                                <td class="text-nowrap fw-semibold"><?= e(substr((string) $cita['hora'], 0, 5)) ?></td>
                                <td><?= e((string) $cita['paciente_apellidos'] . ', ' . (string) $cita['paciente_nombres']) ?></td>
                                <td><?= e((string) $cita['medico_apellidos'] . ', ' . (string) $cita['medico_nombres']) ?></td>
                                <td><?= e((string) $cita['medico_especialidad']) ?></td>
                                <td class="text-nowrap">
                                    <span class="badge <?= e($claseEstado) ?>"><?= e($estado) ?></span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(url('citas/ver/' . $cita['id'])) ?>"
                                       class="btn btn-sm btn-outline-secondary">Ver</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section aria-label="Estado de la base de datos">
    <div class="card shadow-sm border-0" id="db-status-card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Estado de la conexión a MySQL</h2>
            <span id="db-status-badge" class="badge <?= $connected ? 'text-bg-success' : 'text-bg-danger' ?>">
                <?= $connected ? 'Conectado' : 'Sin conexión' ?>
            </span>
        </div>
        <div class="card-body py-3">
            <div class="d-flex flex-wrap gap-3 small text-secondary">
                <span>Driver: <strong><?= e($dbStatus['driver']) ?></strong></span>
                <span>Servidor: <strong><?= e($dbStatus['host']) ?>:<?= e((string) $dbStatus['port']) ?></strong></span>
                <span>Base de datos: <strong><?= e($dbStatus['database']) ?></strong></span>
                <span>Versión: <strong id="db-server-version"><?= e($dbStatus['server_version'] ?? '—') ?></strong></span>
            </div>
            <div id="db-error-container">
                <?php if (!$connected): ?>
                    <div class="alert alert-danger mt-3 mb-0" role="alert">
                        <strong>Error de conexión:</strong>
                        <span id="db-error-message"><?= e($dbStatus['error'] ?? 'Error desconocido.') ?></span>
                        <hr>
                        <p class="mb-0 small">
                            Verifica que MySQL esté activo en XAMPP, que la base de datos
                            <code><?= e($dbStatus['database']) ?></code> exista y que las credenciales de
                            <code>config/database.php</code> sean correctas.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-footer bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <small class="text-secondary">
                Diagnóstico JSON:
                <code><?= e(BASE_URL) ?>/index.php?url=home/status</code>
            </small>
            <button type="button" class="btn btn-outline-primary btn-sm" id="btn-test-db">
                Probar conexión nuevamente
            </button>
        </div>
    </div>
</section>
