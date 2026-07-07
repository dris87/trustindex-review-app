# syntax=docker/dockerfile:1

###############################################################################
# Trustindex review app — single-stage PHP image.
#
# The whole application (PHP + the SQLite database file) runs in one container.
# No separate database service is needed: SQLite lives as a file under var/,
# which is kept on a named volume so data survives container restarts.
###############################################################################
FROM php:8.4-cli-bookworm

# --- System + PHP extensions -------------------------------------------------
# pdo_sqlite/sqlite3 : the database driver (critical for this app)
# intl               : Symfony/Twig localisation helpers
# zip, unzip, git    : required by Composer to install packages from dist/source
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
        libicu-dev \
        libsqlite3-dev \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_sqlite \
        intl \
        zip \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# --- Composer ----------------------------------------------------------------
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

# --- Dependency layer (cached) ----------------------------------------------
# Copy only the manifests first so `composer install` is re-run only when
# dependencies actually change, not on every source edit.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-scripts --no-interaction --prefer-dist --no-progress

# --- Application source ------------------------------------------------------
COPY . .

# Finish the Composer install now that the full source tree is present
# (auto-scripts such as cache:clear need the app code and config).
RUN composer dump-autoload --optimize \
    && composer run-script post-install-cmd --no-interaction || true

# The runtime user must own var/ so it can write the SQLite DB, cache and logs.
RUN chmod -R ug+rw var && chown -R www-data:www-data var

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["entrypoint.sh"]
# PHP's built-in web server with a small router that emulates front-controller
# rewriting (static files served directly, everything else via public/index.php).
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/router.php"]
