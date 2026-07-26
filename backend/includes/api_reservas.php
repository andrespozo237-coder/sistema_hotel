<?php
// api_reservas.php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';

verificarSesion(true);

$pdo    = obtenerConexion();
$accion = $_REQUEST['accion'] ?? '';

switch ($accion) {

    case 'listar':
        $estado = trim($_GET['estado'] ?? '');
        $q      = trim($_GET['q'] ?? '');

        $sql = 'SELECT r.*, c.nombres, c.apellidos, c.cedula, h.numero AS habitacion_numero,
                       t.nombre AS tipo_nombre
                FROM RESERVA r
                INNER JOIN CLIENTE c    ON c.id_cliente = r.id_cliente
                INNER JOIN HABITACION h ON h.id_habitacion = r.id_habitacion
                INNER JOIN TIPO t       ON t.id_tipo = h.id_tipo
                WHERE 1 = 1';
        $params = [];

        if ($estado !== '' && in_array($estado, ['Pendiente', 'Confirmada', 'Cancelada', 'Finalizada', 'Desactivada'], true)) {
            $sql .= ' AND r.estado = :estado';
            $params['estado'] = $estado;
        }
        if ($q !== '') {
            $sql .= ' AND (c.nombres LIKE :q1 OR c.apellidos LIKE :q2 OR c.cedula LIKE :q3 OR h.numero LIKE :q4)';
            $valor = '%' . $q . '%';
            $params['q1'] = $valor;
            $params['q2'] = $valor;
            $params['q3'] = $valor;
            $params['q4'] = $valor;
        }
        $sql .= ' ORDER BY r.id_reserva DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetchAll();
        foreach ($res as &$r) {
            $r['servicios_adicionales'] = json_encode(obtenerServiciosDeReserva($pdo, (int)$r['id_reserva']), JSON_UNESCAPED_UNICODE);
        }
        responderJSON(['exito' => true, 'datos' => $res]);
        break;

    case 'obtener':
        $id = filter_var($_GET['id_reserva'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de reserva inválido.'], 400);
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
            responderJSON(['exito' => false, 'mensaje' => 'Reserva no encontrada.'], 404);
        }
        $reserva['servicios_adicionales'] = json_encode(obtenerServiciosDeReserva($pdo, (int)$reserva['id_reserva']), JSON_UNESCAPED_UNICODE);

        responderJSON(['exito' => true, 'datos' => $reserva]);
        break;

    case 'crear':
        $id_cliente    = filter_var($_POST['id_cliente'] ?? '', FILTER_VALIDATE_INT);
        $id_habitacion = filter_var($_POST['id_habitacion'] ?? '', FILTER_VALIDATE_INT);
        $ingreso       = trim($_POST['fecha_ingreso'] ?? '');
        $salida        = trim($_POST['fecha_salida'] ?? '');
        $estado_inicial= trim($_POST['estado'] ?? 'Confirmada');
        if (!in_array($estado_inicial, ['Pendiente', 'Confirmada'], true)) {
            $estado_inicial = 'Confirmada';
        }

        if (!$id_cliente || !$id_habitacion) {
            responderJSON(['exito' => false, 'mensaje' => 'Debe seleccionar un cliente y una habitación.'], 422);
        }
        if (!validarFecha($ingreso) || !validarFecha($salida) || $salida <= $ingreso) {
            responderJSON(['exito' => false, 'mensaje' => 'Rango de fechas inválido. La salida debe ser posterior al ingreso.'], 422);
        }
        if ($ingreso < date('Y-m-d')) {
            responderJSON(['exito' => false, 'mensaje' => 'La fecha de ingreso no puede ser anterior a la fecha actual.'], 422);
        }
        if ($ingreso > date('Y-m-d')) {
            $estado_inicial = 'Pendiente';
        }

        try {
            $pdo->beginTransaction();

            // Cliente existe
            $stmt = $pdo->prepare('SELECT id_cliente FROM CLIENTE WHERE id_cliente = :id');
            $stmt->execute(['id' => $id_cliente]);
            if (!$stmt->fetch()) {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'El cliente seleccionado no existe.'], 404);
            }

            // Habitación existe y bloqueo para concurrencia
            $stmt = $pdo->prepare(
                'SELECT h.id_habitacion, h.estado, t.precio
                 FROM HABITACION h
                 INNER JOIN TIPO t ON t.id_tipo = h.id_tipo
                 WHERE h.id_habitacion = :id
                 FOR UPDATE'
            );
            $stmt->execute(['id' => $id_habitacion]);
            $habitacion = $stmt->fetch();
            if (!$habitacion) {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'La habitación seleccionada no existe.'], 404);
            }
            if ($habitacion['estado'] === 'Mantenimiento') {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'La habitación está en mantenimiento y no se puede reservar.'], 409);
            }

            // Verificar solapamiento con reservas activas
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS total FROM RESERVA
                 WHERE id_habitacion = :id_habitacion
                   AND estado IN ("Pendiente", "Confirmada")
                   AND fecha_ingreso < :salida
                   AND fecha_salida > :ingreso'
            );
            $stmt->execute(['id_habitacion' => $id_habitacion, 'salida' => $salida, 'ingreso' => $ingreso]);
            if ((int)$stmt->fetch()['total'] > 0) {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'La habitación ya está reservada o en uso para ese rango de fechas.'], 409);
            }

            $noches = (new DateTime($ingreso))->diff(new DateTime($salida))->days;
            $total  = round($noches * (float)$habitacion['precio'], 2);

            $stmt = $pdo->prepare(
                'INSERT INTO RESERVA (id_cliente, id_habitacion, fecha_ingreso, fecha_salida, total, estado)
                 VALUES (:id_cliente, :id_habitacion, :ingreso, :salida, :total, :estado)'
            );
            $stmt->execute([
                'id_cliente'    => $id_cliente,
                'id_habitacion' => $id_habitacion,
                'ingreso'       => $ingreso,
                'salida'        => $salida,
                'total'         => $total,
                'estado'        => $estado_inicial
            ]);
            $idReserva = $pdo->lastInsertId();

            $pdo->commit();
            responderJSON([
                'exito'      => true,
                'mensaje'    => 'Reserva creada y registrada correctamente en el sistema.',
                'id_reserva' => $idReserva,
                'noches'     => $noches,
                'total'      => $total,
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            responderJSON(['exito' => false, 'mensaje' => 'Error técnico al crear la reserva.'], 500);
        }
        break;

    case 'cambiar_estado':
        $id     = filter_var($_POST['id_reserva'] ?? '', FILTER_VALIDATE_INT);
        $nuevo  = trim($_POST['estado'] ?? '');
        $validos = ['Pendiente', 'Confirmada', 'Cancelada', 'Finalizada', 'Desactivada'];

        if (!$id || !in_array($nuevo, $validos, true)) {
            responderJSON(['exito' => false, 'mensaje' => 'Datos inválidos para cambiar el estado.'], 422);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT r.*, h.estado AS habitacion_estado, h.numero AS habitacion_numero, t.precio AS tipo_precio FROM RESERVA r INNER JOIN HABITACION h ON h.id_habitacion = r.id_habitacion INNER JOIN TIPO t ON t.id_tipo = h.id_tipo WHERE r.id_reserva = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $reserva = $stmt->fetch();
            if (!$reserva) {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'Reserva no encontrada.'], 404);
            }
            if (in_array($reserva['estado'], ['Cancelada', 'Finalizada', 'Desactivada'], true)) {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'No se puede modificar una reserva en estado ' . strtolower($reserva['estado']) . '.'], 409);
            }

            $hoy = date('Y-m-d');

            // LÓGICA DE CHECK-IN (Confirmada)
            if ($nuevo === 'Confirmada') {
                if ($reserva['habitacion_estado'] === 'Mantenimiento') {
                    $pdo->rollBack();
                    responderJSON(['exito' => false, 'mensaje' => 'No se puede hacer Check-in: la habitación N.° ' . $reserva['habitacion_numero'] . ' se encuentra en mantenimiento.'], 409);
                }

                // Si es un Check-in anticipado (llegando días antes de la fecha programada)
                if ($hoy < $reserva['fecha_ingreso']) {
                    // Verificamos que la habitación no esté ocupada por otra reserva entre hoy y la fecha de ingreso programada
                    $stmtOcup = $pdo->prepare('SELECT 1 FROM RESERVA WHERE id_habitacion = :hab AND id_reserva != :id AND estado IN ("Confirmada", "Pendiente") AND fecha_ingreso < :original_ingreso AND fecha_salida > :hoy');
                    $stmtOcup->execute(['hab' => $reserva['id_habitacion'], 'id' => $id, 'original_ingreso' => $reserva['fecha_ingreso'], 'hoy' => $hoy]);
                    if ($stmtOcup->fetch()) {
                        $pdo->rollBack();
                        responderJSON(['exito' => false, 'mensaje' => 'No se puede realizar Check-in anticipado: la habitación N.° ' . $reserva['habitacion_numero'] . ' está ocupada por otra estancia antes de la fecha programada.'], 409);
                    }

                    // Calcular noches adicionales y recargo del 5% por Early Check-in
                    $diasAnticipados = (new DateTime($hoy))->diff(new DateTime($reserva['fecha_ingreso']))->days;
                    $costoNochesExtras = round($diasAnticipados * (float)$reserva['tipo_precio'], 2);
                    $recargoEarly = round($costoNochesExtras * 0.05, 2);
                    $montoExtraTotal = $costoNochesExtras + $recargoEarly;

                    $stmtInsECI = $pdo->prepare("INSERT INTO RESERVA_SERVICIO (id_reserva, id_servicio, cantidad, precio_unitario, subtotal) VALUES (:idr, 9998, 1, :prec, :sub)");
                    $stmtInsECI->execute(['idr' => $id, 'prec' => $montoExtraTotal, 'sub' => $montoExtraTotal]);

                    $nuevoMontoServicios = (float)$reserva['monto_servicios'] + $montoExtraTotal;
                    $nuevoTotalReserva   = (float)$reserva['total'] + $montoExtraTotal;

                    $stmtUpd = $pdo->prepare('UPDATE RESERVA SET estado = "Confirmada", fecha_ingreso = :hoy, monto_servicios = :msrv, total = :tot WHERE id_reserva = :id');
                    $stmtUpd->execute([
                        'hoy'  => $hoy,
                        'msrv' => $nuevoMontoServicios,
                        'tot'  => $nuevoTotalReserva,
                        'id'   => $id
                    ]);
                    $pdo->commit();
                    responderJSON(['exito' => true, 'mensaje' => 'Check-in anticipado exitoso. Se ajustaron ' . $diasAnticipados . ' noche(s) y su recargo (+$' . number_format($montoExtraTotal, 2) . ').']);
                    break;
                }
            }

            // LÓGICA GENERAL Y CHECK-OUT (Finalizada)
            $montoServicios = filter_var($_POST['monto_servicios'] ?? 0, FILTER_VALIDATE_FLOAT) ?: 0.00;

            if ($nuevo === 'Finalizada') {
                // Si se retira antes de su fecha de salida programada (Salida Anticipada)
                if ($hoy < $reserva['fecha_salida']) {
                    $stmtInsECO = $pdo->prepare("INSERT INTO RESERVA_SERVICIO (id_reserva, id_servicio, cantidad, precio_unitario, subtotal) VALUES (:idr, 9999, 1, 0.00, 0.00)");
                    $stmtInsECO->execute(['idr' => $id]);
                }
                
                // Recalcular monto_servicios desde RESERVA_SERVICIO como única fuente de verdad
                $stmtSum = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) AS suma FROM RESERVA_SERVICIO WHERE id_reserva = :idr');
                $stmtSum->execute(['idr' => $id]);
                $totalServiciosCalc = (float)$stmtSum->fetch()['suma'];
                
                $diferencia = $totalServiciosCalc - (float)$reserva['monto_servicios'];
                $nuevoTotal = (float)$reserva['total'] + $diferencia;
                $nuevaFechaSalida = ($hoy < $reserva['fecha_salida']) ? $hoy : $reserva['fecha_salida'];

                $stmt = $pdo->prepare('UPDATE RESERVA SET estado = :estado, fecha_salida = :salida, monto_servicios = :monto, total = :nt WHERE id_reserva = :id');
                $stmt->execute([
                    'estado' => $nuevo,
                    'salida' => $nuevaFechaSalida,
                    'monto'  => $totalServiciosCalc,
                    'nt'     => $nuevoTotal,
                    'id'     => $id
                ]);
            } else {
                // Recalcular monto_servicios desde RESERVA_SERVICIO como única fuente de verdad
                $stmtSum = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) AS suma FROM RESERVA_SERVICIO WHERE id_reserva = :idr');
                $stmtSum->execute(['idr' => $id]);
                $totalServiciosCalc = (float)$stmtSum->fetch()['suma'];
                
                $diferencia = $totalServiciosCalc - (float)$reserva['monto_servicios'];
                $nuevoTotal = (float)$reserva['total'] + $diferencia;

                $stmt = $pdo->prepare('UPDATE RESERVA SET estado = :estado, monto_servicios = :monto, total = :nt WHERE id_reserva = :id');
                $stmt->execute([
                    'estado' => $nuevo,
                    'monto'  => $totalServiciosCalc,
                    'nt'     => $nuevoTotal,
                    'id'     => $id
                ]);
            }

            $pdo->commit();
            responderJSON(['exito' => true, 'mensaje' => 'Estado de la reserva cambiado a ' . $nuevo . '.']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            responderJSON(['exito' => false, 'mensaje' => 'Error al cambiar el estado de la reserva.'], 500);
        }
        break;

    case 'eliminar':
    case 'desactivar':
        $id = filter_var($_POST['id_reserva'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de reserva inválido.'], 400);
        }
        try {
            $stmt = $pdo->prepare('SELECT estado FROM RESERVA WHERE id_reserva = :id');
            $stmt->execute(['id' => $id]);
            $res = $stmt->fetch();
            if (!$res) {
                responderJSON(['exito' => false, 'mensaje' => 'Reserva no encontrada.'], 404);
            }
            if (!in_array($res['estado'], ['Cancelada', 'Finalizada'], true)) {
                responderJSON(['exito' => false, 'mensaje' => 'Solo se pueden desactivar facturas o reservas que estén en estado Cancelada o Finalizada.'], 409);
            }
            $stmt = $pdo->prepare('UPDATE RESERVA SET estado = "Desactivada" WHERE id_reserva = :id');
            $stmt->execute(['id' => $id]);
            responderJSON(['exito' => true, 'mensaje' => 'La factura/reserva ha sido cambiada a estado Desactivada sin borrarse del sistema.']);
        } catch (PDOException $e) {
            responderJSON(['exito' => false, 'mensaje' => 'Error al desactivar el registro en la base de datos.'], 500);
        }
        break;

    case 'cargar_consumo':
        $idReserva = filter_var($_POST['id_reserva'] ?? '', FILTER_VALIDATE_INT);
        $idServicio = filter_var($_POST['id_servicio'] ?? '', FILTER_VALIDATE_INT);
        $cantidad = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT) ?: 1;

        if (!$idReserva || !$idServicio || $cantidad <= 0) {
            responderJSON(['exito' => false, 'mensaje' => 'Datos inválidos para cargar servicio.'], 422);
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM RESERVA WHERE id_reserva = :id FOR UPDATE');
            $stmt->execute(['id' => $idReserva]);
            $reserva = $stmt->fetch();

            if (!$reserva) {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'Reserva no encontrada.'], 404);
            }
            if ($reserva['estado'] !== 'Confirmada') {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'Solo se pueden cargar consumos a estancias activas (Confirmada).'], 409);
            }

            $stmtS = $pdo->prepare('SELECT * FROM SERVICIO WHERE id_servicio = :ids');
            $stmtS->execute(['ids' => $idServicio]);
            $servicio = $stmtS->fetch();

            if (!$servicio) {
                $pdo->rollBack();
                responderJSON(['exito' => false, 'mensaje' => 'Servicio no encontrado en el catálogo.'], 404);
            }

            $precio = (float)$servicio['precio'];
            $subtotal = $precio * $cantidad;

            // Verificar si ya existe en RESERVA_SERVICIO para sumarle la cantidad
            $stmtRS = $pdo->prepare('SELECT id_reserva_servicio, cantidad, subtotal FROM RESERVA_SERVICIO WHERE id_reserva = :idr AND id_servicio = :ids');
            $stmtRS->execute(['idr' => $idReserva, 'ids' => $idServicio]);
            $rsExistente = $stmtRS->fetch();

            if ($rsExistente) {
                $nuevaCantidad = (int)$rsExistente['cantidad'] + $cantidad;
                $nuevoSubtotal = $nuevaCantidad * $precio;
                $stmtUpdRS = $pdo->prepare('UPDATE RESERVA_SERVICIO SET cantidad = :cant, subtotal = :sub WHERE id_reserva_servicio = :idrs');
                $stmtUpdRS->execute(['cant' => $nuevaCantidad, 'sub' => $nuevoSubtotal, 'idrs' => $rsExistente['id_reserva_servicio']]);
            } else {
                $stmtInsRS = $pdo->prepare('INSERT INTO RESERVA_SERVICIO (id_reserva, id_servicio, cantidad, precio_unitario, subtotal) VALUES (:idr, :ids, :cant, :precio, :sub)');
                $stmtInsRS->execute(['idr' => $idReserva, 'ids' => $idServicio, 'cant' => $cantidad, 'precio' => $precio, 'sub' => $subtotal]);
            }

            // Recalcular monto_servicios desde RESERVA_SERVICIO como única fuente de verdad
            $stmtSum = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) AS suma FROM RESERVA_SERVICIO WHERE id_reserva = :idr');
            $stmtSum->execute(['idr' => $idReserva]);
            $totalServiciosCalc = (float)$stmtSum->fetch()['suma'];

            $diferencia = $totalServiciosCalc - (float)($reserva['monto_servicios'] ?? 0);
            $nuevoTotal = (float)$reserva['total'] + $diferencia;

            $stmtU = $pdo->prepare('UPDATE RESERVA SET monto_servicios = :ms, total = :t WHERE id_reserva = :id');
            $stmtU->execute([
                'ms' => $totalServiciosCalc,
                't'  => $nuevoTotal,
                'id' => $idReserva
            ]);

            $pdo->commit();
            responderJSON(['exito' => true, 'mensaje' => "Cargo de \${$subtotal} ({$servicio['nombre']} x{$cantidad}) registrado a la habitación."]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            responderJSON(['exito' => false, 'mensaje' => 'Error al registrar consumo en la base de datos.'], 500);
        }
        break;

    default:
        responderJSON(['exito' => false, 'mensaje' => 'Acción no reconocida.'], 400);
}

function obtenerServiciosDeReserva(PDO $pdo, int $idReserva): array
{
    $stmt = $pdo->prepare('
        SELECT rs.id_servicio, s.nombre, rs.cantidad, rs.precio_unitario AS precio, rs.subtotal 
        FROM RESERVA_SERVICIO rs 
        INNER JOIN SERVICIO s ON s.id_servicio = rs.id_servicio 
        WHERE rs.id_reserva = :id
    ');
    $stmt->execute(['id' => $idReserva]);
    return $stmt->fetchAll();
}

function validarFecha(string $fecha): bool
{
    $partes = explode('-', $fecha);
    if (count($partes) !== 3) {
        return false;
    }
    return checkdate((int)$partes[1], (int)$partes[2], (int)$partes[0]);
}
