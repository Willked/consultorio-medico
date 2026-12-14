<?php
/**
 * Vista de edición de médico.
 *
 * @var array<string, string> $datos
 * @var array<string, string> $errores
 * @var array<int, string>    $estados
 * @var array<int, string>    $especialidades
 * @var int|null              $medicoId
 */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Editar médico</h1>
        <p class="text-secondary mb-0">Modifica la información del médico y guarda los cambios.</p>
    </div>
    <a href="<?= e(url('medicos/ver/' . $medicoId)) ?>" class="btn btn-outline-secondary">&larr; Volver a la ficha</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="<?= e(url('medicos/actualizar/' . $medicoId)) ?>" method="post" novalidate>
            <?php require __DIR__ . '/_formulario.php'; ?>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Actualizar médico</button>
                <a href="<?= e(url('medicos/ver/' . $medicoId)) ?>" class="btn btn-light border">Cancelar</a>
            </div>
        </form>
    </div>
</div>
