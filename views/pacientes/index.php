<?php
/**
 * Vista de listado y búsqueda de pacientes.
 *
 * @var array<int, array<string, mixed>> $pacientes
 * @var string                           $busqueda
 * @var int                              $total
 */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Pacientes</h1>
        <p class="text-secondary mb-0">
            Gestiona el registro de pacientes del consultorio.
            <span class="badge text-bg-secondary ms-1">
                <?= e((string) $total) ?> registrado<?= $total === 1 ? '' : 's' ?>
            </span>
        </p>
    </div>
    <a href="<?= e(url('pacientes/crear')) ?>" class="btn btn-primary">+ Registrar paciente</a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="<?= e(url('pacientes')) ?>" method="get" class="row g-2 align-items-center" role="search">
            <div class="col-md-8">
                <label for="q" class="visually-hidden">Buscar paciente</label>
                <input type="search" name="q" id="q" value="<?= e($busqueda) ?>" class="form-control"
                       placeholder="Buscar por documento, nombres, apellidos o teléfono...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">Buscar</button>
                <?php if ($busqueda !== ''): ?>
                    <a href="<?= e(url('pacientes')) ?>" class="btn btn-outline-secondary">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Documento</th>
                    <th scope="col">Paciente</th>
                    <th scope="col">Fecha de nacimiento</th>
                    <th scope="col">Teléfono</th>
                    <th scope="col">Correo</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pacientes === []): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-secondary">
                            <?php if ($busqueda !== ''): ?>
                                No se encontraron pacientes para <strong>&ldquo;<?= e($busqueda) ?>&rdquo;</strong>.
                            <?php else: ?>
                                Todavía no hay pacientes registrados.
                                <a href="<?= e(url('pacientes/crear')) ?>">Registra el primero</a>.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pacientes as $paciente): ?>
                        <tr>
                            <td class="text-nowrap">
                                <span class="badge text-bg-light border me-1"><?= e((string) $paciente['tipo_documento']) ?></span>
                                <?= e((string) $paciente['documento']) ?>
                            </td>
                            <td class="fw-semibold">
                                <?= e((string) $paciente['apellidos'] . ', ' . (string) $paciente['nombres']) ?>
                            </td>
                            <td class="text-nowrap"><?= e(fecha_es((string) $paciente['fecha_nacimiento'])) ?></td>
                            <td class="text-nowrap"><?= e((string) $paciente['telefono']) ?></td>
                            <td><?= e((string) ($paciente['email'] ?? '—')) ?></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    <a href="<?= e(url('pacientes/ver/' . $paciente['id'])) ?>"
                                       class="btn btn-sm btn-outline-secondary">Ver</a>
                                    <a href="<?= e(url('pacientes/editar/' . $paciente['id'])) ?>"
                                       class="btn btn-sm btn-outline-primary">Editar</a>
                                    <form action="<?= e(url('pacientes/eliminar/' . $paciente['id'])) ?>" method="post"
                                          data-confirm="¿Eliminar al paciente <?= e((string) $paciente['nombres'] . ' ' . (string) $paciente['apellidos']) ?>? Esta acción no se puede deshacer.">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
