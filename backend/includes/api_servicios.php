<?php
// api_servicios.php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';

verificarSesion(true);

$pdo    = obtenerConexion();
$accion = $_REQUEST['accion'] ?? '';

switch ($accion) {

    case 'listar_todos':
        $q = trim($_GET['q'] ?? '');
        $sql = 'SELECT id_servicio, nombre, descripcion, precio FROM SERVICIO WHERE id_servicio NOT IN (9998, 9999)';
        $params = [];
        
        if ($q !== '') {
            $sql .= ' AND (nombre LIKE :q OR descripcion LIKE :q2)';
            $params['q'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        $sql .= ' ORDER BY nombre ASC';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        responderJSON(['exito' => true, 'datos' => $stmt->fetchAll()]);
        break;

    case 'crear':
    case 'actualizar':
        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $precio      = filter_var($_POST['precio'] ?? '', FILTER_VALIDATE_FLOAT);

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            responderJSON(['exito' => false, 'mensaje' => 'El nombre del servicio es obligatorio (máx. 100 caracteres).'], 422);
        }
        if (mb_strlen($descripcion) > 255) {
            responderJSON(['exito' => false, 'mensaje' => 'La descripción no puede exceder los 255 caracteres.'], 422);
        }
        if ($precio === false || $precio <= 0) {
            responderJSON(['exito' => false, 'mensaje' => 'El precio debe ser un número mayor a 0.'], 422);
        }

        if ($accion === 'crear') {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO SERVICIO (nombre, descripcion, precio) VALUES (:nombre, :descripcion, :precio)'
                );
                $stmt->execute([
                    'nombre'      => $nombre,
                    'descripcion' => $descripcion,
                    'precio'      => $precio,
                ]);
                responderJSON([
                    'exito'       => true,
                    'mensaje'     => 'Servicio hotelero creado con éxito.',
                    'id_servicio' => $pdo->lastInsertId()
                ]);
            } catch (Exception $e) {
                responderJSON(['exito' => false, 'mensaje' => 'Error al crear el servicio.'], 500);
            }
        } else {
            $id = filter_var($_POST['id_servicio'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                responderJSON(['exito' => false, 'mensaje' => 'ID de servicio inválido.'], 400);
            }
            try {
                $stmt = $pdo->prepare(
                    'UPDATE SERVICIO SET nombre = :nombre, descripcion = :descripcion, precio = :precio WHERE id_servicio = :id'
                );
                $stmt->execute([
                    'nombre'      => $nombre,
                    'descripcion' => $descripcion,
                    'precio'      => $precio,
                    'id'          => $id,
                ]);
                responderJSON(['exito' => true, 'mensaje' => 'Servicio actualizado correctamente.']);
            } catch (Exception $e) {
                responderJSON(['exito' => false, 'mensaje' => 'Error al actualizar el servicio.'], 500);
            }
        }
        break;

    case 'eliminar':
        $id = filter_var($_POST['id_servicio'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de servicio inválido.'], 400);
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM SERVICIO WHERE id_servicio = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() === 0) {
                responderJSON(['exito' => false, 'mensaje' => 'Servicio no encontrado.'], 404);
            }
            responderJSON(['exito' => true, 'mensaje' => 'Servicio eliminado correctamente.']);
        } catch (Exception $e) {
            responderJSON(['exito' => false, 'mensaje' => 'Error al eliminar el servicio.'], 500);
        }
        break;

    default:
        responderJSON(['exito' => false, 'mensaje' => 'Acción no reconocida.'], 400);
}
