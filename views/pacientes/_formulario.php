<?php
/**
 * Campos compartidos por los formularios de registro y edición de pacientes.
 *
 * @var array<string, string> $datos
 * @var array<string, string> $errores
 * @var array<string, string> $tiposDocumento
 * @var array<int, string>    $generos
 * @var int|null              $pacienteId
 */
$datos   = $datos ?? [];
$errores = $errores ?? [];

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
        <label for="tipo_documento" class="form-label">Tipo de documento <span class="text-danger">*</span></label>
        <select name="tipo_documento" id="tipo_documento"
                class="form-select <?= $invalido('tipo_documento') ?>" required>
            <?php foreach ($tiposDocumento as $codigo => $etiqueta): ?>
                <option value="<?= e((string) $codigo) ?>" <?= $valor('tipo_documento') === $codigo ? 'selected' : '' ?>>
                    <?= e($etiqueta) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $feedback('tipo_documento') ?>
    </div>

    <div class="col-md-8">
        <label for="documento" class="form-label">Número de documento <span class="text-danger">*</span></label>
        <input type="text" name="documento" id="documento" maxlength="20" autocomplete="off"
               value="<?= e($valor('documento')) ?>"
               class="form-control <?= $invalido('documento') ?>" required>
        <?= $feedback('documento') ?>
    </div>

    <div class="col-md-6">
        <label for="nombres" class="form-label">Nombres <span class="text-danger">*</span></label>
        <input type="text" name="nombres" id="nombres" maxlength="100"
               value="<?= e($valor('nombres')) ?>"
               class="form-control <?= $invalido('nombres') ?>" required>
        <?= $feedback('nombres') ?>
    </div>

    <div class="col-md-6">
        <label for="apellidos" class="form-label">Apellidos <span class="text-danger">*</span></label>
        <input type="text" name="apellidos" id="apellidos" maxlength="100"
               value="<?= e($valor('apellidos')) ?>"
               class="form-control <?= $invalido('apellidos') ?>" required>
        <?= $feedback('apellidos') ?>
    </div>

    <div class="col-md-4">
        <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento <span class="text-danger">*</span></label>
        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento"
               value="<?= e($valor('fecha_nacimiento')) ?>"
               class="form-control <?= $invalido('fecha_nacimiento') ?>" required>
        <?= $feedback('fecha_nacimiento') ?>
    </div>

    <div class="col-md-4">
        <label for="genero" class="form-label">Género <span class="text-danger">*</span></label>
        <select name="genero" id="genero" class="form-select <?= $invalido('genero') ?>" required>
            <option value="">Selecciona...</option>
            <?php foreach ($generos as $genero): ?>
                <option value="<?= e($genero) ?>" <?= $valor('genero') === $genero ? 'selected' : '' ?>>
                    <?= e($genero) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $feedback('genero') ?>
    </div>

    <div class="col-md-4">
        <label for="telefono" class="form-label">Teléfono <span class="text-danger">*</span></label>
        <input type="tel" name="telefono" id="telefono" maxlength="20"
               value="<?= e($valor('telefono')) ?>"
               class="form-control <?= $invalido('telefono') ?>" required>
        <?= $feedback('telefono') ?>
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">Correo electrónico</label>
        <input type="email" name="email" id="email" maxlength="120"
               value="<?= e($valor('email')) ?>"
               class="form-control <?= $invalido('email') ?>">
        <?= $feedback('email') ?>
    </div>

    <div class="col-md-6">
        <label for="direccion" class="form-label">Dirección</label>
        <input type="text" name="direccion" id="direccion" maxlength="150"
               value="<?= e($valor('direccion')) ?>"
               class="form-control <?= $invalido('direccion') ?>">
        <?= $feedback('direccion') ?>
    </div>

    <div class="col-12">
        <label for="alergias" class="form-label">Alergias conocidas</label>
        <textarea name="alergias" id="alergias" rows="3" maxlength="1000"
                  class="form-control <?= $invalido('alergias') ?>"
                  placeholder="Opcional: medicamentos, alimentos u otras alergias relevantes."><?= e($valor('alergias')) ?></textarea>
        <?= $feedback('alergias') ?>
    </div>
</div>
