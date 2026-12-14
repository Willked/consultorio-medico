<?php
/**
 * Layout principal de la aplicación.
 *
 * @var string $content   Contenido HTML de la vista renderizada.
 * @var string $pageTitle Título de la página actual.
 */
$rutaActual  = current_route();
$esInicio    = $rutaActual === '' || $rutaActual === 'home' || str_starts_with($rutaActual, 'home/');
$esPacientes = $rutaActual === 'pacientes' || str_starts_with($rutaActual, 'pacientes/');
$esMedicos   = $rutaActual === 'medicos' || str_starts_with($rutaActual, 'medicos/');
$esCitas     = $rutaActual === 'citas' || str_starts_with($rutaActual, 'citas/');
$flash       = flash_get();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(ASSETS_URL) ?>/css/styles.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= e(url()) ?>">
            <span class="me-2">&#129658;</span><?= e(APP_NAME) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Mostrar navegación">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $esInicio ? 'active' : '' ?>" href="<?= e(url()) ?>">Inicio</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $esPacientes ? 'active' : '' ?>" href="<?= e(url('pacientes')) ?>">Pacientes</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $esMedicos ? 'active' : '' ?>" href="<?= e(url('medicos')) ?>">Médicos</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $esCitas ? 'active' : '' ?>" href="<?= e(url('citas')) ?>">Citas</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="flex-grow-1 py-5">
    <div class="container">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </div>
</main>

<footer class="bg-dark text-white-50 py-3 mt-auto">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 small">
        <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; v<?= e(APP_VERSION) ?></span>
        <span>Arquitectura MVC &middot; PHP <?= e(PHP_VERSION) ?> &middot; MySQL &middot; PDO</span>
    </div>
</footer>

<script>
    window.APP_CONFIG = {
        baseUrl: <?= json_encode(BASE_URL, JSON_UNESCAPED_SLASHES) ?>,
        dbStatusUrl: <?= json_encode(BASE_URL . '/index.php?url=home/status', JSON_UNESCAPED_SLASHES) ?>
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(ASSETS_URL) ?>/js/app.js"></script>
</body>
</html>
