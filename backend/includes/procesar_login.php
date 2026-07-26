<?php
// procesar_login.php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../index.php');
    exit;
}

$usuario = trim($_POST['usuario'] ?? '');
$clave   = (string)($_POST['clave'] ?? '');

if ($usuario === '' || $clave === '') {
    header('Location: ../../index.php?error=vacio');
    exit;
}

if ($usuario === ADMIN_USUARIO && password_verify($clave, ADMIN_CLAVE_HASH)) {
    session_regenerate_id(true);
    $_SESSION['usuario']    = $usuario;
    $_SESSION['login_time'] = time();
    header('Location: ../../dashboard.php');
    exit;
}

header('Location: ../../index.php?error=credenciales');
exit;
