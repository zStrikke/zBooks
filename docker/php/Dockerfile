# syntax=docker/dockerfile:1
FROM php:8.4-fpm-bookworm AS base

# Instalador oficial de extensiones de PHP (resuelve dependencias del sistema)
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

# Xdebug va instalado pero apagado: lo enciende XDEBUG_MODE (docker-compose.yml, make xdebug)
RUN install-php-extensions \
        pdo_pgsql pgsql redis intl gd zip bcmath opcache pcntl exif sockets xdebug \
    && apt-get update && apt-get install -y --no-install-recommends git unzip postgresql-client \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node y las dependencias del sistema de Chromium, para los tests de navegador (#167, #202):
# Pest Browser arranca Playwright con node en cada ejecución de la suite. Chromium no va
# en la imagen: lo descarga `make navegador` en el volumen `playwright`. Las dependencias
# del sistema siguen la versión de Playwright de package-lock.json: si cambia, esta capa
# se rehace (make post-pull lanza make build).
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN --mount=type=bind,source=package-lock.json,target=/tmp/package-lock.json \
    ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && PLAYWRIGHT_VERSION=$(node -p "require('/tmp/package-lock.json').packages['node_modules/playwright'].version") \
    && npx --yes "playwright@${PLAYWRIGHT_VERSION}" install-deps chromium \
    && rm -rf /var/lib/apt/lists/* /root/.npm
ENV PLAYWRIGHT_BROWSERS_PATH=/ms-playwright

# Usuario sin privilegios con el mismo UID/GID que el del host (evita ficheros de root en el repo)
ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} zbooks && useradd -m -u ${UID} -g ${GID} -s /bin/bash zbooks \
    && mkdir /ms-playwright && chown zbooks:zbooks /ms-playwright

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-zbooks.ini
COPY docker/php/xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug.ini

WORKDIR /var/www/html
USER zbooks
