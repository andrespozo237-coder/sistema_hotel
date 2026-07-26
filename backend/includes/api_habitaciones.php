<?php
// api_habitaciones.php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';

verificarSesion(true);

$pdo    = obtenerConexion();
$accion = $_REQUEST['accion'] ?? '';

switch ($accion) {

    // TIPO
    case 'listar_tipos':
        $stmt = $pdo->query('SELECT * FROM TIPO ORDER BY nombre ASC');
        responderJSON(['exito' => true, 'datos' => $stmt->fetchAll()]);
        break;

    case 'crear_tipo':
    case 'actualizar_tipo':
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = filter_var($_POST['precio'] ?? '', FILTER_VALIDATE_FLOAT);

        if ($nombre === '' || mb_strlen($nombre) > 50) {
            responderJSON(['exito' => false, 'mensaje' => 'El nombre del tipo de habitación es obligatorio (máx. 50 caracteres).'], 422);
        }
        if ($precio === false || $precio <= 0) {
            responderJSON(['exito' => false, 'mensaje' => 'El precio debe ser un número mayor a 0.'], 422);
        }

        if ($accion === 'crear_tipo') {
            $stmt = $pdo->prepare('INSERT INTO TIPO (nombre, precio) VALUES (:nombre, :precio)');
            $stmt->execute(['nombre' => $nombre, 'precio' => $precio]);
            responderJSON(['exito' => true, 'mensaje' => 'Tipo de habitación creado.', 'id' => $pdo->lastInsertId()]);
        } else {
            $id = filter_var($_POST['id_tipo'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                responderJSON(['exito' => false, 'mensaje' => 'ID de tipo inválido.'], 400);
            }
            $stmt = $pdo->prepare('UPDATE TIPO SET nombre = :nombre, precio = :precio WHERE id_tipo = :id');
            $stmt->execute(['nombre' => $nombre, 'precio' => $precio, 'id' => $id]);
            responderJSON(['exito' => true, 'mensaje' => 'Tipo de habitación actualizado.']);
        }
        break;

    case 'eliminar_tipo':
        $id = filter_var($_POST['id_tipo'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de tipo inválido.'], 400);
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM TIPO WHERE id_tipo = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() === 0) {
                responderJSON(['exito' => false, 'mensaje' => 'Tipo de habitación no encontrado.'], 404);
            }
            responderJSON(['exito' => true, 'mensaje' => 'Tipo de habitación eliminado.']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                responderJSON(['exito' => false, 'mensaje' => 'No se puede eliminar: existen habitaciones con este tipo.'], 409);
            }
            responderJSON(['exito' => false, 'mensaje' => 'Error al eliminar el tipo de habitación.'], 500);
        }
        break;

    // HABITACION
    case 'listar_habitaciones':
        $stmt = $pdo->query(
            'SELECT h.id_habitacion, h.numero, h.id_tipo,
                    t.nombre AS tipo_nombre, t.precio AS tipo_precio,
                    CASE 
                        WHEN h.estado = "Mantenimiento" THEN "Mantenimiento"
                        WHEN EXISTS (
                            SELECT 1 FROM RESERVA r 
                            WHERE r.id_habitacion = h.id_habitacion 
                              AND r.estado = "Confirmada" 
                              AND CURRENT_DATE >= r.fecha_ingreso 
                              AND CURRENT_DATE < r.fecha_salida
                        ) THEN "Ocupada"
                        ELSE "Disponible"
                    END AS estado
             FROM HABITACION h
             INNER JOIN TIPO t ON t.id_tipo = h.id_tipo
             ORDER BY h.numero ASC'
        );
        responderJSON(['exito' => true, 'datos' => $stmt->fetchAll()]);
        break;

    case 'crear_habitacion':
    case 'actualizar_habitacion':
        $numero  = trim($_POST['numero'] ?? '');
        $id_tipo = filter_var($_POST['id_tipo'] ?? '', FILTER_VALIDATE_INT);
        $estado  = trim($_POST['estado'] ?? '');
        $estadosValidos = ['Disponible', 'Mantenimiento'];

        if ($numero === '' || mb_strlen($numero) > 10) {
            responderJSON(['exito' => false, 'mensaje' => 'El número de habitación es obligatorio (máx. 10 caracteres).'], 422);
        }
        if (!$id_tipo) {
            responderJSON(['exito' => false, 'mensaje' => 'Debe seleccionar un tipo de habitación válido.'], 422);
        }
        if (!in_array($estado, $estadosValidos, true)) {
            responderJSON(['exito' => false, 'mensaje' => 'El estado debe ser Disponible o Mantenimiento.'], 422);
        }

        if ($estado === 'Mantenimiento' && $accion === 'actualizar_habitacion') {
            $idHabitacionCheck = filter_var($_POST['id_habitacion'] ?? '', FILTER_VALIDATE_INT);
            if ($idHabitacionCheck) {
                // 1. Verificar si hay una reserva activa en curso
                $stmtOcupada = $pdo->prepare('
                    SELECT 1 FROM RESERVA r 
                    WHERE r.id_habitacion = :id 
                      AND r.estado = "Confirmada" 
                      AND CURRENT_DATE >= r.fecha_ingreso 
                      AND CURRENT_DATE < r.fecha_salida
                ');
                $stmtOcupada->execute(['id' => $idHabitacionCheck]);
                if ($stmtOcupada->fetch()) {
                    responderJSON(['exito' => false, 'mensaje' => 'No se puede cambiar a Mantenimiento: la habitación está actualmente ocupada por un huésped. Solo las habitaciones libres pueden cambiar a mantenimiento.'], 409);
                }

                // 2. Verificar si el estado en base de datos es Ocupada
                $stmtEst = $pdo->prepare('SELECT estado, numero FROM HABITACION WHERE id_habitacion = :id');
                $stmtEst->execute(['id' => $idHabitacionCheck]);
                $habActual = $stmtEst->fetch();
                if ($habActual && $habActual['estado'] === 'Ocupada') {
                    responderJSON(['exito' => false, 'mensaje' => 'No se puede cambiar a Mantenimiento: la habitación N.° ' . $habActual['numero'] . ' se encuentra Ocupada. Solo las habitaciones libres pueden cambiar a mantenimiento.'], 409);
                }
            }
        }

        if ($accion === 'crear_habitacion') {
            $stmt = $pdo->prepare(
                'INSERT INTO HABITACION (numero, id_tipo, estado) VALUES (:numero, :id_tipo, :estado)'
            );
            $stmt->execute(['numero' => $numero, 'id_tipo' => $id_tipo, 'estado' => $estado]);
            responderJSON(['exito' => true, 'mensaje' => 'Habitación creada.', 'id' => $pdo->lastInsertId()]);
        } else {
            $id = filter_var($_POST['id_habitacion'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                responderJSON(['exito' => false, 'mensaje' => 'ID de habitación inválido.'], 400);
            }
            $stmt = $pdo->prepare(
                'UPDATE HABITACION SET numero = :numero, id_tipo = :id_tipo, estado = :estado
                 WHERE id_habitacion = :id'
            );
            $stmt->execute(['numero' => $numero, 'id_tipo' => $id_tipo, 'estado' => $estado, 'id' => $id]);
            responderJSON(['exito' => true, 'mensaje' => 'Habitación actualizada.']);
        }
        break;

    case 'eliminar_habitacion':
        $id = filter_var($_POST['id_habitacion'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de habitación inválido.'], 400);
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM HABITACION WHERE id_habitacion = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() === 0) {
                responderJSON(['exito' => false, 'mensaje' => 'Habitación no encontrada.'], 404);
            }
            responderJSON(['exito' => true, 'mensaje' => 'Habitación eliminada.']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                responderJSON(['exito' => false, 'mensaje' => 'No se puede eliminar: la habitación tiene reservas asociadas.'], 409);
            }
            responderJSON(['exito' => false, 'mensaje' => 'Error al eliminar la habitación.'], 500);
        }
        break;

    // DISPONIBILIDAD
    case 'disponibles':
        $ingreso = trim($_GET['fecha_ingreso'] ?? '');
        $salida  = trim($_GET['fecha_salida'] ?? '');

        if (!validarFecha($ingreso) || !validarFecha($salida)) {
            responderJSON(['exito' => false, 'mensaje' => 'Debe indicar fechas de ingreso y salida válidas.'], 422);
        }
        if ($salida <= $ingreso) {
            responderJSON(['exito' => false, 'mensaje' => 'La fecha de salida debe ser posterior a la de ingreso.'], 422);
        }

        // Habitaciones que NO están en mantenimiento y que no tienen una
        $stmt = $pdo->prepare(
            'SELECT h.id_habitacion, h.numero, h.estado, t.id_tipo, t.nombre AS tipo_nombre, t.precio AS tipo_precio
             FROM HABITACION h
             INNER JOIN TIPO t ON t.id_tipo = h.id_tipo
             WHERE h.estado != "Mantenimiento"
               AND h.id_habitacion NOT IN (
                    SELECT r.id_habitacion FROM RESERVA r
                    WHERE r.estado IN ("Pendiente", "Confirmada")
                      AND r.fecha_ingreso < :salida
                      AND r.fecha_salida > :ingreso
               )
             ORDER BY h.numero ASC'
        );
        $stmt->execute(['salida' => $salida, 'ingreso' => $ingreso]);
        responderJSON(['exito' => true, 'datos' => $stmt->fetchAll()]);
        break;

    default:
        responderJSON(['exito' => false, 'mensaje' => 'Acción no reconocida.'], 400);
}

function validarFecha(string $fecha): bool
{
    $partes = explode('-', $fecha);
    if (count($partes) !== 3) {
        return false;
    }
    return checkdate((int)$partes[1], (int)$partes[2], (int)$partes[0]);
}
