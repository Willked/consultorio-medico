<?php
/**
 * Vista de listado de citas registradas.
 *
 * @var array<int, array<string, mixed>> $citas
 * @var int                              $total
 */
$clasesEstado = [
    'Pendiente'  => 'text-bg-warning',
    'Confirmada' => 'text-bg-info',
    'Atendida'   => 'text-bg-success',
    'Cancelada'  => 'text-bg-secondary',
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Citas</h1>
        <p class="text-secondary mb-0">
            Gestiona las citas médicas del consultorio.
            <span class="badge text-bg-secondary ms-1">
                <?= e((string) $total) ?> registrada<?= $total === 1 ? '' : 's' ?>
            </span>
        </p>
    </div>
    <a href="<?= e(url('citas/crear')) ?>" class="btn btn-primary">+ Registrar cita</a>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Fecha y hora</th>
                    <th scope="col">Paciente</th>
                    <th scope="col">Médico</th>
                    <th scope="col">Motivo</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($citas === []): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-secondary">
                            Todavía no hay citas registradas.
                            <a href="<?= e(url('citas/crear')) ?>">Registra la primera</a>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($citas as $cita): ?>
                        <?php
                        $estado       = (string) $cita['estado'];
                        $claseEstado  = $clasesEstado[$estado] ?? 'text-bg-secondary';
                        $cancelada    = $estado === 'Cancelada';
                        $nombrePaciente = (string) $cita['paciente_apellidos'] . ', ' . (string) $cita['paciente_nombres'];
                        $nombreMedico   = (string) $cita['medico_apellidos'] . ', ' . (string) $cita['medico_nombres'];
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold"><?= e(fecha_es((string) $cita['fecha'])) ?></div>
                                <div class="small text-secondary"><?= e(substr((string) $cita['hora'], 0, 5)) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($nombrePaciente) ?></div>
                                <div class="small text-secondary"><?= e((string) $cita['paciente_documento']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($nombreMedico) ?></div>
                                <div class="small text-secondary"><?= e((string) $cita['medico_especialidad']) ?></div>
                            </td>
                            <td><?= e(mb_strimwidth((string) $cita['motivo'], 0, 70, '…', 'UTF-8')) ?></td>
                            <td class="text-nowrap">
                                <span class="badge <?= e($claseEstado) ?>"><?= e($estado) ?></span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    <a href="<?= e(url('citas/ver/' . $cita['id'])) ?>"
                                       class="btn btn-sm btn-outline-secondary">Ver</a>
                                    <a href="<?= e(url('citas/editar/' . $cita['id'])) ?>"
                                       class="btn btn-sm btn-outline-primary">Reprogramar</a>
                                    <?php if (!$cancelada): ?>
                                        <form action="<?= e(url('citas/cancelar/' . $cita['id'])) ?>" method="post"
                                              data-confirm="¿Cancelar la cita del paciente <?= e($nombrePaciente) ?> con el médico <?= e($nombreMedico) ?>? El horario quedará disponible.">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Cancelar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
