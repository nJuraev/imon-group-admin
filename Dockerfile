FROM php:8.3-fpm

# Установка системных зависимостей + Node.js
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libpq-dev \
    libzip-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql mbstring exif pcntl bcmath gd zip

# Node.js устанавливается локально для разработки

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Создание пользователя для работы
RUN groupadd -g 1000 www
RUN useradd -u 1000 -ms /bin/bash -g www www

# Установка рабочей директории
WORKDIR /var/www

# Копирование всех файлов приложения
COPY --chown=www:www . /var/www

# Frontend собирается локально во время разработки

# Создание необходимых папок и установка прав доступа
RUN mkdir -p /var/www/bootstrap/cache \
    && chown -R www:www /var/www \
    && chmod -R 755 /var/www/storage \
    && chmod -R 755 /var/www/bootstrap/cache

# Переключение на пользователя www
USER www

# Установка зависимостей
RUN composer install --no-scripts --no-autoloader
RUN composer dump-autoload --optimize

# Возврат на root для настройки PHP
USER root

# Копирование кастомной конфигурации PHP
COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini

# Экспозиция порта
EXPOSE 9000

# Запуск PHP-FPM
CMD ["php-fpm"]
