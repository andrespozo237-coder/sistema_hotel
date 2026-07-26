<?php
// generar_factura.php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';

verificarSesion(false);

$pdo = obtenerConexion();
$id  = filter_var($_GET['id_reserva'] ?? '', FILTER_VALIDATE_INT);

if (!$id) {
    die('ID de reserva inválido.');
}

$stmt = $pdo->prepare(
    'SELECT r.*, c.nombres, c.apellidos, c.cedula, c.correo, c.telefono,
            h.numero AS habitacion_numero, t.nombre AS tipo_nombre, t.precio AS tipo_precio
     FROM RESERVA r
     INNER JOIN CLIENTE c    ON c.id_cliente = r.id_cliente
     INNER JOIN HABITACION h ON h.id_habitacion = r.id_habitacion
     INNER JOIN TIPO t       ON t.id_tipo = h.id_tipo
     WHERE r.id_reserva = :id'
);
$stmt->execute(['id' => $id]);
$reserva = $stmt->fetch();

if (!$reserva) {
    die('La reserva solicitada no existe en el sistema.');
}

$noches = max(1, (new DateTime($reserva['fecha_ingreso']))->diff(new DateTime($reserva['fecha_salida']))->days);
$precioBase = $noches * (float)$reserva['tipo_precio'];
$esCancelada = ($reserva['estado'] === 'Cancelada');
$stmtSrv = $pdo->prepare('
    SELECT rs.id_servicio, s.nombre, rs.cantidad, rs.precio_unitario AS precio, rs.subtotal 
    FROM RESERVA_SERVICIO rs 
    INNER JOIN SERVICIO s ON s.id_servicio = rs.id_servicio 
    WHERE rs.id_reserva = :id
');
$stmtSrv->execute(['id' => $id]);
$serviciosConsumidos = $stmtSrv->fetchAll();
$montoServicios = (float)($reserva['monto_servicios'] ?? 0);
$totalOriginal = (float)($reserva['total'] ?? 0);
$subtotalAlojamiento = $totalOriginal - $montoServicios;
$totalPagar = $esCancelada ? round($totalOriginal * 0.30, 2) : $totalOriginal;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Factura de Estancia #<?= htmlspecialchars((string)$reserva['id_reserva']) ?> · Hotel Bellavista</title>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
    * { box-sizing: border-box; }
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        background: #F5F5F5;
        margin: 0;
        padding: 40px 20px;
        color: #374151;
    }
    .invoice-wrapper {
        max-width: 800px;
        margin: 0 auto;
        background: #ffffff;
        border-radius: 12px;
        padding: 48px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid #E5E7EB;
        position: relative;
    }
    .invoice-wrapper::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: #C6A962; /* Dorado */
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }
    .header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        border-bottom: 1px solid #E5E7EB;
        padding-bottom: 28px;
        margin-bottom: 32px;
    }
    .hotel-brand {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .hotel-icon {
        width: 44px;
        height: 44px;
        background: #C6A962;
        color: #fff;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        font-weight: 800;
    }
    .hotel-info h1 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: #111111;
        letter-spacing: 1px;
    }
    .hotel-info p {
        margin: 4px 0 0;
        font-size: 11px;
        color: #6B7280;
        text-transform: uppercase;
        letter-spacing: 1.5px;
    }
    .invoice-meta {
        text-align: right;
    }
    .invoice-meta h2 {
        margin: 0;
        font-size: 18px;
        color: #111111;
        font-weight: 700;
    }
    .invoice-meta p {
        margin: 4px 0 0;
        font-size: 13px;
        color: #6B7280;
    }
    .badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 8px;
    }
    .badge-confirmada, .badge-finalizada { background: #F0FDF4; color: #16A34A; border: 1px solid rgba(22, 163, 74, 0.2); }
    .badge-cancelada { background: #FEF2F2; color: #DC2626; border: 1px solid rgba(220, 38, 38, 0.2); }
    .badge-desactivada { background: #E5E7EB; color: #4B5563; border: 1px solid rgba(107, 114, 128, 0.2); text-decoration: line-through; }
    .badge-pendiente { background: #FFFBEB; color: #D97706; border: 1px solid rgba(217, 119, 6, 0.2); }
    
    .section {
        margin-bottom: 32px;
    }
    .section-title {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        color: #6B7280;
        margin-bottom: 12px;
        border-bottom: 1px solid #E5E7EB;
        padding-bottom: 6px;
    }
    .grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    .info-box {
        background: #F9FAFB;
        padding: 16px;
        border-radius: 8px;
        border: 1px solid #E5E7EB;
        font-size: 13.5px;
    }
    .info-box div {
        margin-bottom: 6px;
    }
    .info-box div:last-child {
        margin-bottom: 0;
    }
    .info-box strong {
        color: #111111;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8px;
    }
    th {
        text-align: left;
        padding: 10px 14px;
        background: #F9FAFB;
        color: #6B7280;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #E5E7EB;
    }
    th:last-child { text-align: right; }
    td {
        padding: 14px;
        border-bottom: 1px solid #F3F4F6;
        font-size: 14px;
        color: #374151;
    }
    td:last-child { text-align: right; font-weight: 600; color: #111111; }
    
    .totals-area {
        margin-top: 24px;
        display: flex;
        justify-content: flex-end;
    }
    .totals-box {
        width: 300px;
        background: #F9FAFB;
        padding: 16px;
        border-radius: 8px;
        border: 1px solid #E5E7EB;
    }
    .totals-row {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
        font-size: 13.5px;
        color: #6B7280;
    }
    .totals-row.grand-total {
        border-top: 1px solid #D1D5DB;
        margin-top: 8px;
        padding-top: 12px;
        font-size: 16px;
        font-weight: 700;
        color: #111111;
    }
    .totals-row.grand-total span:last-child {
        color: #C6A962;
    }
    
    .footer-note {
        margin-top: 40px;
        text-align: center;
        font-size: 12px;
        color: #6B7280;
        border-top: 1px solid #E5E7EB;
        padding-top: 20px;
    }
    .btn-print {
        margin-top: 24px;
        display: block;
        width: 100%;
        background: #111111;
        color: #ffffff;
        border: none;
        padding: 14px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s;
        font-family: inherit;
    }
    .btn-print:hover {
        background: #C6A962;
    }
    @media print {
        body { background: #ffffff; padding: 0; }
        .invoice-wrapper { box-shadow: none; border: none; padding: 0; }
        .btn-print { display: none; }
    }
</style>
</head>
<body>
<div class="invoice-wrapper">
    <div class="header">
        <div class="hotel-brand">
            <div class="hotel-icon">H</div>
            <div class="hotel-info">
                <h1>HOTEL BELLAVISTA</h1>
                <p>Luxury Resort & Spa</p>
            </div>
        </div>
        <div class="invoice-meta">
            <h2>FACTURA #<?= str_pad((string)$reserva['id_reserva'], 6, '0', STR_PAD_LEFT) ?></h2>
            <p>Fecha de Emisión: <?= date('d/m/Y') ?></p>
            <span class="badge badge-<?= strtolower($reserva['estado']) ?>"><?= htmlspecialchars($reserva['estado']) ?></span>
        </div>
    </div>

    <?php if ($reserva['estado'] === 'Desactivada'): ?>
    <div style="background: #F3F4F6; border: 1px dashed #6B7280; color: #4B5563; padding: 12px; border-radius: 8px; text-align: center; font-weight: 600; font-size: 13px; margin-bottom: 24px;">
        ⚠️ ESTA FACTURA HA SIDO DESACTIVADA / ANULADA DEL REGISTRO OPERATIVO
    </div>
    <?php endif; ?>

    <div class="section">
        <div class="grid-2">
            <div>
                <div class="section-title">Huésped Titular</div>
                <div class="info-box">
                    <div><strong>Nombre:</strong> <?= htmlspecialchars($reserva['nombres'] . ' ' . $reserva['apellidos']) ?></div>
                    <div><strong>Doc. Identidad:</strong> <?= htmlspecialchars($reserva['cedula']) ?></div>
                    <div><strong>Email:</strong> <?= htmlspecialchars($reserva['correo']) ?></div>
                    <div><strong>Teléfono:</strong> <?= htmlspecialchars($reserva['telefono'] ?? 'No especificado') ?></div>
                </div>
            </div>
            <div>
                <div class="section-title">Detalle de Alojamiento</div>
                <div class="info-box">
                    <div><strong>Habitación:</strong> N.° <?= htmlspecialchars($reserva['habitacion_numero']) ?> (<?= htmlspecialchars($reserva['tipo_nombre']) ?>)</div>
                    <div><strong>Check-in:</strong> <?= htmlspecialchars($reserva['fecha_ingreso']) ?></div>
                    <div><strong>Check-out:</strong> <?= htmlspecialchars($reserva['fecha_salida']) ?></div>
                    <div><strong>Duración:</strong> <?= (int)$noches ?> noche(s)</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Desglose de Cargos</div>
        <table>
            <thead>
                <tr>
                    <th>Descripción del Servicio</th>
                    <th>Noches / Cant.</th>
                    <th>Tarifa por Noche</th>
                    <th>Importe</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Alojamiento — <?= htmlspecialchars($reserva['tipo_nombre']) ?></strong><br>
                        <span style="font-size:12px; color:#6B7280;">Habitación N.° <?= htmlspecialchars($reserva['habitacion_numero']) ?> · Estancia estándar</span>
                    </td>
                    <td><?= (int)$noches ?></td>
                    <td>$<?= number_format((float)$reserva['tipo_precio'], 2) ?></td>
                    <td>$<?= number_format($subtotalAlojamiento, 2) ?></td>
                </tr>
                <?php if (!empty($serviciosConsumidos)): ?>
                    <?php foreach ($serviciosConsumidos as $serv): ?>
                    <tr>
                        <td>
                            <strong><?= in_array(($serv['id_servicio'] ?? ''), ['SYS_ECI', 'SYS_ECO']) ? htmlspecialchars($serv['nombre']) : 'Servicio Adicional — ' . htmlspecialchars($serv['nombre']) ?></strong><br>
                            <span style="font-size:12px; color:#6B7280;"><?= in_array(($serv['id_servicio'] ?? ''), ['SYS_ECI', 'SYS_ECO']) ? 'Ajuste oficial registrado en recepción según política del hotel' : 'Cargo registrado en checkout' ?></span>
                        </td>
                        <td><?= (int)$serv['cantidad'] ?></td>
                        <td>$<?= number_format((float)$serv['precio'], 2) ?></td>
                        <td>$<?= number_format((float)$serv['subtotal'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php elseif ($subtotalAlojamiento != $precioBase && !$esCancelada): ?>
                <tr>
                    <td>
                        <strong>Ajuste de Tarifa / Servicios Adicionales</strong><br>
                        <span style="font-size:12px; color:#6B7280;">Ajuste neto registrado según consumos o condiciones de reserva</span>
                    </td>
                    <td>1</td>
                    <td>$<?= number_format($subtotalAlojamiento - $precioBase, 2) ?></td>
                    <td>$<?= number_format($subtotalAlojamiento - $precioBase, 2) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($esCancelada): ?>
                <tr>
                    <td style="color:#DC2626;">
                        <strong>Penalidad por Cancelación (30%)</strong><br>
                        <span style="font-size:12px; color:#6B7280;">Retención aplicada conforme a la política de cancelación anticipada</span>
                    </td>
                    <td>1</td>
                    <td style="color:#DC2626;">-$<?= number_format($totalOriginal * 0.70, 2) ?></td>
                    <td style="color:#DC2626;">-$<?= number_format($totalOriginal * 0.70, 2) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="totals-area">
            <div class="totals-box">
                <div class="totals-row">
                    <span>Subtotal Alojamiento:</span>
                    <span>$<?= number_format($subtotalAlojamiento, 2) ?></span>
                </div>
                <?php if ($montoServicios > 0): ?>
                <div class="totals-row">
                    <span>Subtotal Servicios Extras:</span>
                    <span>$<?= number_format($montoServicios, 2) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($esCancelada): ?>
                <div class="totals-row" style="color:#DC2626;">
                    <span>Descuento / No consumido (70%):</span>
                    <span>-$<?= number_format($totalOriginal * 0.70, 2) ?></span>
                </div>
                <?php endif; ?>
                <div class="totals-row">
                    <span>Impuestos (Incluidos):</span>
                    <span>$0.00</span>
                </div>
                <div class="totals-row grand-total">
                    <span>TOTAL A PAGAR:</span>
                    <span>$<?= number_format($totalPagar, 2) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-note">
        <p>Gracias por elegir Hotel Bellavista. Esperamos haberle brindado una experiencia excepcional.</p>
        <p style="font-size: 11px; margin-top: 4px;">Este documento es un comprobante electrónico válido dentro de nuestras instalaciones.</p>
    </div>

    <button class="btn-print" onclick="window.print()">Imprimir Factura</button>
</div>
<?php if (isset($_GET['auto']) && $_GET['auto'] == '1'): ?>
<script>
    window.addEventListener('load', () => {
        setTimeout(() => {
            window.print();
        }, 500);
    });
</script>
<?php endif; ?>
</body>
</html>
