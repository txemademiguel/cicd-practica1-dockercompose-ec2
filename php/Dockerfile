# Archivo: php/Dockerfile
# 1. Imagen base oficial de PHP FastCGI en versión ligera Alpine
FROM php:8.3-fpm-alpine

# 2. Instalación de extensiones PDO para MySQL/MariaDB
RUN docker-php-ext-install pdo pdo_mysql

# 3. Directorio de trabajo en el contenedor
WORKDIR /var/www/html

# 4. Copia del código fuente de la aplicación
COPY ./src /var/www/html

# 5. Exposición del puerto interno FastCGI
EXPOSE 9000
