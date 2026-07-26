===========================================================
 SISTEMA DE GESTIÓN HOTELERA — README
===========================================================

Proyecto académico desarrollado en PHP puro (PDO) + JavaScript
(fetch/AJAX) + HTML/CSS, sin frameworks y sin contenedores.
Corresponde a las partes:
  2. Interfaces gráficas (frontend)
  3. Lógica del negocio (backend)

-----------------------------------------------------------
1. REQUISITOS
-----------------------------------------------------------
- Servidor local con PHP 8.x y extensión PDO MySQL (XAMPP,
  Laragon, WampServer o similar).
- MySQL / MariaDB.

-----------------------------------------------------------
2. INSTALACIÓN
-----------------------------------------------------------
1) IMPORTANTE sobre la ruta: las páginas usan enlaces absolutos
   que empiezan en "/" (por ejemplo /dashboard.php,
   /frontend/css/dashboard.css, /backend/includes/...). Por eso
   el proyecto debe quedar en la RAÍZ del servidor web:

     - Copie el CONTENIDO de esta carpeta (no la carpeta en sí)
       directamente dentro de htdocs (XAMPP) o www (Laragon).
       Es decir, htdocs/index.php, htdocs/backend/, htdocs/frontend/, etc.

     - Si prefiere mantenerlo en una subcarpeta (por ejemplo
       htdocs/sistema_hotel), cree un Virtual Host / alias de
       Apache que apunte su DocumentRoot a esa subcarpeta, para
       que siga siendo la raíz "/" desde el navegador.

2) Cree la base de datos ejecutando, EN ESTE ORDEN, en su
   gestor de MySQL (phpMyAdmin, HeidiSQL, consola, etc.):

     a) database/baseweb.sql       (estructura oficial, sin modificar)
     b) database/datos_prueba.sql  (datos de ejemplo, opcional
                                     pero recomendado para probar
                                     el sistema de inmediato)

3) Revise backend/includes/config.php y ajuste, si su entorno
   lo requiere, el usuario/clave de MySQL (por defecto: root
   sin contraseña, típico de XAMPP/Laragon).

4) Abra en el navegador:
       http://localhost/index.php

5) Inicie sesión con:
       Usuario: admin
       Clave:   admin123

   (Nota: la base de datos sistema_hotel no incluye una tabla
   de usuarios, por lo que las credenciales del panel se
   definen directamente en backend/includes/config.php.)

-----------------------------------------------------------
3. ESTRUCTURA DEL PROYECTO
-----------------------------------------------------------
/ (raíz del proyecto)
├── backend/
│   └── includes/
│       ├── sidebar.php            Menú lateral compartido
│       ├── config.php             Configuración y credenciales
│       ├── conexion.php           Conexión PDO a la base de datos
│       ├── sesion.php             Control de sesión / respuestas JSON
│       ├── api_clientes.php       CRUD de clientes
│       ├── api_habitaciones.php   CRUD de tipos/habitaciones + disponibilidad
│       ├── api_reservas.php       Lógica de negocio de reservas
│       ├── api_pagos.php          Registro de pagos
│       ├── generar_factura.php    Comprobante imprimible
│       ├── logout.php             Cierre de sesión
│       └── procesar_login.php     Validación de acceso
├── frontend/
│   ├── css/
│   │   ├── dashboard.css          Estilos globales (layout, tablas, modales)
│   │   └── reservas.css           Estilos de la página de reservas
│   └── js/
│       ├── clientes.js
│       ├── catalogo.js
│       ├── reservas.js
│       └── historial.js
├── database/
│   ├── baseweb.sql                Script original (idéntico al entregado)
│   └── datos_prueba.sql           Datos de ejemplo (opcional)
├── catalogo.php                   Tipos de habitación y habitaciones
├── clientes.php                   Gestión de clientes
├── dashboard.php                  Panel principal con indicadores
├── historial.php                  Historial de reservas y pagos
├── index.php                      Login
└── reservas.php                   Registro de nuevas reservas

-----------------------------------------------------------
4. FUNCIONALIDADES PRINCIPALES
-----------------------------------------------------------
- Login con sesión PHP (sin tabla de usuarios en la BD).
- Dashboard con indicadores: habitaciones disponibles/ocupadas/
  en mantenimiento, clientes, reservas activas e ingresos del mes.
- CRUD completo de clientes (con validación de cédula, correo y
  teléfono, y bloqueo de eliminación si tiene reservas asociadas).
- CRUD completo de tipos de habitación y habitaciones.
- Módulo de reservas: búsqueda de disponibilidad real por fechas
  (verifica cruces de fechas contra reservas activas), selección
  de cliente, cálculo automático de noches y total.
- Historial de reservas con filtros por estado y búsqueda, cambio
  de estado (Pendiente/Confirmada/Cancelada/Finalizada) con
  actualización coherente del estado físico de la habitación,
  registro de pagos con control de saldo pendiente.
- Generación de comprobante de reserva imprimible.

-----------------------------------------------------------
5. NOTAS IMPORTANTES
-----------------------------------------------------------
- La base de datos (baseweb.sql) se entrega EXACTAMENTE igual
  a la recibida, sin ninguna alteración en su estructura.
- Todas las consultas usan PDO con sentencias preparadas.
- Todas las operaciones de escritura validan los datos tanto en
  el frontend (HTML5) como en el backend (PHP), y manejan los
  errores de llave foránea de forma controlada (por ejemplo, no
  se puede eliminar una habitación con reservas asociadas).
