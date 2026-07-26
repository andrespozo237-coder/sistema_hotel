# Dockerfile para despliegue en Render (PHP 8.2 + Apache + MySQL PDO)
FROM php:8.2-apache

# Instalar extensiones de PHP necesarias (PDO MySQL)
RUN docker-php-ext-install pdo pdo_mysql

# Habilitar mod_rewrite de Apache (útil para redirecciones y ruteo)
RUN a2enmod rewrite

# Configurar Apache para escuchar en el puerto 10000 (puerto por defecto de Render) además del 80
RUN echo "Listen 10000" >> /etc/apache2/ports.conf && \
    sed -i 's/<VirtualHost \*:80>/<VirtualHost \*:80 \*:10000>/g' /etc/apache2/sites-available/000-default.conf

# Establecer el directorio de trabajo
WORKDIR /var/www/html

# Copiar el código del proyecto a la carpeta /sistema_hotel/
# (Esto preserva todas las rutas hardcodeadas '/sistema_hotel/...' del proyecto sin modificarlas)
COPY . /var/www/html/sistema_hotel/

# Crear un archivo index.php en la raíz del servidor que redirija automáticamente al sistema
RUN echo "<?php header('Location: /sistema_hotel/index.php'); exit; ?>" > /var/www/html/index.php

# Ajustar permisos para el usuario del servidor web
RUN chown -R www-data:www-data /var/www/html

# Exponer puertos
EXPOSE 80 10000
