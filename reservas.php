<?php
require_once __DIR__ . '/backend/includes/conexion.php';
require_once __DIR__ . '/backend/includes/sesion.php';
verificarSesion(false);
$nombrePagina = 'Reservas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reservas & Recepción · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="/sistema_hotel/frontend/css/dashboard.css?v=<?= time() ?>">
<link rel="stylesheet" href="/sistema_hotel/frontend/css/reservas.css?v=<?= time() ?>">
<style>
    .tab-btn {
        padding: 10px 18px;
        border-radius: var(--radius-sm);
        font-weight: 600;
        font-size: 13.5px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: inherit;
    }
    .tab-btn.activa {
        background: #111111;
        color: var(--gold);
        border: 1px solid var(--gold);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .tab-btn.inactiva {
        background: var(--bg-card);
        color: var(--text-secondary);
        border: 1px solid var(--border);
    }
    .tab-btn.inactiva:hover {
        border-color: var(--gold);
        color: var(--text-dark);
    }
</style>
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/backend/includes/sidebar.php'; ?>
    <?php require __DIR__ . '/backend/includes/navbar.php'; ?>

    <main class="contenido">
        <header class="contenido-header">
            <div>
                <h2>Gestión de Reservas & Recepción</h2>
                <p>Control de estancias activas (Check-in / Check-out) y registro de nuevas reservas</p>
            </div>
            <div style="display:flex; gap:10px;">
                <button class="tab-btn activa" id="btnTabRecepcion" type="button">🏨 Recepción Activa (En Casa / Llegadas)</button>
                <button class="tab-btn inactiva" id="btnTabNuevaReserva" type="button">➕ Crear Nueva Reserva</button>
            </div>
        </header>

        <div id="alertaReservas" class="alerta" style="display:none;"></div>

        <!-- SECCIÓN 1: RECEPCIÓN ACTIVA (Check-in & Check-out) -->
        <section id="seccionRecepcion" class="panel" style="display:block;">
            <div class="panel-toolbar" style="margin-bottom:20px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <input type="search" id="buscarRecepcion" placeholder="Buscar por huésped, cédula o habitación..." style="flex:1; min-width:280px; padding:10px; border:1px solid var(--border); border-radius:var(--radius-sm);">
                <select id="filtroEstadoRecepcion" style="padding:10px; border:1px solid var(--border); border-radius:var(--radius-sm); font-family:inherit;">
                    <option value="">Todas las estancias operativas</option>
                    <option value="Confirmada">🟢 Huéspedes en casa (Confirmada)</option>
                    <option value="Pendiente">🟡 Llegadas esperadas (Pendiente)</option>
                </select>
            </div>

            <div class="tabla-responsive">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Habitación</th>
                            <th>Huésped</th>
                            <th>Check-in → Check-out</th>
                            <th>Saldo Total</th>
                            <th>Estado</th>
                            <th style="text-align:right;">Operación Front Desk</th>
                        </tr>
                    </thead>
                    <tbody id="tablaRecepcion">
                        <tr><td colspan="7" class="tabla-vacia">Cargando datos de recepción...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- SECCIÓN 2: CREAR NUEVA RESERVA (Oculta por defecto) -->
        <section id="seccionNuevaReserva" class="reservas-grid" style="display:none;">
            <div class="panel">
                <h3>1. Rango de fechas</h3>
                <div class="fila-fechas">
                    <div>
                        <label for="fechaIngreso">Check-in</label>
                        <input type="date" id="fechaIngreso" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div>
                        <label for="fechaSalida">Check-out</label>
                        <input type="date" id="fechaSalida" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <button class="btn-oro" id="btnBuscarDisponibilidad" style="padding:10px 20px;">Buscar</button>
                </div>

                <h3>2. Habitaciones disponibles</h3>
                <div id="listaDisponibles" class="lista-habitaciones">
                    <p class="tabla-vacia" style="grid-column:1/-1;">Seleccione fechas y busque disponibilidad.</p>
                </div>
            </div>

            <div class="panel">
                <h3>3. Huésped</h3>
                <input type="search" id="buscarClienteReserva" placeholder="Buscar por cédula o nombre...">
                <div id="listaClientesReserva" class="lista-clientes"></div>
                <div style="margin-top:14px; text-align:center; border-top:1px dashed var(--border); padding-top:12px;">
                    <button class="btn-secundario" id="btnNuevoClienteReserva" style="width:100%; font-size:13px;">Registrar nuevo huésped</button>
                </div>

                <div id="resumenReserva" class="resumen-reserva" style="display:none;">
                    <h3 style="color:var(--gold); margin-bottom:14px;">4. Resumen</h3>
                    <p><strong>Huésped:</strong> <span id="resCliente"></span></p>
                    <p><strong>Habitación:</strong> <span id="resHabitacion"></span></p>
                    <p><strong>Fechas:</strong> <span id="resFechas"></span></p>
                    <p><strong>Noches:</strong> <span id="resNoches"></span></p>
                    <p class="resumen-total"><strong>Total:</strong> <span>$<span id="resTotal">0.00</span></span></p>

                    <div style="margin:16px 0;">
                        <label for="estadoReserva">Estado inicial</label>
                        <select id="estadoReserva" required>
                            <option value="Confirmada">Confirmada (Huésped en casa / Pagado)</option>
                            <option value="Pendiente">Pendiente (Reservado)</option>
                        </select>
                    </div>

                    <button class="btn-oro" id="btnConfirmarReserva" style="width:100%; padding:14px; font-size:14px; font-weight:700; justify-content:center;">
                        Confirmar Reserva
                    </button>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- Modal Nuevo Huésped -->
<div class="modal-fondo" id="modalClienteReserva">
    <div class="modal">
        <h3>Registrar Huésped</h3>
        <form id="formClienteReserva">
            <div style="margin-bottom:14px;">
                <label>Cédula</label>
                <input type="text" id="cedula" name="cedula" class="valida-cedula" maxlength="13" required>
            </div>
            <div class="grid-2" style="margin-bottom:14px;">
                <div><label>Nombres</label><input type="text" id="nombres" name="nombres" maxlength="100" required></div>
                <div><label>Apellidos</label><input type="text" id="apellidos" name="apellidos" maxlength="100" required></div>
            </div>
            <div style="margin-bottom:14px;">
                <label>Correo electrónico</label>
                <input type="email" id="correo" name="correo" class="valida-correo" maxlength="100" required>
            </div>
            <div style="margin-bottom:14px;">
                <label>Teléfono</label>
                <input type="text" id="telefono" name="telefono" maxlength="20">
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn-secundario" id="btnCancelarClienteReserva">Cancelar</button>
                <button type="submit" class="btn-oro">Guardar y Seleccionar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Checkout (Recepción Front Desk) -->
<div class="modal-fondo" id="modalCheckout">
    <div class="modal" style="max-width: 650px;">
        <input type="hidden" id="checkoutIdReserva">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom: 16px; border-bottom: 1px solid var(--border); padding-bottom: 14px;">
            <div style="width:40px; height:40px; background:var(--gold); border-radius:8px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:20px; font-weight:bold;">🏨</div>
            <div>
                <h3 style="margin:0; font-size:18px;">Liquidación de Estancia (Check-out)</h3>
                <span style="font-size:12px; color:var(--text-muted);">Revisión final de cuenta de habitación y cobro de servicios</span>
            </div>
        </div>

        <div style="background: var(--bg-main); padding: 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13.5px;">
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                <div><strong>Huésped:</strong> <span id="checkoutHuesped" style="color:var(--text-dark);"></span></div>
                <div><strong>Habitación:</strong> <span id="checkoutHabitacion" style="font-weight:600; color:var(--gold);"></span></div>
                <div><strong>Check-in:</strong> <span id="checkoutIngreso"></span></div>
                <div><strong>Check-out:</strong> <span id="checkoutSalida"></span></div>
            </div>
        </div>

        <h4 style="margin-bottom: 10px; font-size: 14px; color: var(--text-dark);">1. Tarifa Base de Alojamiento</h4>
        <div style="display:flex; justify-content:space-between; padding: 10px 14px; background: #fff; border: 1px solid var(--border); border-radius: 6px; margin-bottom: 16px; font-size: 13.5px;">
            <span>Estancia contratada (<span id="checkoutNoches"></span> noches)</span>
            <strong id="checkoutMontoHabitacion">$0.00</strong>
        </div>

        <h4 style="margin-bottom: 10px; font-size: 14px; color: var(--text-dark);">2. Desglose de Consumos y Servicios Cargados</h4>
        <div class="tabla-responsive" style="max-height: 180px; overflow-y: auto; margin-bottom: 16px; border: 1px solid var(--border); border-radius: 6px;">
            <table class="tabla" style="margin:0;">
                <thead>
                    <tr style="background: #F9FAFB;">
                        <th style="padding: 8px 12px;">Concepto / Servicio</th>
                        <th style="padding: 8px 12px; text-align:center;">Cant.</th>
                        <th style="padding: 8px 12px; text-align:right;">P. Unit</th>
                        <th style="padding: 8px 12px; text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody id="tablaCheckoutServicios">
                </tbody>
            </table>
        </div>

        <div style="background: #111111; color: #fff; padding: 18px; border-radius: 8px; display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
            <div>
                <div style="font-size:12px; color:rgba(255,255,255,0.6); text-transform:uppercase; letter-spacing:1px;">Saldo Total a Liquidar</div>
                <div style="font-size:11px; color:var(--gold); margin-top:2px;">Tarifa Alojamiento + Consumos Cargados</div>
            </div>
            <div style="font-size:24px; font-weight:700; color:var(--gold);" id="checkoutTotalGeneral">$0.00</div>
        </div>

        <div class="modal-acciones">
            <button type="button" class="btn-secundario" id="btnCancelarCheckout">Cancelar</button>
            <button type="button" class="btn-oro" id="btnConfirmarCheckout">✅ Procesar Pago & Confirmar Salida (Check-out)</button>
        </div>
    </div>
</div>

<script src="/sistema_hotel/frontend/js/validaciones.js?v=<?= time() ?>"></script>
<script src="/sistema_hotel/frontend/js/reservas.js?v=<?= time() ?>"></script>
</body>
</html>
