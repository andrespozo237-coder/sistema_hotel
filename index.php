<?php
require_once __DIR__ . '/backend/includes/config.php';
require_once __DIR__ . '/backend/includes/sesion.php';

if (!empty($_SESSION['usuario'])) {
    header('Location: /sistema_hotel/dashboard.php');
    exit;
}

$error = $_GET['error'] ?? '';
$msg   = $_GET['msg'] ?? '';

$mensajesError = [
    'credenciales' => 'Usuario o contraseña incorrectos.',
    'vacio'        => 'Debe completar usuario y contraseña.',
    'sesion'       => 'Su sesión ha expirado. Inicie sesión nuevamente.',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar Sesión · <?= htmlspecialchars(NOMBRE_SISTEMA) ?></title>
<link rel="stylesheet" href="frontend/css/dashboard.css?v=<?= time() ?>">
</head>
<body class="pagina-login">
    <div class="login-caja">
        <div class="login-logo">
            <div style="width:56px; height:56px; background:var(--gold); border-radius:12px; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; font-size:24px; color:#fff; font-weight:800;">H</div>
            <h1>BELLAVISTA</h1>
            <p>Hotel & Resort</p>
        </div>

        <?php if ($error !== '' && isset($mensajesError[$error])): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($mensajesError[$error]) ?></div>
        <?php endif; ?>
        <?php if ($msg === 'salida'): ?>
            <div class="alerta alerta-exito">Sesión cerrada correctamente.</div>
        <?php endif; ?>

        <form action="backend/includes/procesar_login.php" method="POST" class="login-form">
            <div>
                <label for="usuario">Usuario</label>
                <input type="text" id="usuario" name="usuario" placeholder="Ingrese su usuario" autocomplete="username" required autofocus>
            </div>
            <div>
                <label for="clave">Contraseña</label>
                <input type="password" id="clave" name="clave" placeholder="Ingrese su contraseña" autocomplete="current-password" required>
            </div>
            <button type="submit">Iniciar Sesión</button>
        </form>

        <p class="login-ayuda">Usuario: <strong>admin</strong> · Clave: <strong>admin123</strong></p>
    </div>
</body>
</html>
