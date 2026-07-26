<?php
// conexion.php

require_once __DIR__ . '/config.php';

function obtenerConexion(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
            try {
                $colsMonto = $pdo->query("SHOW COLUMNS FROM RESERVA LIKE 'monto_servicios'")->fetchAll();
                if (empty($colsMonto)) {
                    $pdo->exec("ALTER TABLE RESERVA ADD COLUMN monto_servicios DECIMAL(10,2) DEFAULT 0.00 AFTER total");
                }
                $colsServAdic = $pdo->query("SHOW COLUMNS FROM RESERVA LIKE 'servicios_adicionales'")->fetchAll();
                if (!empty($colsServAdic)) {
                    try { $pdo->exec("ALTER TABLE RESERVA DROP COLUMN servicios_adicionales"); } catch (Exception $ex) {}
                }
                
                // Migración automática: Crear tabla RESERVA_SERVICIO si no existe
                $pdo->exec("CREATE TABLE IF NOT EXISTS RESERVA_SERVICIO (
                    id_reserva_servicio INT AUTO_INCREMENT PRIMARY KEY,
                    id_reserva INT NOT NULL,
                    id_servicio INT NOT NULL,
                    cantidad INT NOT NULL DEFAULT 1,
                    precio_unitario DECIMAL(10, 2) NOT NULL,
                    subtotal DECIMAL(10, 2) NOT NULL,
                    FOREIGN KEY (id_reserva) REFERENCES RESERVA(id_reserva) ON DELETE CASCADE,
                    FOREIGN KEY (id_servicio) REFERENCES SERVICIO(id_servicio)
                )");

                // Migración automática: Servicios del sistema para Check-in / Check-out anticipados (IDs 9998 y 9999)
                $pdo->exec("INSERT IGNORE INTO SERVICIO (id_servicio, nombre, descripcion, precio) VALUES 
                    (9998, 'Check-in Anticipado', 'Recargo por llegada temprana según política del hotel', 0.00),
                    (9999, 'Salida Anticipada', 'Ajuste por check-out anticipado sin devolución según política del hotel', 0.00)");

                // Migración automática: Añadir id_habitacion a GASTOS si no existe
                $colsGastos = $pdo->query("SHOW COLUMNS FROM GASTOS LIKE 'id_habitacion'")->fetchAll();
                if (empty($colsGastos)) {
                    $pdo->exec("ALTER TABLE GASTOS 
                        ADD COLUMN id_habitacion INT NULL AFTER fecha,
                        ADD CONSTRAINT fk_gasto_hab FOREIGN KEY (id_habitacion) REFERENCES HABITACION(id_habitacion) ON DELETE SET NULL");
                }

                // Si por versiones previas existía id_servicio en GASTOS, la eliminamos (los servicios son solo para clientes/reservas)
                $colsSrv = $pdo->query("SHOW COLUMNS FROM GASTOS LIKE 'id_servicio'")->fetchAll();
                if (!empty($colsSrv)) {
                    try { $pdo->exec("ALTER TABLE GASTOS DROP FOREIGN KEY fk_gasto_srv"); } catch (Exception $ex) {}
                    try { $pdo->exec("ALTER TABLE GASTOS DROP COLUMN id_servicio"); } catch (Exception $ex) {}
                }
            } catch (Exception $ex) {
                // Ignorar si la tabla aún no se ha creado o no hay permisos
            }
        } catch (PDOException $e) {
            http_response_code(500);
            die('Error de conexión a la base de datos: ' . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}
