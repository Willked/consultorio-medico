<?php
/**
 * Campos compartidos por los formularios de registro y reprogramación de citas.
 *
 * @var array<string, string>             $datos
 * @var array<string, string>             $errores
 * @var array<int, array<string, mixed>>  $pacientes
 * @var array<int, array<string, mixed>>  $medicos
 * @var string|null                       $fechaMinima
 */
$datos   = $datos ?? [];
$errores = $errores ?? [];
$pacientes = $pacientes ?? [];
$medicos   = $medicos ?? [];

$valor    = static fn (string $campo): string => (string) ($datos[$campo] ?? '');
$invalido = static fn (string $campo): string => isset($errores[$campo]) ? 'is-invalid' : '';
$feedback = static function (string $campo) use ($errores): string {
    return isset($errores[$campo])
        ? '<div class="invalid-feedback">' . e($errores[$campo]) . '</div>'
        : '';
};
?>

<?php if ($errores !== []): ?>
    <div class="alert alert-danger" role="alert">
        <strong>Revisa el formulario:</strong> corrige los errores señalados antes de continuar.
        <ul class="mb-0 mt-2">
            <?php foreach ($errores as $mensaje): ?>
                <li><?= e($mensaje) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($pacientes === []): ?>
    <div class="alert alert-warning" role="alert">
        No hay pacientes registrados.
        <a href="<?= e(url('pacientes/crear')) ?>" class="alert-link">Registra un paciente</a>
        antes de agendar una cita.
    </div>
<?php endif; ?>

<?php if ($medicos === []): ?>
    <div class="alert alert-warning" role="alert">
        No hay médicos activos disponibles.
        <a href="<?= e(url('medicos/crear')) ?>" class="alert-link">Registra un médico</a>
        o activa uno existente antes de agendar una cita.
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-6">
        <label for="paciente_id" class="form-label">Paciente <span class="text-danger">*</span></label>
        <select name="paciente_id" id="paciente_id" class="form-select <?= $invalido('paciente_id') ?>" required>
            <option value="">Selecciona un paciente...</option>
            <?php foreach ($pacientes as $paciente): ?>
                <option value="<?= e((string) $paciente['id']) ?>"
                    <?= $valor('paciente_id') === (string) $paciente['id'] ? 'selected' : '' ?>>
                    <?= e((string) $paciente['apellidos'] . ', ' . (string) $paciente['nombres'] . ' — ' . (string) $paciente['documento']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $feedback('paciente_id') ?>
    </div>

    <div class="col-md-6">
        <label for="medico_id" class="form-label">Médico <span class="text-danger">*</span></label>
        <select name="medico_id" id="medico_id" class="form-select <?= $invalido('medico_id') ?>" required>
            <option value="">Selecciona un médico...</option>
            <?php foreach ($medicos as $medico): ?>
                <?php $estadoMedico = (string) ($medico['estado'] ?? 'Activo'); ?>
                <option value="<?= e((string) $medico['id']) ?>"
                    <?= $valor('medico_id') === (string) $medico['id'] ? 'selected' : '' ?>>
                    <?= e((string) $medico['apellidos'] . ', ' . (string) $medico['nombres'] . ' — ' . (string) $medico['especialidad'] . ($estadoMedico !== 'Activo' ? ' (Inactivo)' : '')) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $feedback('medico_id') ?>
        <div class="form-text">Solo se muestran médicos con estado Activo.</div>
    </div>

    <div class="col-md-4">
        <label for="fecha" class="form-label">Fecha <span class="text-danger">*</span></label>
        <input type="date" name="fecha" id="fecha"
               value="<?= e($valor('fecha')) ?>"
               <?= $fechaMinima !== null ? 'min="' . e($fechaMinima) . '"' : '' ?>
               class="form-control <?= $invalido('fecha') ?>" required>
        <?= $feedback('fecha') ?>
    </div>

    <div class="col-md-3">
        <label for="hora" class="form-label">Hora <span class="text-danger">*</span></label>
        <input type="time" name="hora" id="hora"
               value="<?= e($valor('hora')) ?>"
               class="form-control <?= $invalido('hora') ?>" required>
        <?= $feedback('hora') ?>
    </div>

    <div class="col-md-5">
        <label class="form-label">Estado inicial</label>
        <div class="form-control bg-light d-flex align-items-center" aria-readonly="true">
            <span class="badge text-bg-warning">Pendiente</span>
            <span class="ms-2 small text-secondary">Asignado automáticamente al registrar la cita.</span>
        </div>
    </div>

    <div class="col-12">
        <label for="motivo" class="form-label">Motivo de la consulta <span class="text-danger">*</span></label>
        <textarea name="motivo" id="motivo" rows="3" maxlength="500"
                  class="form-control <?= $invalido('motivo') ?>"
                  placeholder="Describe el motivo de la consulta." required><?= e($valor('motivo')) ?></textarea>
        <?= $feedback('motivo') ?>
    </div>
</div>
