<?php
require_once __DIR__ . '/backend/includes/conexion.php';
require_once __DIR__ . '/backend/includes/sesion.php';
verificarSesion(false);
$nombrePagina = 'Habitaciones';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Habitaciones · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="/sistema_hotel/frontend/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/backend/includes/sidebar.php'; ?>
    <?php require __DIR__ . '/backend/includes/navbar.php'; ?>

    <main class="contenido">
        <header class="contenido-header">
            <div>
                <h2>Habitaciones y Categorías</h2>
                <p>Gestión de tipos de alojamiento e inventario de habitaciones</p>
            </div>
            <div style="display:flex; gap:10px;">
                <button class="btn-secundario" id="btnNuevoTipo">Nueva Categoría</button>
                <button class="btn-oro" id="btnNuevaHabitacion">Nueva Habitación</button>
            </div>
        </header>

        <section class="panel">
            <h3>Categorías de Alojamiento</h3>
            <div id="alertaTipos" class="alerta" style="display:none;"></div>
            <div class="tabla-responsive">
                <table class="tabla">
                    <thead><tr><th>ID</th><th>Nombre</th><th>Precio / Noche</th><th style="text-align:right;">Acciones</th></tr></thead>
                    <tbody id="tablaTipos"><tr><td colspan="4" class="tabla-vacia">Cargando...</td></tr></tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <h3>Inventario de Habitaciones</h3>
            <div id="alertaHabitaciones" class="alerta" style="display:none;"></div>
            <div class="tabla-responsive">
                <table class="tabla">
                    <thead><tr><th>ID</th><th>Número</th><th>Categoría</th><th>Precio</th><th>Estado</th><th style="text-align:right;">Acciones</th></tr></thead>
                    <tbody id="tablaHabitaciones"><tr><td colspan="6" class="tabla-vacia">Cargando...</td></tr></tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Modal Tipo -->
<div class="modal-fondo" id="modalTipo">
    <div class="modal">
        <h3 id="tituloModalTipo">Nueva Categoría</h3>
        <form id="formTipo">
            <input type="hidden" id="id_tipo" name="id_tipo">
            <div style="margin-bottom:16px;">
                <label for="nombreTipo">Nombre de la categoría</label>
                <input type="text" id="nombreTipo" name="nombre" maxlength="50" placeholder="Ej: Suite Ejecutiva" required>
            </div>
            <div style="margin-bottom:16px;">
                <label for="precioTipo">Precio por noche (USD)</label>
                <input type="number" id="precioTipo" name="precio" step="0.01" min="0.01" placeholder="0.00" required>
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn-secundario" id="btnCancelarTipo">Cancelar</button>
                <button type="submit" class="btn-oro">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Habitación -->
<div class="modal-fondo" id="modalHabitacion">
    <div class="modal">
        <h3 id="tituloModalHabitacion">Nueva Habitación</h3>
        <form id="formHabitacion">
            <input type="hidden" id="id_habitacion" name="id_habitacion">
            <div style="margin-bottom:16px;">
                <label for="numeroHabitacion">Número de habitación</label>
                <input type="text" id="numeroHabitacion" name="numero" maxlength="10" placeholder="Ej: 501" required>
            </div>
            <div style="margin-bottom:16px;">
                <label for="tipoHabitacion">Categoría</label>
                <select id="tipoHabitacion" name="id_tipo" required></select>
            </div>
            <div style="margin-bottom:16px;">
                <label for="estadoHabitacion">Estado</label>
                <select id="estadoHabitacion" name="estado" required>
                    <option value="Disponible">Disponible</option>
                    <option value="Mantenimiento">Mantenimiento</option>
                </select>
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn-secundario" id="btnCancelarHabitacion">Cancelar</button>
                <button type="submit" class="btn-oro">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script src="/sistema_hotel/frontend/js/validaciones.js?v=<?= time() ?>"></script>
<script src="/sistema_hotel/frontend/js/catalogo.js?v=<?= time() ?>"></script>
</body>
</html>
