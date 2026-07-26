<?php
// api_clientes.php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';

verificarSesion(true);

$pdo    = obtenerConexion();
$accion = $_REQUEST['accion'] ?? '';

switch ($accion) {

    case 'listar':
        $q = trim($_GET['q'] ?? '');
        if ($q !== '') {
            $stmt = $pdo->prepare(
                'SELECT * FROM CLIENTE
                 WHERE cedula LIKE :q1 OR nombres LIKE :q2 OR apellidos LIKE :q3 OR correo LIKE :q4
                 ORDER BY id_cliente DESC'
            );
            $valor = '%' . $q . '%';
            $stmt->execute(['q1' => $valor, 'q2' => $valor, 'q3' => $valor, 'q4' => $valor]);
        } else {
            $stmt = $pdo->query('SELECT * FROM CLIENTE ORDER BY id_cliente DESC');
        }
        responderJSON(['exito' => true, 'datos' => $stmt->fetchAll()]);
        break;

    case 'obtener':
        $id = filter_var($_GET['id_cliente'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de cliente inválido.'], 400);
        }
        $stmt = $pdo->prepare('SELECT * FROM CLIENTE WHERE id_cliente = :id');
        $stmt->execute(['id' => $id]);
        $cliente = $stmt->fetch();
        if (!$cliente) {
            responderJSON(['exito' => false, 'mensaje' => 'Cliente no encontrado.'], 404);
        }
        responderJSON(['exito' => true, 'datos' => $cliente]);
        break;

    case 'crear':
    case 'actualizar':
        $datos = validarDatosCliente($_POST);
        if ($datos['errores']) {
            responderJSON(['exito' => false, 'mensaje' => implode(' ', $datos['errores'])], 422);
        }
        $d = $datos['valores'];

        if ($accion === 'crear') {
            $stmt = $pdo->prepare(
                'INSERT INTO CLIENTE (cedula, nombres, apellidos, correo, telefono)
                 VALUES (:cedula, :nombres, :apellidos, :correo, :telefono)'
            );
            $stmt->execute($d);
            responderJSON(['exito' => true, 'mensaje' => 'Cliente registrado correctamente.', 'id' => $pdo->lastInsertId()]);
        } else {
            $id = filter_var($_POST['id_cliente'] ?? '', FILTER_VALIDATE_INT);
            if (!$id) {
                responderJSON(['exito' => false, 'mensaje' => 'ID de cliente inválido.'], 400);
            }
            $d['id_cliente'] = $id;
            $stmt = $pdo->prepare(
                'UPDATE CLIENTE
                 SET cedula = :cedula, nombres = :nombres, apellidos = :apellidos,
                     correo = :correo, telefono = :telefono
                 WHERE id_cliente = :id_cliente'
            );
            $stmt->execute($d);
            responderJSON(['exito' => true, 'mensaje' => 'Cliente actualizado correctamente.']);
        }
        break;

    case 'eliminar':
        $id = filter_var($_POST['id_cliente'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) {
            responderJSON(['exito' => false, 'mensaje' => 'ID de cliente inválido.'], 400);
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM CLIENTE WHERE id_cliente = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() === 0) {
                responderJSON(['exito' => false, 'mensaje' => 'Cliente no encontrado.'], 404);
            }
            responderJSON(['exito' => true, 'mensaje' => 'Cliente eliminado correctamente.']);
        } catch (PDOException $e) {
            // Error 1451: restricción de llave foránea (el cliente tiene reservas)
            if ($e->getCode() === '23000') {
                responderJSON(['exito' => false, 'mensaje' => 'No se puede eliminar: el cliente tiene reservas asociadas.'], 409);
            }
            responderJSON(['exito' => false, 'mensaje' => 'Error al eliminar el cliente.'], 500);
        }
        break;

    default:
        responderJSON(['exito' => false, 'mensaje' => 'Acción no reconocida.'], 400);
}

// Algoritmo oficial Módulo 10 para Cédula y RUC de Ecuador.
function validarCedulaRucEcuadorPHP(string $id): bool
{
    $id = trim($id);
    if (!preg_match('/^\d{10}$/', $id) && !preg_match('/^\d{13}$/', $id)) {
        return false;
    }
    if (strlen($id) === 13 && substr($id, 10, 3) === '000') {
        return false;
    }
    $ced = substr($id, 0, 10);
    $prov = (int)substr($ced, 0, 2);
    if ($prov < 1 || ($prov > 24 && $prov !== 30)) {
        return false;
    }
    $tercer = (int)$ced[2];
    if ($tercer >= 6) {
        return strlen($id) === 13;
    }
    $suma = 0;
    for ($i = 0; $i < 9; $i++) {
        $val = (int)$ced[$i];
        if ($i % 2 === 0) {
            $val *= 2;
            if ($val >= 10) $val -= 9;
        }
        $suma += $val;
    }
    $verificador = (int)$ced[9];
    $residuo = $suma % 10;
    $calculado = $residuo === 0 ? 0 : 10 - $residuo;
    return $verificador === $calculado;
}

// Valida y sanea los datos de un cliente recibidos por POST.
function validarDatosCliente(array $post): array
{
    $errores = [];

    $cedula    = trim($post['cedula'] ?? '');
    $nombres   = trim($post['nombres'] ?? '');
    $apellidos = trim($post['apellidos'] ?? '');
    $correo    = trim($post['correo'] ?? '');
    $telefono  = trim($post['telefono'] ?? '');

    if ($cedula === '' || !validarCedulaRucEcuadorPHP($cedula)) {
        $errores[] = 'La Cédula o RUC ecuatoriano no es válido según el algoritmo oficial (Módulo 10).';
    }
    if ($nombres === '' || mb_strlen($nombres) > 100) {
        $errores[] = 'Los nombres son obligatorios (máx. 100 caracteres).';
    }
    if ($apellidos === '' || mb_strlen($apellidos) > 100) {
        $errores[] = 'Los apellidos son obligatorios (máx. 100 caracteres).';
    }
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo electrónico no es válido.';
    }
    if ($telefono !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $telefono)) {
        $errores[] = 'El teléfono contiene caracteres no válidos.';
    }

    return [
        'errores' => $errores,
        'valores' => [
            'cedula'    => $cedula,
            'nombres'   => $nombres,
            'apellidos' => $apellidos,
            'correo'    => $correo,
            'telefono'  => $telefono !== '' ? $telefono : null,
        ],
    ];
}
