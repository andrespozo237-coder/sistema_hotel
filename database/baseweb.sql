-- Crear la base de datos
CREATE DATABASE sistema_hotel;
USE sistema_hotel;

-- 1. Tabla TIPO
CREATE TABLE TIPO (
    id_tipo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL
);

-- 2. Tabla HABITACION
CREATE TABLE HABITACION (
    id_habitacion INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(10) NOT NULL,
    id_tipo INT NOT NULL,
    estado VARCHAR(20) NOT NULL, 
    FOREIGN KEY (id_tipo) REFERENCES TIPO(id_tipo)
);

-- 3. Tabla CLIENTE
CREATE TABLE CLIENTE (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    cedula VARCHAR(15) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    telefono VARCHAR(20)
);

-- 4. Tabla SERVICIO
CREATE TABLE SERVICIO (
    id_servicio INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255),
    precio DECIMAL(10, 2) NOT NULL
);

-- 5. Tabla RESERVA
CREATE TABLE RESERVA (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_habitacion INT NOT NULL,
    fecha_ingreso DATE NOT NULL,
    fecha_salida DATE NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    monto_servicios DECIMAL(10, 2) DEFAULT 0.00,
    estado VARCHAR(20) NOT NULL,
    FOREIGN KEY (id_cliente) REFERENCES CLIENTE(id_cliente),
    FOREIGN KEY (id_habitacion) REFERENCES HABITACION(id_habitacion)
);

-- 6. Tabla RESERVA_SERVICIO (Tabla intermedia para relacionar RESERVA con SERVICIO)
CREATE TABLE RESERVA_SERVICIO (
    id_reserva_servicio INT AUTO_INCREMENT PRIMARY KEY,
    id_reserva INT NOT NULL,
    id_servicio INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_reserva) REFERENCES RESERVA(id_reserva) ON DELETE CASCADE,
    FOREIGN KEY (id_servicio) REFERENCES SERVICIO(id_servicio)
);

-- 7. Tabla GASTOS (Conectada a HABITACION para gastos específicos de habitaciones o NULL para generales)
CREATE TABLE GASTOS (
    id_gasto INT AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(150) NOT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    fecha DATE NOT NULL,
    id_habitacion INT NULL,
    FOREIGN KEY (id_habitacion) REFERENCES HABITACION(id_habitacion) ON DELETE SET NULL
);