<?php
require_once __DIR__ . '/backend/includes/conexion.php';
require_once __DIR__ . '/backend/includes/sesion.php';
verificarSesion(false);
$nombrePagina = 'Servicios';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Servicios · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="/sistema_hotel/frontend/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/backend/includes/sidebar.php'; ?>
    <?php require __DIR__ . '/backend/includes/navbar.php'; ?>

    <main class="contenido">
        <header class="contenido-header">
            <div>
                <h2>Catálogo de Servicios</h2>
                <p>Servicios adicionales ofrecidos a los huéspedes</p>
            </div>
            <div style="display:flex; gap:10px;">
                <button class="btn-secundario" id="btnCargarHabitacion" style="border: 1px solid var(--gold); color: var(--gold); font-weight:600;">🛎️ Cargar a Habitación</button>
                <button class="btn-oro" id="btnNuevoServicio">+ Añadir Servicio</button>
            </div>
        </header>

        <section class="panel">
            <div class="panel-toolbar">
                <input type="search" id="buscarServicio" placeholder="Buscar servicio..." style="max-width:380px;">
            </div>
            <div id="alertaServicio" class="alerta" style="display:none;"></div>
            <div class="grid-cards" id="contenedorServicios">
                <div style="grid-column:1/-1; text-align:center; padding:40px; color:var(--text-muted);">Cargando...</div>
            </div>
        </section>
    </main>
</div>

<!-- Modal Servicio -->
<div class="modal-fondo" id="modalServicio">
    <div class="modal">
        <h3 id="tituloModalServicio">Añadir Servicio</h3>
        <form id="formServicio">
            <input type="hidden" name="id_servicio" id="inputIdServicio">
            <div style="margin-bottom:16px;">
                <label>Nombre del servicio</label>
                <input type="text" name="nombre" id="inputNombreServicio" placeholder="Ej: Spa & Masaje 60min" required maxlength="100">
            </div>
            <div style="margin-bottom:16px;">
                <label>Descripción</label>
                <textarea name="descripcion" id="inputDescServicio" rows="3" placeholder="Descripción del servicio..." maxlength="255"></textarea>
            </div>
            <div style="margin-bottom:16px;">
                <label>Precio (USD)</label>
                <input type="number" name="precio" id="inputPrecioServicio" placeholder="0.00" step="0.01" min="0.01" required>
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn-secundario" id="btnCerrarModalServicio">Cancelar</button>
                <button type="submit" class="btn-oro">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Cargar Servicio a Habitación -->
<div class="modal-fondo" id="modalCargarServicio">
    <div class="modal" style="max-width: 520px;">
        <h3>Cargar Consumo a Habitación / Huésped</h3>
        <p style="font-size:13px; color:var(--text-muted); margin-top:-4px; margin-bottom:16px;">Seleccione la habitación en estancia activa y el servicio consumido para sumarlo a su cuenta.</p>
        <form id="formCargarServicio">
            <div style="margin-bottom:16px;">
                <label>Habitación / Huésped en Estancia (Activos)</label>
                <select name="id_reserva" id="selectReservaActiva" required style="width:100%; padding:10px; border:1px solid var(--border); border-radius:var(--radius-sm); font-size:13.5px; font-family:inherit;">
                    <option value="">Cargando habitaciones...</option>
                </select>
            </div>
            <div style="margin-bottom:16px;">
                <label>Servicio Consumido</label>
                <select name="id_servicio" id="selectServicioCargar" required style="width:100%; padding:10px; border:1px solid var(--border); border-radius:var(--radius-sm); font-size:13.5px; font-family:inherit;">
                    <option value="">Seleccione servicio...</option>
                </select>
            </div>
            <div style="margin-bottom:20px;">
                <label>Cantidad / Raciones</label>
                <input type="number" name="cantidad" id="inputCantCargar" value="1" min="1" required style="width:100%; padding:10px; border:1px solid var(--border); border-radius:var(--radius-sm); font-size:13.5px; font-family:inherit;">
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn-secundario" id="btnCerrarModalCargar">Cancelar</button>
                <button type="submit" class="btn-oro">Registrar Cargo en Cuenta</button>
            </div>
        </form>
    </div>
</div>

<script src="/sistema_hotel/frontend/js/validaciones.js?v=<?= time() ?>"></script>
<script src="/sistema_hotel/frontend/js/servicios.js?v=<?= time() ?>"></script>
</body>
</html>
