<?php
// sesion.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verifica que exista una sesión activa. Si se llama desde una...
function verificarSesion(bool $esAjax = false): void
{
    if (empty($_SESSION['usuario'])) {
        if ($esAjax) {
            responderJSON(['exito' => false, 'mensaje' => 'Sesión no iniciada o expirada.'], 401);
        } else {
            header('Location: /sistema_hotel/index.php?error=sesion');
            exit;
        }
    }
}

// Envía una respuesta JSON estandarizada y termina la ejecución.
function responderJSON(array $datos, int $codigoHttp = 200): void
{
    http_response_code($codigoHttp);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}
