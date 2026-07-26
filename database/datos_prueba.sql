-- datos_prueba.sql

USE sistema_hotel;

-- Tipos de habitación
INSERT INTO TIPO (nombre, precio) VALUES
('Sencilla', 35.00),
('Doble', 55.00),
('Suite', 95.00),
('Familiar', 120.00);

-- Habitaciones (id_tipo referencia el orden de inserción anterior: 1=Sencilla, 2=Doble, 3=Suite, 4=Familiar)
INSERT INTO HABITACION (numero, id_tipo, estado) VALUES
('101', 1, 'Disponible'),
('102', 1, 'Disponible'),
('103', 1, 'Mantenimiento'),
('201', 2, 'Disponible'),
('202', 2, 'Disponible'),
('203', 2, 'Ocupada'),
('301', 3, 'Disponible'),
('302', 3, 'Disponible'),
('401', 4, 'Disponible');

-- Clientes (10 huéspedes)
INSERT INTO CLIENTE (cedula, nombres, apellidos, correo, telefono) VALUES
('1711223344', 'Roberto', 'Gómez Bolaños', 'roberto.gomez@example.com', '0991122334'),
('0988776655', 'Elena', 'Mendoza Ortiz', 'elena.mendoza@example.com', '0988776655'),
('1755443322', 'Alejandro', 'Magno Silva', 'alejandro.magno@example.com', '0977665544'),
('0912345678', 'Sofía', 'Vergara Londoño', 'sofia.vergara@example.com', '0912345678'),
('1712345678', 'Carlos', 'Salazar Ruiz', 'carlos.salazar@example.com', '0987654321'),
('0923456781', 'María', 'Pérez Gómez', 'maria.perez@example.com', '0991234567'),
('1798765432', 'Ana', 'Torres López', 'ana.torres@example.com', '0965432198'),
('0981122334', 'Luis Fernando', 'Camacho Ruiz', 'luis.camacho@example.com', '0981122334'),
('1722334455', 'Gabriela', 'Mistral Rojas', 'gabriela.mistral@example.com', '0972233445'),
('0933445566', 'Diego Armando', 'Maradona Pérez', 'diego.maradona@example.com', '0963344556');

-- Servicios (7 servicios)
INSERT INTO SERVICIO (nombre, descripcion, precio) VALUES
('Desayuno Americano Buffet', 'Desayuno completo estilo buffet en restaurante principal', 15.00),
('Cena Gourmet 3 Tiempos', 'Cena completa con entrada, plato fuerte y postre a la carta', 35.00),
('Sesión Spa & Hidromasaje', 'Sesión de relajación profunda de 50 minutos con aromaterapia', 50.00),
('Servicio Express Lavandería', 'Lavado, secado y planchado de prendas con entrega en 4 horas', 10.00),
('Botella de Vino Tinto Reserva', 'Vino tinto gran reserva seleccionado de nuestra cava', 28.00),
('Traslado VIP al Aeropuerto', 'Traslado privado en vehículo ejecutivo desde/hacia el aeropuerto', 25.00),
('Tour Guiado Centro Histórico', 'Recorrido turístico por los principales monumentos de la ciudad', 40.00);

INSERT IGNORE INTO SERVICIO (id_servicio, nombre, descripcion, precio) VALUES
(9998, 'Check-in Anticipado', 'Recargo por llegada temprana según política del hotel', 0.00),
(9999, 'Salida Anticipada', 'Ajuste por check-out anticipado sin devolución según política del hotel', 0.00);

-- Gastos (7 gastos: generales o específicos por habitación)
INSERT INTO GASTOS (descripcion, monto, fecha, id_habitacion) VALUES
('Mantenimiento preventivo piscina y zona de jardines (General)', 120.00, CURDATE(), NULL),
('Reparación de iluminación LED y plomería en Habitación 302', 45.00, CURDATE(), 6),
('Mantenimiento de aire acondicionado en Habitación 101', 55.00, CURDATE(), 1),
('Limpieza profunda y pintura en Sala Común y Lobby (General)', 85.50, CURDATE(), NULL),
('Mantenimiento de equipos informáticos en Recepción (General)', 60.00, CURDATE(), NULL),
('Reparación de cerradura electrónica en Habitación 202', 35.00, CURDATE(), 4),
('Mantenimiento de caldera general y sistema eléctrico (General)', 40.00, CURDATE(), NULL);
