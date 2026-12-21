FROM php:8.6-fpm

# Herramientas básicas y librerías de compilación para uuid
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    uuid-dev \
    && rm -rf /var/lib/apt/lists/*

# Extensiones integradas del core (zip, pdo_pgsql)
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions zip pdo_pgsql mbstring

# Inyectar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Inyectar PIE (PHP Installer for Extensions)
ADD https://github.com/php/pie/releases/latest/download/pie.phar /usr/local/bin/pie
RUN chmod +x /usr/local/bin/pie

# Ejemplo de uso con PIE (si la extensión está publicada en Packagist como paquete php-ext)
# RUN pie install proveedor/extension

# Mientras pecl/uuid no esté migrada a formato PIE, compilarla directamente con phpize:
RUN git clone --depth 1 https://github.com/php/pecl-networking-uuid.git /tmp/uuid \
    && cd /tmp/uuid \
    && phpize \
    && ./configure \
    && make -j$(nproc) \
    && make install \
    && docker-php-ext-enable uuid \
    && rm -rf /tmp/uuid

WORKDIR /var/www/html