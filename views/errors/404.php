<?php
/**
 * Vista de error 404.
 *
 * @var string      $pageTitle
 * @var string|null $mensaje   Mensaje descriptivo opcional.
 */
$mensaje = $mensaje ?? 'La ruta solicitada no existe en la aplicación.';
?>
<div class="text-center py-5">
    <p class="display-1 fw-bold text-primary mb-0">404</p>
    <h1 class="h3 fw-bold mb-2"><?= e($pageTitle ?? 'Página no encontrada') ?></h1>
    <p class="text-secondary mb-4"><?= e($mensaje) ?></p>
    <a href="<?= e(url()) ?>" class="btn btn-primary">Volver al inicio</a>
</div>
