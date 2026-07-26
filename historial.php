<?php
require_once __DIR__ . '/backend/includes/conexion.php';
require_once __DIR__ . '/backend/includes/sesion.php';
verificarSesion(false);
$nombrePagina = 'Historial';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Historial · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="/sistema_hotel/frontend/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/backend/includes/sidebar.php'; ?>
    <?php require __DIR__ . '/backend/includes/navbar.php'; ?>

    <main class="contenido">
        <header class="contenido-header">
            <div>
                <h2>Historial de Reservas</h2>
                <p>Registro completo de estancias, check-ins y cancelaciones</p>
            </div>
            <a href="/sistema_hotel/reservas.php" class="btn-oro">Nueva Reserva</a>
        </header>

        <section class="panel">
            <div class="panel-toolbar">
                <div style="display:flex; gap:12px; flex:1; flex-wrap:wrap;">
                    <input type="search" id="buscarHistorial" placeholder="Buscar por huésped, cédula o habitación..." style="max-width:380px;">
                    <select id="filtroEstado" style="width:170px;">
                        <option value="">Todos los estados</option>
                        <option value="Confirmada">Confirmada</option>
                        <option value="Finalizada">Finalizada</option>
                        <option value="Cancelada">Cancelada</option>
                        <option value="Desactivada">Desactivada</option>
                        <option value="Pendiente">Pendiente</option>
                    </select>
                </div>
            </div>
            <div id="alertaHistorial" class="alerta" style="display:none;"></div>
            <div class="tabla-responsive">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>N.°</th><th>Huésped</th><th>Habitación</th><th>Check-in / Check-out</th><th>Total</th><th>Estado</th><th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaHistorial">
                        <tr><td colspan="7" class="tabla-vacia">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script src="/sistema_hotel/frontend/js/historial.js?v=<?= time() ?>"></script>
</body>
</html>
