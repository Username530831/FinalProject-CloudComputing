# Stage 1: Base PHP 8.3 CLI + ekstensi Laravel, MySQL, dan Redis
FROM php:8.3-cli AS base

RUN set -eu; \
    ok=0; \
    for i in 1 2 3; do \
        if apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev default-mysql-client; then \
            ok=1; break; \
        fi; \
        echo "apt-get percobaan $i gagal, menunggu 3 detik..."; \
        sleep 3; \
    done; \
    [ "$ok" -eq 1 ]; \
    rm -rf /var/lib/apt/lists/*; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql zip; \
    mkdir -p /tmp/phpredis; \
    cd /tmp; \
    ok=0; \
    for i in 1 2 3; do \
        rm -f /tmp/redis-*.tgz; \
        if pecl download redis; then \
            ok=1; break; \
        fi; \
        echo "pecl download redis percobaan $i gagal, menunggu 3 detik..."; \
        sleep 3; \
    done; \
    [ "$ok" -eq 1 ]; \
    tar -xzf /tmp/redis-*.tgz -C /tmp/phpredis; \
    rm -f /tmp/redis-*.tgz; \
    cd /tmp/phpredis/redis-*; \
    phpize; \
    ./configure \
        --enable-redis-igbinary=no \
        --enable-redis-msgpack=no \
        --enable-redis-lzf=no \
        --enable-redis-zstd=no \
        --enable-redis-lz4=no \
        --enable-redis-phpser=no; \
    make -j"$(nproc)"; \
    make install; \
    docker-php-ext-enable redis; \
    cd /; \
    rm -rf /tmp/phpredis; \
    php -r 'foreach (["pdo_mysql","zip","mbstring","redis"] as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "Ekstensi wajib belum terpasang: $e\n"); exit(1); } }'

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Stage 2: Install dev dependencies & jalankan automated test (SQLite in-memory via phpunit.xml)
FROM base AS tester

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts

COPY . .
RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && php artisan package:discover --ansi \
    && cp .env.example .env \
    && php artisan key:generate --force
RUN php artisan test

# Stage 3: Runtime image produksi (tanpa dev dependencies)
FROM base AS runtime

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000

CMD ["sh", "-c", "php artisan config:clear && until php -r 'try { new PDO(\"mysql:host=\" . getenv(\"DB_HOST\") . \";port=\" . getenv(\"DB_PORT\"), getenv(\"DB_USERNAME\"), getenv(\"DB_PASSWORD\")); exit(0); } catch (Exception $e) { exit(1); }'; do sleep 2; done && until php artisan migrate --force; do sleep 2; done && php artisan db:seed --force && php artisan serve --host=0.0.0.0 --port=8000"]