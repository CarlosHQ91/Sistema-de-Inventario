<?php
// Vista: configuracion/index.php
// Variables: $config
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-cogs me-2 text-primary"></i>Configuración del Sistema</h1>
    <div>
        <a href="<?= APP_URL ?>/configuracion/bitacora" class="btn btn-outline-secondary me-2">
            <i class="fas fa-history me-1"></i> Bitácora de Auditoría
        </a>
        <a href="<?= APP_URL ?>/configuracion/respaldo" class="btn btn-success">
            <i class="fas fa-database me-1"></i> Descargar Respaldo SQL
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <form method="POST" action="<?= APP_URL ?>/configuracion/guardar">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">

            <!-- Empresa -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="fas fa-building me-1 text-primary"></i> Datos de la Empresa
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nombre de la Empresa</label>
                            <input type="text" class="form-control" name="empresa_nombre" value="<?= htmlspecialchars($config['empresa_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Correo de Alertas</label>
                            <input type="email" class="form-control" name="correo_alertas" value="<?= htmlspecialchars($config['correo_alertas'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="alertas@empresa.com">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Dirección Comercial</label>
                            <input type="text" class="form-control" name="empresa_direccion" value="<?= htmlspecialchars($config['empresa_direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Moneda e Impuestos -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="fas fa-coins me-1 text-success"></i> Moneda e Impuestos
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Código ISO Moneda</label>
                            <input type="text" class="form-control" name="moneda" value="<?= htmlspecialchars($config['moneda'] ?? 'USD', ENT_QUOTES, 'UTF-8') ?>" required>
                            <small class="text-muted">Ej: GTQ, USD, MXN, EUR</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Símbolo de Moneda</label>
                            <input type="text" class="form-control" name="moneda_simbolo" value="<?= htmlspecialchars($config['moneda_simbolo'] ?? '$', ENT_QUOTES, 'UTF-8') ?>" required>
                            <small class="text-muted">Ej: Q, $, €, S/.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Impuesto General (%)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="impuesto_porcentaje" value="<?= htmlspecialchars($config['impuesto_porcentaje'] ?? '13', ENT_QUOTES, 'UTF-8') ?>" step="0.01" min="0" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Porcentaje de IVA predeterminado</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Operación y POS -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="fas fa-boxes me-1 text-warning"></i> Operación, Stock y POS
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Formato de Ticket Térmico</label>
                            <select class="form-select" name="formato_ticket">
                                <option value="80mm" <?= ($config['formato_ticket'] ?? '') === '80mm' ? 'selected' : '' ?>>80 mm (Estándar)</option>
                                <option value="58mm" <?= ($config['formato_ticket'] ?? '') === '58mm' ? 'selected' : '' ?>>58 mm (Compacto)</option>
                                <option value="carta" <?= ($config['formato_ticket'] ?? '') === 'carta' ? 'selected' : '' ?>>Tamaño Carta / A4</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Método de Valoración</label>
                            <select class="form-select" name="metodo_valoracion">
                                <option value="promedio_ponderado" <?= ($config['metodo_valoracion'] ?? '') === 'promedio_ponderado' ? 'selected' : '' ?>>Costo Promedio Ponderado (CPP)</option>
                                <option value="peps" <?= ($config['metodo_valoracion'] ?? '') === 'peps' ? 'selected' : '' ?>>PEPS / FIFO</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="stock_negativo" id="stockNegativo" value="1" <?= ($config['stock_negativo'] ?? '0') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="stockNegativo">
                                    Permitir ventas con stock negativo
                                </label>
                                <small class="text-muted d-block">Si está deshabilitado, el sistema impedirá transacciones cuando no haya existencias suficientes.</small>
                            </div>
                        </div>
                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tolerancia de diferencia en caja</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="caja_diferencia_tolerada"
                                       value="<?= htmlspecialchars($config['caja_diferencia_tolerada'] ?? '1.00', ENT_QUOTES, 'UTF-8') ?>"
                                       min="0" step="0.01">
                            </div>
                            <small class="text-muted">Diferencia máxima permitida antes de requerir revisión.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Control de cierre</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="caja_requiere_supervisor" id="cajaRequiereSupervisor" value="1" <?= ($config['caja_requiere_supervisor'] ?? '1') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="cajaRequiereSupervisor">Requerir supervisor si se excede la tolerancia</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end mb-4">
                <button type="submit" class="btn btn-primary btn-lg px-4">
                    <i class="fas fa-save me-1"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>

    <!-- Panel lateral con Respaldo y Versión -->
    <div class="col-lg-4">
        <!-- Respaldo SQL -->
        <div class="card shadow-sm border-0 bg-success bg-opacity-10 mb-4">
            <div class="card-body">
                <h5 class="card-title text-success"><i class="fas fa-database me-2"></i>Copia de Seguridad</h5>
                <p class="card-text text-muted small">
                    Descargue una copia de seguridad completa de la base de datos (tablas, catálogos, transacciones e historial) en formato <code>.sql</code> estándar para MariaDB/MySQL.
                </p>
                <a href="<?= APP_URL ?>/configuracion/respaldo" class="btn btn-success w-100">
                    <i class="fas fa-download me-1"></i> Generar Respaldo Ahora
                </a>
            </div>
        </div>

        <!-- Información del Sistema -->
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <i class="fas fa-info-circle me-1 text-info"></i> Información del Entorno
            </div>
            <div class="card-body small">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><strong>Sistema:</strong> <?= APP_NAME ?></li>
                    <li class="mb-2"><strong>Versión:</strong> <?= htmlspecialchars($config['version_sistema'] ?? '1.0.0', ENT_QUOTES, 'UTF-8') ?></li>
                    <li class="mb-2"><strong>PHP:</strong> <?= PHP_VERSION ?></li>
                    <li class="mb-2"><strong>Motor BD:</strong> MySQL / MariaDB (PDO)</li>
                    <li class="mb-2"><strong>Base de Datos:</strong> <code><?= DB_NAME ?></code></li>
                    <li><strong>Servidor Web:</strong> <?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'Apache', ENT_QUOTES, 'UTF-8') ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>

