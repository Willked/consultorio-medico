<?php
/**
 * Vista de registro de paciente.
 *
 * @var array<string, string> $datos
 * @var array<string, string> $errores
 * @var array<string, string> $tiposDocumento
 * @var array<int, string>    $generos
 * @var int|null              $pacienteId
 */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Registrar paciente</h1>
        <p class="text-secondary mb-0">Completa la información básica del paciente. Los campos con <span class="text-danger">*</span> son obligatorios.</p>
    </div>
    <a href="<?= e(url('pacientes')) ?>" class="btn btn-outline-secondary">&larr; Volver al listado</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="<?= e(url('pacientes/guardar')) ?>" method="post" novalidate>
            <?php require __DIR__ . '/_formulario.php'; ?>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Guardar paciente</button>
                <a href="<?= e(url('pacientes')) ?>" class="btn btn-light border">Cancelar</a>
            </div>
        </form>
    </div>
</div>
