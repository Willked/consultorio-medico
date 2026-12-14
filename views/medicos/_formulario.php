<?php
/**
 * Campos compartidos por los formularios de registro y edición de médicos.
 *
 * @var array<string, string>   $datos
 * @var array<string, string>   $errores
 * @var array<int, string>      $estados
 * @var array<int, string>      $especialidades
 * @var int|null                $medicoId
 */
$datos   = $datos ?? [];
$errores = $errores ?? [];
$estados = $estados ?? [];
$especialidades = $especialidades ?? [];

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

<div class="row g-3">
    <div class="col-md-4">
        <label for="documento" class="form-label">Número de documento <span class="text-danger">*</span></label>
        <input type="text" name="documento" id="documento" maxlength="20" autocomplete="off"
               value="<?= e($valor('documento')) ?>"
               class="form-control <?= $invalido('documento') ?>" required>
        <?= $feedback('documento') ?>
    </div>

    <div class="col-md-4">
        <label for="nombres" class="form-label">Nombres <span class="text-danger">*</span></label>
        <input type="text" name="nombres" id="nombres" maxlength="100"
               value="<?= e($valor('nombres')) ?>"
               class="form-control <?= $invalido('nombres') ?>" required>
        <?= $feedback('nombres') ?>
    </div>

    <div class="col-md-4">
        <label for="apellidos" class="form-label">Apellidos <span class="text-danger">*</span></label>
        <input type="text" name="apellidos" id="apellidos" maxlength="100"
               value="<?= e($valor('apellidos')) ?>"
               class="form-control <?= $invalido('apellidos') ?>" required>
        <?= $feedback('apellidos') ?>
    </div>

    <div class="col-md-5">
        <label for="especialidad" class="form-label">Especialidad <span class="text-danger">*</span></label>
        <input type="text" name="especialidad" id="especialidad" maxlength="100"
               list="especialidades-sugeridas" autocomplete="off"
               value="<?= e($valor('especialidad')) ?>"
               class="form-control <?= $invalido('especialidad') ?>" required>
        <datalist id="especialidades-sugeridas">
            <?php foreach ($especialidades as $especialidad): ?>
                <option value="<?= e($especialidad) ?>"></option>
            <?php endforeach; ?>
        </datalist>
        <div class="form-text">Puedes elegir una sugerencia o escribir otra especialidad.</div>
        <?= $feedback('especialidad') ?>
    </div>

    <div class="col-md-4">
        <label for="telefono" class="form-label">Teléfono <span class="text-danger">*</span></label>
        <input type="tel" name="telefono" id="telefono" maxlength="20"
               value="<?= e($valor('telefono')) ?>"
               class="form-control <?= $invalido('telefono') ?>" required>
        <?= $feedback('telefono') ?>
    </div>

    <div class="col-md-3">
        <label for="estado" class="form-label">Estado <span class="text-danger">*</span></label>
        <select name="estado" id="estado" class="form-select <?= $invalido('estado') ?>" required>
            <?php foreach ($estados as $estado): ?>
                <option value="<?= e($estado) ?>" <?= $valor('estado') === $estado ? 'selected' : '' ?>>
                    <?= e($estado) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $feedback('estado') ?>
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
        <input type="email" name="email" id="email" maxlength="120"
               value="<?= e($valor('email')) ?>"
               class="form-control <?= $invalido('email') ?>" required>
        <?= $feedback('email') ?>
    </div>

    <div class="col-md-6">
        <label for="direccion" class="form-label">Dirección</label>
        <input type="text" name="direccion" id="direccion" maxlength="150"
               value="<?= e($valor('direccion')) ?>"
               class="form-control <?= $invalido('direccion') ?>">
        <?= $feedback('direccion') ?>
    </div>
</div>
