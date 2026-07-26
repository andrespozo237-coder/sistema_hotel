<?php
// api_gastos.php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';

verificarSesion(true);

$pdo    = obtenerConexion();
$accion = $_REQUEST['accion'] ?? '';

switch ($accion) {

    case 'listar_todos':
        $q = trim($_GET['q'] ?? '');
        $mes = filter_var($_GET['mes'] ?? '', FILTER_VALIDATE_INT);
        $anio = filter_var($_GET['anio'] ?? '', FILTER_VALIDATE_INT);
        
        $sql = 'SELECT g.id_gasto, g.descripcion, g.monto, g.fecha, g.id_habitacion, h.numero AS habitacion_numero, t.nombre AS tipo_nombre 
                FROM GASTOS g 
                LEFT JOIN HABITACION h ON h.id_habitacion = g.id_habitacion 
                LEFT JOIN TIPO t ON t.id_tipo = h.id_tipo 
                WHERE 1 = 1';
        $params = [];
        
        if ($q !== '') {
            $sql .= ' AND g.descripcion LIKE :q';
            $params['q'] = '%' . $q . '%';
        }
        if ($mes && $anio) {
            $sql .= ' AND MONTH(g.fecha) = :mes AND YEAR(g.fecha) = :anio';
            $params['mes'] = $mes;
            $params['anio'] = $anio;
        }
        $sql .= ' ORDER BY g.fecha DESC, g.id_gasto DESC';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        responderJSON(['exito' => true, 'datos' => $stmt->fetchAll()]);
        break;

    case 'crear':
        $descripcion   = trim($_POST['descripcion'] ?? '');
        $monto         = filter_var($_POST['monto'] ?? '', FILTER_VALIDATE_FLOAT);
        $fecha         = trim($_POST['fecha'] ?? date('Y-m-d'));
        $id_habitacion = filter_var($_POST['id_habitacion'] ?? '', FILTER_VALIDATE_INT) ?: null;

        if ($descripcion === '' || mb_strlen($descripcion) > 150) {
            responderJSON(['exito' => false, 'mensaje' => 'La descripción del gasto es obligatoria (máx. 150 caracteres).'], 422);
        }
        if ($monto === false || $monto <= 0) {
            responderJSON(['exito' => false, 'mensaje' => 'El monto debe ser un número mayor a 0.'], 422);
        }
        if (!validarFecha($fecha)) {
            responderJSON(['exito' => false, 'mensaje' => 'La fecha del gasto no es válida.'], 422);
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO GASTOS (descripcion, monto, fecha, id_habitacion) VALUES (:descripcion, :monto, :fecha, :id_habitacion)'
            );
            $stmt->execute([
                'descripcion'   => $descripcion,
                'monto'         => $monto,
                'fecha'         => $fecha,
                'id_habitacion' => $id_habitacion
            ]);
            $idGasto = $pdo->lastInsertId();

            responderJSON([
                'exito'    => true,
                'mensaje'  => 'Gasto operativo registrado correctamente.',
                'id_gasto' => $idGasto
            ]);
        } catch (Exception $e) {
            responderJSON(['exito' => false, 'mensaje' => 'Error al registrar el gasto operativo.'], 500);
        }
        break;

    case 'eliminar':
        $id = filter_var($_POST['id_gasto'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de gasto inválido.'], 400);
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM GASTOS WHERE id_gasto = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() === 0) {
                responderJSON(['exito' => false, 'mensaje' => 'Gasto no encontrado.'], 404);
            }
            responderJSON(['exito' => true, 'mensaje' => 'Gasto eliminado correctamente.']);
        } catch (Exception $e) {
            responderJSON(['exito' => false, 'mensaje' => 'Error al eliminar el gasto.'], 500);
        }
        break;

    case 'estadisticas':
        $mesActual = (int)date('m');
        $anioActual = (int)date('Y');

        $totalMes = (float)$pdo->query(
            "SELECT COALESCE(SUM(monto), 0) AS total FROM GASTOS WHERE MONTH(fecha) = $mesActual AND YEAR(fecha) = $anioActual"
        )->fetch()['total'];

        $totalAnio = (float)$pdo->query(
            "SELECT COALESCE(SUM(monto), 0) AS total FROM GASTOS WHERE YEAR(fecha) = $anioActual"
        )->fetch()['total'];

        $conteoMes = (int)$pdo->query(
            "SELECT COUNT(*) AS n FROM GASTOS WHERE MONTH(fecha) = $mesActual AND YEAR(fecha) = $anioActual"
        )->fetch()['n'];

        responderJSON([
            'exito' => true,
            'datos' => [
                'total_mes'  => round($totalMes, 2),
                'total_anio' => round($totalAnio, 2),
                'conteo_mes' => $conteoMes
            ]
        ]);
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
