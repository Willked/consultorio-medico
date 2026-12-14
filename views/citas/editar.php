<?php
/**
 * Vista de edición / reprogramación de cita.
 *
 * @var array<string, string>             $datos
 * @var array<string, string>             $errores
 * @var array<int, array<string, mixed>>  $pacientes
 * @var array<int, array<string, mixed>>  $medicos
 * @var string|null                       $fechaMinima
 * @var int|null                          $citaId
 */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Reprogramar cita #<?= e((string) $citaId) ?></h1>
        <p class="text-secondary mb-0">Modifica los datos o el horario. La nueva fecha u hora se valida contra la disponibilidad del médico.</p>
    </div>
    <a href="<?= e(url('citas/ver/' . $citaId)) ?>" class="btn btn-outline-secondary">&larr; Volver al detalle</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="<?= e(url('citas/actualizar/' . $citaId)) ?>" method="post">
            <?php require __DIR__ . '/_formulario.php'; ?>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
                <a href="<?= e(url('citas/ver/' . $citaId)) ?>" class="btn btn-light border">Cancelar</a>
            </div>
        </form>
    </div>
</div>
