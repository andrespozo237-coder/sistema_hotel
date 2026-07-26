<?php
require_once __DIR__ . '/backend/includes/conexion.php';
require_once __DIR__ . '/backend/includes/sesion.php';
verificarSesion(false);
$nombrePagina = 'Gastos';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gastos · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="/sistema_hotel/frontend/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/backend/includes/sidebar.php'; ?>
    <?php require __DIR__ . '/backend/includes/navbar.php'; ?>

    <main class="contenido">
        <header class="contenido-header">
            <div>
                <h2>Control de Gastos</h2>
                <p>Registro de egresos operativos y suministros</p>
            </div>
            <button class="btn-oro" id="btnNuevoGasto">Registrar Gasto</button>
        </header>

        <section class="tarjetas">
            <div class="tarjeta tarjeta-roja">
                <div class="tarjeta-icono">$</div>
                <div>
                    <div class="tarjeta-valor" id="statTotalMes">$0.00</div>
                    <div class="tarjeta-label">Gastos del Mes</div>
                </div>
            </div>
            <div class="tarjeta tarjeta-amarilla">
                <div class="tarjeta-icono">$</div>
                <div>
                    <div class="tarjeta-valor" id="statTotalAnio">$0.00</div>
                    <div class="tarjeta-label">Acumulado Anual</div>
                </div>
            </div>
            <div class="tarjeta tarjeta-verde">
                <div class="tarjeta-icono">#</div>
                <div>
                    <div class="tarjeta-valor" id="statConteoMes">0</div>
                    <div class="tarjeta-label">Registros del Mes</div>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-toolbar">
                <div style="display:flex; gap:12px; flex:1; flex-wrap:wrap;">
                    <input type="search" id="buscarGasto" placeholder="Buscar por descripción..." style="max-width:320px;">
                    <select id="filtroMes" style="width:140px;">
                        <option value="">Todos los meses</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>"><?= ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'][$m] ?></option>
                        <?php endfor; ?>
                    </select>
                    <select id="filtroAnio" style="width:100px;">
                        <option value="">Año</option>
                        <?php for ($a = (int)date('Y'); $a >= (int)date('Y') - 3; $a--): ?>
                            <option value="<?= $a ?>"><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div id="alertaGasto" class="alerta" style="display:none;"></div>
            <div class="tabla-responsive">
                <table class="tabla">
                    <thead><tr><th>ID</th><th>Descripción</th><th>Área / Habitación</th><th>Fecha</th><th>Monto</th><th style="text-align:right;">Acciones</th></tr></thead>
                    <tbody id="tablaGastos"><tr><td colspan="6" class="tabla-vacia">Cargando...</td></tr></tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Modal Gasto -->
<div class="modal-fondo" id="modalGasto">
    <div class="modal">
        <h3>Registrar Gasto</h3>
        <form id="formGasto">
            <div style="margin-bottom:16px;">
                <label>Área / Habitación del hotel</label>
                <select name="id_habitacion" id="inputHabitacion" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; font-size:14px; background:var(--bg-card); color:var(--text-dark);">
                    <option value="">🏢 General / Instalaciones comunes (Sala, Jardín, etc.)</option>
                </select>
            </div>
            <div style="margin-bottom:16px;">
                <label>Descripción del gasto</label>
                <input type="text" name="descripcion" id="inputDescripcion" placeholder="Ej: Mantenimiento aire acondicionado" required maxlength="150">
            </div>
            <div style="margin-bottom:16px;">
                <label>Monto (USD)</label>
                <input type="number" name="monto" id="inputMonto" placeholder="0.00" step="0.01" min="0.01" required>
            </div>
            <div style="margin-bottom:16px;">
                <label>Fecha</label>
                <input type="date" name="fecha" id="inputFecha" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn-secundario" id="btnCerrarModal">Cancelar</button>
                <button type="submit" class="btn-oro">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script src="/sistema_hotel/frontend/js/validaciones.js?v=<?= time() ?>"></script>
<script src="/sistema_hotel/frontend/js/gastos.js?v=<?= time() ?>"></script>
</body>
</html>
