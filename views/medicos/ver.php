<?php
/**
 * Vista de ficha individual de un médico.
 *
 * @var array<string, mixed> $medico
 */
$nombreCompleto = (string) $medico['nombres'] . ' ' . (string) $medico['apellidos'];
$activo         = (string) $medico['estado'] === 'Activo';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1"><?= e($nombreCompleto) ?></h1>
        <p class="text-secondary mb-0">
            <?= e((string) $medico['especialidad']) ?>
            &middot; Documento <?= e((string) $medico['documento']) ?>
            &middot;
            <span class="badge <?= $activo ? 'text-bg-success' : 'text-bg-secondary' ?>">
                <?= e((string) $medico['estado']) ?>
            </span>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('medicos')) ?>" class="btn btn-outline-secondary">&larr; Volver</a>
        <a href="<?= e(url('medicos/editar/' . $medico['id'])) ?>" class="btn btn-primary">Editar</a>
        <form action="<?= e(url('medicos/eliminar/' . $medico['id'])) ?>" method="post"
              data-confirm="¿Eliminar al médico <?= e($nombreCompleto) ?>? Esta acción no se puede deshacer.">
            <button type="submit" class="btn btn-outline-danger">Eliminar</button>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0">Información profesional</h2>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-secondary fw-semibold">Documento</dt>
                    <dd class="col-sm-7"><?= e((string) $medico['documento']) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Nombres</dt>
                    <dd class="col-sm-7"><?= e((string) $medico['nombres']) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Apellidos</dt>
                    <dd class="col-sm-7"><?= e((string) $medico['apellidos']) ?></dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="row mb-0">
                    <dt class="col-sm-5 text-secondary fw-semibold">Especialidad</dt>
                    <dd class="col-sm-7"><?= e((string) $medico['especialidad']) ?></dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Estado</dt>
                    <dd class="col-sm-7">
                        <span class="badge <?= $activo ? 'text-bg-success' : 'text-bg-secondary' ?>">
                            <?= e((string) $medico['estado']) ?>
                        </span>
                    </dd>

                    <dt class="col-sm-5 text-secondary fw-semibold">Teléfono</dt>
                    <dd class="col-sm-7"><?= e((string) $medico['telefono']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Datos de contacto</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-secondary fw-semibold">Correo electrónico</dt>
                    <dd class="col-sm-8"><?= e((string) $medico['email']) ?></dd>

                    <dt class="col-sm-4 text-secondary fw-semibold mb-0">Dirección</dt>
                    <dd class="col-sm-8 mb-0"><?= e((string) ($medico['direccion'] ?? '—')) ?></dd>
                </dl>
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
                    <dd class="col-6 text-end mb-2"><?= e(fecha_hora_es((string) ($medico['created_at'] ?? ''))) ?></dd>
                    <dt class="col-6 text-secondary fw-semibold mb-0">Actualizado</dt>
                    <dd class="col-6 text-end mb-0"><?= e(fecha_hora_es((string) ($medico['updated_at'] ?? ''))) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
