<?php
require_once __DIR__ . '/../backend/includes/conexion.php';

try {
    $pdo = obtenerConexion();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    
    // Limpiar todas las tablas
    $pdo->exec("TRUNCATE TABLE RESERVA_SERVICIO;");
    $pdo->exec("TRUNCATE TABLE RESERVA;");
    $pdo->exec("TRUNCATE TABLE CLIENTE;");
    $pdo->exec("TRUNCATE TABLE HABITACION;");
    $pdo->exec("TRUNCATE TABLE TIPO;");
    $pdo->exec("TRUNCATE TABLE SERVICIO;");
    $pdo->exec("TRUNCATE TABLE GASTOS;");
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 1. TIPOS
    $pdo->exec("INSERT INTO TIPO (id_tipo, nombre, precio) VALUES
        (1, 'Sencilla Estándar', 45.00),
        (2, 'Doble Superior', 75.00),
        (3, 'Suite Ejecutiva', 135.00),
        (4, 'Suite Presidencial', 220.00);");

    // 2. HABITACIONES
    $pdo->exec("INSERT INTO HABITACION (id_habitacion, numero, id_tipo, estado) VALUES
        (1, '101', 1, 'Disponible'),
        (2, '102', 1, 'Disponible'),
        (3, '201', 2, 'Disponible'),
        (4, '202', 2, 'Disponible'),
        (5, '301', 3, 'Disponible'),
        (6, '302', 3, 'Mantenimiento'),
        (7, '401', 4, 'Disponible');");

    // 3. CLIENTES (10 huéspedes)
    $pdo->exec("INSERT INTO CLIENTE (id_cliente, cedula, nombres, apellidos, correo, telefono) VALUES
        (1, '1711223344', 'Roberto', 'Gómez Bolaños', 'roberto.gomez@example.com', '0991122334'),
        (2, '0988776655', 'Elena', 'Mendoza Ortiz', 'elena.mendoza@example.com', '0988776655'),
        (3, '1755443322', 'Alejandro', 'Magno Silva', 'alejandro.magno@example.com', '0977665544'),
        (4, '0912345678', 'Sofía', 'Vergara Londoño', 'sofia.vergara@example.com', '0912345678'),
        (5, '1712345678', 'Carlos', 'Salazar Ruiz', 'carlos.salazar@example.com', '0987654321'),
        (6, '0923456781', 'María', 'Pérez Gómez', 'maria.perez@example.com', '0991234567'),
        (7, '1798765432', 'Ana', 'Torres López', 'ana.torres@example.com', '0965432198'),
        (8, '0981122334', 'Luis Fernando', 'Camacho Ruiz', 'luis.camacho@example.com', '0981122334'),
        (9, '1722334455', 'Gabriela', 'Mistral Rojas', 'gabriela.mistral@example.com', '0972233445'),
        (10, '0933445566', 'Diego Armando', 'Maradona Pérez', 'diego.maradona@example.com', '0963344556');");

    // 4. SERVICIOS (7 servicios)
    $pdo->exec("INSERT INTO SERVICIO (id_servicio, nombre, descripcion, precio) VALUES
        (1, 'Desayuno Americano Buffet', 'Desayuno completo estilo buffet en restaurante principal', 15.00),
        (2, 'Cena Gourmet 3 Tiempos', 'Cena completa con entrada, plato fuerte y postre a la carta', 35.00),
        (3, 'Sesión Spa & Hidromasaje', 'Sesión de relajación profunda de 50 minutos con aromaterapia', 50.00),
        (4, 'Servicio Express Lavandería', 'Lavado, secado y planchado de prendas con entrega en 4 horas', 10.00),
        (5, 'Botella de Vino Tinto Reserva', 'Vino tinto gran reserva seleccionado de nuestra cava', 28.00),
        (6, 'Traslado VIP al Aeropuerto', 'Traslado privado en vehículo ejecutivo desde/hacia el aeropuerto', 25.00),
        (7, 'Tour Guiado Centro Histórico', 'Recorrido turístico por los principales monumentos de la ciudad', 40.00),
        (9998, 'Check-in Anticipado', 'Recargo por llegada temprana según política del hotel', 0.00),
        (9999, 'Salida Anticipada', 'Ajuste por check-out anticipado sin devolución según política del hotel', 0.00);");

    // 5. GASTOS (7 gastos: generales o específicos por habitación)
    $pdo->exec("INSERT INTO GASTOS (descripcion, monto, fecha, id_habitacion) VALUES
        ('Mantenimiento preventivo piscina y zona de jardines (General)', 120.00, CURDATE(), NULL),
        ('Reparación de iluminación LED y plomería en Habitación 302', 45.00, CURDATE(), 6),
        ('Mantenimiento de aire acondicionado en Habitación 101', 55.00, CURDATE(), 1),
        ('Limpieza profunda y pintura en Sala Común y Lobby (General)', 85.50, CURDATE(), NULL),
        ('Mantenimiento de equipos informáticos en Recepción (General)', 60.00, CURDATE(), NULL),
        ('Reparación de cerradura electrónica en Habitación 202', 35.00, CURDATE(), 4),
        ('Mantenimiento de caldera general y sistema eléctrico (General)', 40.00, CURDATE(), NULL);");

    echo "¡Base de datos reiniciada y poblada con éxito con nuevos datos de prueba limpios!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
