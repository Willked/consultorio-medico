<?php
/**
 * Vista de listado y búsqueda de médicos.
 *
 * @var array<int, array<string, mixed>> $medicos
 * @var string                           $busqueda
 * @var int                              $total
 */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Médicos</h1>
        <p class="text-secondary mb-0">
            Gestiona el cuerpo médico del consultorio.
            <span class="badge text-bg-secondary ms-1">
                <?= e((string) $total) ?> registrado<?= $total === 1 ? '' : 's' ?>
            </span>
        </p>
    </div>
    <a href="<?= e(url('medicos/crear')) ?>" class="btn btn-primary">+ Registrar médico</a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="<?= e(url('medicos')) ?>" method="get" class="row g-2 align-items-center" role="search">
            <div class="col-md-8">
                <label for="q" class="visually-hidden">Buscar médico</label>
                <input type="search" name="q" id="q" value="<?= e($busqueda) ?>" class="form-control"
                       placeholder="Buscar por documento, nombres, apellidos o especialidad...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">Buscar</button>
                <?php if ($busqueda !== ''): ?>
                    <a href="<?= e(url('medicos')) ?>" class="btn btn-outline-secondary">Limpiar</a>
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
                    <th scope="col">Médico</th>
                    <th scope="col">Especialidad</th>
                    <th scope="col">Teléfono</th>
                    <th scope="col">Correo</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($medicos === []): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary">
                            <?php if ($busqueda !== ''): ?>
                                No se encontraron médicos para <strong>&ldquo;<?= e($busqueda) ?>&rdquo;</strong>.
                            <?php else: ?>
                                Todavía no hay médicos registrados.
                                <a href="<?= e(url('medicos/crear')) ?>">Registra el primero</a>.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($medicos as $medico): ?>
                        <?php $activo = (string) $medico['estado'] === 'Activo'; ?>
                        <tr>
                            <td class="text-nowrap"><?= e((string) $medico['documento']) ?></td>
                            <td class="fw-semibold">
                                <?= e((string) $medico['apellidos'] . ', ' . (string) $medico['nombres']) ?>
                            </td>
                            <td><?= e((string) $medico['especialidad']) ?></td>
                            <td class="text-nowrap"><?= e((string) $medico['telefono']) ?></td>
                            <td><?= e((string) $medico['email']) ?></td>
                            <td class="text-nowrap">
                                <span class="badge <?= $activo ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                    <?= e((string) $medico['estado']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    <a href="<?= e(url('medicos/ver/' . $medico['id'])) ?>"
                                       class="btn btn-sm btn-outline-secondary">Ver</a>
                                    <a href="<?= e(url('medicos/editar/' . $medico['id'])) ?>"
                                       class="btn btn-sm btn-outline-primary">Editar</a>
                                    <form action="<?= e(url('medicos/eliminar/' . $medico['id'])) ?>" method="post"
                                          data-confirm="¿Eliminar al médico <?= e((string) $medico['nombres'] . ' ' . (string) $medico['apellidos']) ?>? Esta acción no se puede deshacer.">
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
