<?php
require_once __DIR__ . '/backend/includes/conexion.php';
require_once __DIR__ . '/backend/includes/sesion.php';
verificarSesion(false);

$nombrePagina = 'Dashboard';
$pdo = obtenerConexion();

$mesActual  = (int)date('m');
$anioActual = (int)date('Y');

// Estadísticas de habitaciones
$statsHab = $pdo->query(
    'SELECT 
        SUM(CASE WHEN h.estado = "Mantenimiento" THEN 1 ELSE 0 END) AS mantenimiento,
        SUM(CASE 
            WHEN h.estado != "Mantenimiento" AND EXISTS (
                SELECT 1 FROM RESERVA r 
                WHERE r.id_habitacion = h.id_habitacion 
                  AND r.estado = "Confirmada" 
                  AND CURRENT_DATE >= r.fecha_ingreso 
                  AND CURRENT_DATE < r.fecha_salida
            ) THEN 1 ELSE 0 END) AS ocupadas,
        SUM(CASE 
            WHEN h.estado != "Mantenimiento" AND NOT EXISTS (
                SELECT 1 FROM RESERVA r 
                WHERE r.id_habitacion = h.id_habitacion 
                  AND r.estado = "Confirmada" 
                  AND CURRENT_DATE >= r.fecha_ingreso 
                  AND CURRENT_DATE < r.fecha_salida
            ) THEN 1 ELSE 0 END) AS disponibles,
        COUNT(*) AS total
     FROM HABITACION h'
)->fetch();

$disponibles   = (int)($statsHab['disponibles'] ?? 0);
$ocupadas      = (int)($statsHab['ocupadas'] ?? 0);
$mantenimiento = (int)($statsHab['mantenimiento'] ?? 0);
$totalHab      = (int)($statsHab['total'] ?? 0);
$operativas    = $totalHab - $mantenimiento;
$tasaOcupacion = $operativas > 0 ? round(($ocupadas / $operativas) * 100) : 0;

// Balance Económico del Mes
$ingresosMes = (float)$pdo->query(
    "SELECT COALESCE(SUM(total), 0) AS total FROM RESERVA 
     WHERE estado IN ('Confirmada', 'Finalizada') 
       AND MONTH(fecha_ingreso) = $mesActual AND YEAR(fecha_ingreso) = $anioActual"
)->fetch()['total'];

$gastosMes = (float)$pdo->query(
    "SELECT COALESCE(SUM(monto), 0) AS total FROM GASTOS 
     WHERE MONTH(fecha) = $mesActual AND YEAR(fecha) = $anioActual"
)->fetch()['total'];

$beneficioNeto = $ingresosMes - $gastosMes;

// Reservas Recientes
$reservasRecientes = $pdo->query(
    'SELECT r.*, c.nombres, c.apellidos, h.numero AS habitacion_numero, t.nombre AS tipo_nombre
     FROM RESERVA r
     INNER JOIN CLIENTE c    ON c.id_cliente = r.id_cliente
     INNER JOIN HABITACION h ON h.id_habitacion = r.id_habitacion
     INNER JOIN TIPO t       ON t.id_tipo = h.id_tipo
     ORDER BY r.id_reserva DESC
     LIMIT 8'
)->fetchAll();

