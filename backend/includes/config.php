<?php
// config.php

// Conexión a la base de datos
define('DB_HOST', getenv('DB_HOST') ?: (getenv('MYSQL_ADDON_HOST') ?: 'localhost'));
define('DB_PORT', getenv('DB_PORT') ?: (getenv('MYSQL_ADDON_PORT') ?: '3306'));
define('DB_NAME', getenv('DB_NAME') ?: (getenv('MYSQL_ADDON_DB') ?: 'sistema_hotel'));
define('DB_USER', getenv('DB_USER') ?: (getenv('MYSQL_ADDON_USER') ?: 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQL_ADDON_PASSWORD') !== false ? getenv('MYSQL_ADDON_PASSWORD') : '12345'));
define('DB_CHARSET', 'utf8mb4');

// Credenciales de acceso al sistema
define('ADMIN_USUARIO', 'admin');
// Clave real: admin123  (se valida con password_verify más abajo)
define('ADMIN_CLAVE_HASH', password_hash('admin123', PASSWORD_DEFAULT));

// Configuración general
define('NOMBRE_SISTEMA', 'Sistema de Gestión Hotelera');
date_default_timezone_set('America/Guayaquil');
