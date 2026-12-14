<?php
/**
 * Vista de detalle de una cita.
 *
 * @var array<string, mixed> $cita
 * @var array<int, string>   $estados
 */
$clasesEstado = [
    'Pendiente'  => 'text-bg-warning',
    'Confirmada' => 'text-bg-info',
    'Atendida'   => 'text-bg-success',
    'Cancelada'  => 'text-bg-secondary',
];

$estadoActual   = (string) $cita['estado'];
$claseEstado    = $clasesEstado[$estadoActual] ?? 'text-bg-secondary';
$cancelada      = $estadoActual === 'Cancelada';
$nombrePaciente = (string) $cita['paciente_apellidos'] . ', ' . (string) $cita['paciente_nombres'];
$nombreMedico   = (string) $cita['medico_apellidos'] . ', ' . (string) $cita['medico_nombres'];
$medicoActivo   = (string) $cita['medico_estado'] === 'Activo';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Cita #<?= e((string) $cita['id']) ?></h1>
        <p class="text-secondary mb-0">
            <?= e(fecha_es((string) $cita['fecha'])) ?>
            &middot; <?= e(substr((string) $cita['hora'], 0, 5)) ?>
            &middot;
            <span class="badge <?= e($claseEstado) ?>"><?= e($estadoActual) ?></span>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('citas')) ?>" class="btn btn-outline-secondary">&larr; Volver</a>
        <a href="<?= e(url('citas/editar/' . $cita['id'])) ?>" class="btn btn-primary">Reprogramar</a>
        <?php if (!$cancelada): ?>
            <form action="<?= e(url('citas/cancelar/' . $cita['id'])) ?>" method="post"
                  data-confirm="¿Cancelar esta cita? El horario del médico quedará disponible.">
                <button type="submit" class="btn btn-outline-danger">Cancelar cita</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($cancelada): ?>
    <div class="alert alert-secondary" role="alert">
        Esta cita está <strong>cancelada</strong> y no bloquea la disponibilidad del médico.
        Si la reactivas desde el cambio de estado, se validará nuevamente la disponibilidad del horario.
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0">Detalle de la cita</h2>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-secondary fw-semibold">Fecha</dt>
                    <dd class="col-sm-7"><?= e(fecha_es((string) $cita['fecha'])) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Hora</dt>
                    <dd class="col-sm-7"><?= e(substr((string) $cita['hora'], 0, 5)) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Estado</dt>
                    <dd class="col-sm-7">
                        <span class="badge <?= e($claseEstado) ?>"><?= e($estadoActual) ?></span>
                    </dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-secondary fw-semibold">Registrada</dt>
                    <dd class="col-sm-7"><?= e(fecha_hora_es((string) ($cita['created_at'] ?? ''))) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold mb-0">Actualizada</dt>
                    <dd class="col-sm-7 mb-0"><?= e(fecha_hora_es((string) ($cita['updated_at'] ?? ''))) ?></dd>
                </dl>
            </div>
            <div class="col-12">
                <p class="text-secondary fw-semibold mb-1">Motivo de la consulta</p>
                <p class="mb-0" style="white-space: pre-line;"><?= e((string) $cita['motivo']) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Paciente</h2>
                <a href="<?= e(url('pacientes/ver/' . $cita['paciente_id'])) ?>" class="btn btn-sm btn-outline-secondary">Ver ficha</a>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-secondary fw-semibold">Nombre</dt>
                    <dd class="col-sm-8"><?= e($nombrePaciente) ?></dd>

                    <dt class="col-sm-4 text-secondary fw-semibold">Documento</dt>
                    <dd class="col-sm-8"><?= e((string) $cita['paciente_documento']) ?></dd>

                    <dt class="col-sm-4 text-secondary fw-semibold mb-0">Teléfono</dt>
                    <dd class="col-sm-8 mb-0"><?= e((string) $cita['paciente_telefono']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Médico</h2>
                <a href="<?= e(url('medicos/ver/' . $cita['medico_id'])) ?>" class="btn btn-sm btn-outline-secondary">Ver ficha</a>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-secondary fw-semibold">Nombre</dt>
                    <dd class="col-sm-8"><?= e($nombreMedico) ?></dd>

                    <dt class="col-sm-4 text-secondary fw-semibold">Especialidad</dt>
                    <dd class="col-sm-8"><?= e((string) $cita['medico_especialidad']) ?></dd>

                    <dt class="col-sm-4 text-secondary fw-semibold mb-0">Estado</dt>
                    <dd class="col-sm-8 mb-0">
                        <span class="badge <?= $medicoActivo ? 'text-bg-success' : 'text-bg-secondary' ?>">
                            <?= e((string) $cita['medico_estado']) ?>
                        </span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0">Cambiar estado</h2>
    </div>
    <div class="card-body">
        <form action="<?= e(url('citas/estado/' . $cita['id'])) ?>" method="post"
              class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="estado" class="form-label">Nuevo estado</label>
                <select name="estado" id="estado" class="form-select" required>
                    <?php foreach ($estados as $estado): ?>
                        <option value="<?= e($estado) ?>" <?= $estadoActual === $estado ? 'selected' : '' ?>>
                            <?= e($estado) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Actualizar estado</button>
            </div>
            <div class="col-md-4">
                <p class="small text-secondary mb-0">
                    Las citas <strong>Canceladas</strong> no bloquean la disponibilidad del médico.
                </p>
            </div>
        </form>
    </div>
</div>