$meses = ['', 'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="/sistema_hotel/frontend/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/backend/includes/sidebar.php'; ?>
    <?php require __DIR__ . '/backend/includes/navbar.php'; ?>

    <main class="contenido">
        <header class="contenido-header">
            <div>
                <h2>Panel de Control</h2>
                <p>Resumen operativo · <?= $meses[$mesActual] . ' ' . $anioActual ?></p>
            </div>
            <a href="/sistema_hotel/reservas.php" class="btn-oro">Nueva Reserva</a>
        </header>

        <section class="tarjetas">
            <div class="tarjeta tarjeta-oro">
                <div class="tarjeta-icono">%</div>
                <div>
                    <div class="tarjeta-valor"><?= $tasaOcupacion ?>%</div>
                    <div class="tarjeta-label">Tasa de Ocupación</div>
                </div>
            </div>
            <div class="tarjeta tarjeta-verde">
                <div class="tarjeta-icono">$</div>
                <div>
                    <div class="tarjeta-valor">$<?= number_format($ingresosMes, 2) ?></div>
                    <div class="tarjeta-label">Ingresos del Mes</div>
                </div>
            </div>
            <div class="tarjeta tarjeta-roja">
                <div class="tarjeta-icono">−</div>
                <div>
                    <div class="tarjeta-valor">$<?= number_format($gastosMes, 2) ?></div>
                    <div class="tarjeta-label">Gastos del Mes</div>
                </div>
            </div>
            <div class="tarjeta <?= $beneficioNeto >= 0 ? 'tarjeta-verde' : 'tarjeta-roja' ?>">
                <div class="tarjeta-icono">=</div>
                <div>
                    <div class="tarjeta-valor">$<?= number_format($beneficioNeto, 2) ?></div>
                    <div class="tarjeta-label">Beneficio Neto</div>
                </div>
            </div>
        </section>

        <section class="tarjetas-secundarias" style="margin-bottom: 28px;">
            <div class="tarjeta">
                <div class="tarjeta-icono" style="background:var(--success-bg); color:var(--success); font-weight:700;"><?= $disponibles ?></div>
                <div><div class="tarjeta-label">Disponibles</div></div>
            </div>
            <div class="tarjeta">
                <div class="tarjeta-icono" style="background:var(--info-bg); color:var(--info); font-weight:700;"><?= $ocupadas ?></div>
                <div><div class="tarjeta-label">Ocupadas</div></div>
            </div>
            <div class="tarjeta">
                <div class="tarjeta-icono" style="background:var(--warning-bg); color:var(--warning); font-weight:700;"><?= $mantenimiento ?></div>
                <div><div class="tarjeta-label">Mantenimiento</div></div>
            </div>
            <div class="tarjeta">
                <div class="tarjeta-icono" style="background:#F3F4F6; color:var(--text-dark); font-weight:700;"><?= $totalHab ?></div>
                <div><div class="tarjeta-label">Total Habitaciones</div></div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-toolbar">
                <h3 style="margin:0;">Reservas Recientes</h3>
                <a href="/sistema_hotel/historial.php" class="btn-secundario">Ver historial completo</a>
            </div>
            <div class="tabla-responsive">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>N.°</th>
                            <th>Huésped</th>
                            <th>Habitación</th>
                            <th>Ingreso</th>
                            <th>Salida</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th style="text-align:right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reservasRecientes)): ?>
                            <tr><td colspan="8" class="tabla-vacia">No hay reservas registradas.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reservasRecientes as $r): ?>
                                <tr>
                                    <td style="font-weight:600; color:var(--text-dark);">#<?= str_pad((string)$r['id_reserva'], 4, '0', STR_PAD_LEFT) ?></td>
                                    <td style="font-weight:500; color:var(--text-dark);"><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></td>
                                    <td><?= htmlspecialchars($r['habitacion_numero']) ?> · <?= htmlspecialchars($r['tipo_nombre']) ?></td>
                                    <td><?= htmlspecialchars($r['fecha_ingreso']) ?></td>
                                    <td><?= htmlspecialchars($r['fecha_salida']) ?></td>
                                    <td style="font-weight:600;">$<?= number_format((float)$r['total'], 2) ?></td>
                                    <td><span class="badge badge-<?= strtolower($r['estado']) ?>"><?= htmlspecialchars($r['estado']) ?></span></td>
                                    <td style="text-align:right;">
                                        <?php if ($r['estado'] === 'Finalizada'): ?>
                                            <a href="/sistema_hotel/backend/includes/generar_factura.php?id_reserva=<?= (int)$r['id_reserva'] ?>" target="_blank" class="btn-secundario" style="padding:5px 12px; font-size:12px;">Factura</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script src="/sistema_hotel/frontend/js/validaciones.js?v=<?= time() ?>"></script>
</body>
</html>
