<?php
require_once __DIR__ . '/backend/includes/conexion.php';
require_once __DIR__ . '/backend/includes/sesion.php';
verificarSesion(false);
$nombrePagina = 'Huéspedes';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Huéspedes · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="/sistema_hotel/frontend/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/backend/includes/sidebar.php'; ?>
    <?php require __DIR__ . '/backend/includes/navbar.php'; ?>

    <main class="contenido">
        <header class="contenido-header">
            <div>
                <h2>Directorio de Huéspedes</h2>
                <p>Registro y gestión de clientes del hotel</p>
            </div>
            <button class="btn-oro" id="btnNuevoCliente">Nuevo Huésped</button>
        </header>

        <section class="panel">
            <div class="panel-toolbar">
                <input type="search" id="buscarCliente" placeholder="Buscar por cédula, nombre o correo..." style="max-width:400px;">
            </div>
            <div id="alertaClientes" class="alerta" style="display:none;"></div>
            <div class="tabla-responsive">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>ID</th><th>Cédula</th><th>Nombre Completo</th><th>Correo</th><th>Teléfono</th><th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaClientes">
                        <tr><td colspan="6" class="tabla-vacia">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Modal Cliente -->
<div class="modal-fondo" id="modalCliente">
    <div class="modal">
        <h3 id="tituloModalCliente">Nuevo Huésped</h3>
        <form id="formCliente">
            <input type="hidden" id="id_cliente" name="id_cliente">
            <div style="margin-bottom:16px;">
                <label for="cedula">Cédula / Identificación</label>
                <input type="text" id="cedula" name="cedula" class="valida-cedula" maxlength="13" required>
            </div>
            <div class="grid-2" style="margin-bottom:16px;">
                <div>
                    <label for="nombres">Nombres</label>
                    <input type="text" id="nombres" name="nombres" maxlength="100" required>
                </div>
                <div>
                    <label for="apellidos">Apellidos</label>
                    <input type="text" id="apellidos" name="apellidos" maxlength="100" required>
                </div>
            </div>
            <div style="margin-bottom:16px;">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" class="valida-correo" maxlength="100" required>
            </div>
            <div style="margin-bottom:16px;">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" maxlength="20">
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn-secundario" id="btnCancelarCliente">Cancelar</button>
                <button type="submit" class="btn-oro">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script src="/sistema_hotel/frontend/js/validaciones.js?v=<?= time() ?>"></script>
<script src="/sistema_hotel/frontend/js/clientes.js?v=<?= time() ?>"></script>
</body>
</html>
