<?php
/**
 * Vista de detalle de un paciente.
 *
 * @var array<string, mixed> $paciente
 */
$fechaNacimiento = new DateTimeImmutable((string) $paciente['fecha_nacimiento']);
$edad            = $fechaNacimiento->diff(new DateTimeImmutable('today'))->y;
$nombreCompleto  = (string) $paciente['nombres'] . ' ' . (string) $paciente['apellidos'];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1"><?= e($nombreCompleto) ?></h1>
        <p class="text-secondary mb-0">
            <?= e((string) $paciente['tipo_documento']) ?> <?= e((string) $paciente['documento']) ?>
            &middot; <?= e((string) $edad) ?> años
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('pacientes')) ?>" class="btn btn-outline-secondary">&larr; Volver</a>
        <a href="<?= e(url('pacientes/editar/' . $paciente['id'])) ?>" class="btn btn-primary">Editar</a>
        <form action="<?= e(url('pacientes/eliminar/' . $paciente['id'])) ?>" method="post"
              data-confirm="¿Eliminar al paciente <?= e($nombreCompleto) ?>? Esta acción no se puede deshacer.">
            <button type="submit" class="btn btn-outline-danger">Eliminar</button>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0">Información personal</h2>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-secondary fw-semibold">Documento</dt>
                    <dd class="col-sm-7"><?= e((string) $paciente['tipo_documento']) ?> - <?= e((string) $paciente['documento']) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Nombres</dt>
                    <dd class="col-sm-7"><?= e((string) $paciente['nombres']) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Apellidos</dt>
                    <dd class="col-sm-7"><?= e((string) $paciente['apellidos']) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Género</dt>
                    <dd class="col-sm-7"><?= e((string) $paciente['genero']) ?></dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-secondary fw-semibold">Fecha de nacimiento</dt>
                    <dd class="col-sm-7">
                        <?= e(fecha_es((string) $paciente['fecha_nacimiento'])) ?>
                        <span class="text-secondary small">(<?= e((string) $edad) ?> años)</span>
                    </dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Teléfono</dt>
                    <dd class="col-sm-7"><?= e((string) $paciente['telefono']) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Correo electrónico</dt>
                    <dd class="col-sm-7"><?= e((string) ($paciente['email'] ?? '—')) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Dirección</dt>
                    <dd class="col-sm-7"><?= e((string) ($paciente['direccion'] ?? '—')) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Alergias conocidas</h2>
            </div>
            <div class="card-body">
                <?php if (trim((string) ($paciente['alergias'] ?? '')) !== ''): ?>
                    <p class="mb-0" style="white-space: pre-line;"><?= e((string) $paciente['alergias']) ?></p>
                <?php else: ?>
                    <p class="text-secondary mb-0">Sin alergias registradas.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Registro</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-6 text-secondary fw-semibold">Creado</dt>
                    <dd class="col-6 text-end mb-2"><?= e(fecha_hora_es((string) ($paciente['created_at'] ?? ''))) ?></dd>
                    <dt class="col-6 text-secondary fw-semibold mb-0">Actualizado</dt>
                    <dd class="col-6 text-end mb-0"><?= e(fecha_hora_es((string) ($paciente['updated_at'] ?? ''))) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
