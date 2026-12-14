<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Sistema de Gestión de Citas Médicas
| Front Controller: punto de entrada único de la aplicación
|--------------------------------------------------------------------------
| Todas las peticiones HTTP pasan por este archivo (ver .htaccess).
| Aquí se registran las rutas explícitas del módulo y se delega el
| enrutamiento en App\Core\Router.
*/

require_once __DIR__ . '/core/bootstrap.php';

try {
    $router = new App\Core\Router();

    // ----------------------------------------------------------------------
    // Módulo de pacientes
    // ----------------------------------------------------------------------
    $router->get('/pacientes', ['PacienteController', 'index']);
    $router->get('/pacientes/crear', ['PacienteController', 'crear']);
    $router->post('/pacientes/guardar', ['PacienteController', 'guardar']);
    $router->get('/pacientes/ver/{id}', ['PacienteController', 'ver']);
    $router->get('/pacientes/editar/{id}', ['PacienteController', 'editar']);
    $router->post('/pacientes/actualizar/{id}', ['PacienteController', 'actualizar']);
    $router->post('/pacientes/eliminar/{id}', ['PacienteController', 'eliminar']);
    // Acceso por GET a la eliminación: el controlador redirige sin eliminar.
    $router->get('/pacientes/eliminar/{id}', ['PacienteController', 'eliminar']);

    // ----------------------------------------------------------------------
    // Módulo de médicos
    // ----------------------------------------------------------------------
    $router->get('/medicos', ['MedicoController', 'index']);
    $router->get('/medicos/crear', ['MedicoController', 'crear']);
    $router->post('/medicos/guardar', ['MedicoController', 'guardar']);
    $router->get('/medicos/ver/{id}', ['MedicoController', 'ver']);
    $router->get('/medicos/editar/{id}', ['MedicoController', 'editar']);
    $router->post('/medicos/actualizar/{id}', ['MedicoController', 'actualizar']);
    $router->post('/medicos/eliminar/{id}', ['MedicoController', 'eliminar']);
    // Acceso por GET a la eliminación: el controlador redirige sin eliminar.
    $router->get('/medicos/eliminar/{id}', ['MedicoController', 'eliminar']);

    // ----------------------------------------------------------------------
    // Módulo de citas
    // ----------------------------------------------------------------------
    $router->get('/citas', ['CitaController', 'index']);
    $router->get('/citas/crear', ['CitaController', 'crear']);
    $router->post('/citas/guardar', ['CitaController', 'guardar']);
    $router->get('/citas/ver/{id}', ['CitaController', 'ver']);
    $router->get('/citas/editar/{id}', ['CitaController', 'editar']);
    $router->post('/citas/actualizar/{id}', ['CitaController', 'actualizar']);
    $router->post('/citas/cancelar/{id}', ['CitaController', 'cancelar']);
    $router->get('/citas/cancelar/{id}', ['CitaController', 'cancelar']);
    $router->post('/citas/estado/{id}', ['CitaController', 'estado']);
    $router->get('/citas/estado/{id}', ['CitaController', 'estado']);

    // Las rutas no registradas se resuelven por convención:
    // /controlador/metodo/parametro1/parametro2
    $router->dispatch();
} catch (Throwable $exception) {
    http_response_code(500);

    error_log(sprintf(
        '[ERROR] %s en %s:%d',
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));

    require __DIR__ . '/views/errors/500.php';
    exit;
}
