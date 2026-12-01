<?php
// Vista: configuracion/bitacora.php
$moduloSel = $_GET['modulo'] ?? '';
$accionSel = $_GET['accion'] ?? '';
$fechaSel  = $_GET['fecha']  ?? '';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="<?= APP_URL ?>/configuracion" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Configuración
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-history me-2 text-primary"></i>Bitácora de Auditoría</h1>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-4">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/configuracion/bitacora" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Módulo</label>
                <select class="form-select form-select-sm" name="modulo">
                    <option value="">Todos los Módulos</option>
                    <?php foreach ($modulos as $m): ?>
                    <option value="<?= htmlspecialchars($m['modulo'], ENT_QUOTES, 'UTF-8') ?>" <?= $moduloSel === $m['modulo'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars(strtoupper($m['modulo']), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Acción</label>
                <select class="form-select form-select-sm" name="accion">
                    <option value="">Todas las Acciones</option>
                    <?php foreach ($acciones as $a): ?>
                    <option value="<?= htmlspecialchars($a['accion'], ENT_QUOTES, 'UTF-8') ?>" <?= $accionSel === $a['accion'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($a['accion'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Fecha</label>
                <input type="date" class="form-control form-control-sm" name="fecha" value="<?= htmlspecialchars($fechaSel, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i>Filtrar</button>
                <a href="<?= APP_URL ?>/configuracion/bitacora" class="btn btn-outline-secondary btn-sm"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaBitacora" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Usuario</th>
                        <th>Módulo</th>
                        <th>Acción</th>
                        <th>Descripción</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $b): ?>
                    <tr>
                        <td><small><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($b['created_at'])), ENT_QUOTES, 'UTF-8') ?></small></td>
                        <td>
                            <strong><?= htmlspecialchars($b['usuario_nombre'] ?? 'Sistema / Anónimo', ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($b['nombre'])): ?>
                                <small class="text-muted d-block"><?= htmlspecialchars($b['nombre'] . ' ' . $b['apellido'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars(strtoupper($b['modulo']), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <?php 
                                $badgeAccion = match(strtoupper($b['accion'])) {
                                    'CREAR'    => 'bg-success',
                                    'EDITAR'   => 'bg-primary',
                                    'ELIMINAR' => 'bg-danger',
                                    'LOGIN'    => 'bg-info text-dark',
                                    'LOGOUT'   => 'bg-secondary',
                                    default    => 'bg-dark'
                                };
                            ?>
                            <span class="badge <?= $badgeAccion ?>"><?= htmlspecialchars($b['accion'], ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td><?= htmlspecialchars($b['descripcion'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><code><?= htmlspecialchars($b['ip'] ?? '—', ENT_QUOTES, 'UTF-8') ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#tablaBitacora').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[0, 'desc']]
    });
});
</script>

