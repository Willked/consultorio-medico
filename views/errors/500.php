<?php
/**
 * Vista de error 500 (autocontenida: no depende del layout ni del controlador).
 *
 * @var Throwable|null $exception
 */
$isDebug   = defined('APP_DEBUG') && APP_DEBUG;
$message   = isset($exception) && $exception instanceof Throwable
    ? $exception->getMessage()
    : 'Error interno del servidor.';
$reference = isset($exception) && $exception instanceof Throwable
    ? $exception->getFile() . ':' . $exception->getLine()
    : '';
$appName   = defined('APP_NAME') ? APP_NAME : 'Sistema de Gestión de Citas Médicas';
$baseUrl   = defined('BASE_URL') ? BASE_URL : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error 500 | <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-lg-5 text-center">
                    <p class="display-4 fw-bold text-danger mb-2">500</p>
                    <h1 class="h4 fw-bold mb-3">Error interno del servidor</h1>
                    <p class="text-secondary mb-4">
                        Ocurrió un problema al procesar la solicitud. Intenta nuevamente.
                    </p>

                    <?php if ($isDebug): ?>
                        <div class="alert alert-danger text-start mb-4">
                            <strong>Detalle (modo desarrollo):</strong>
                            <div class="mt-1">
                                <code><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></code>
                            </div>
                            <?php if ($reference !== ''): ?>
                                <div class="small text-muted mt-1">
                                    <?= htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/" class="btn btn-primary">
                        Volver al inicio
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
