# Imagen temporal para `make analisis`: Node y Chromium (imagen oficial de Playwright) más pandoc y DejaVu (la letra de estilo.css).
# No entra en docker-compose: el Makefile la construye y la usa con `docker run --rm`.
# La versión llega del Playwright de node_modules, para que el paquete y el navegador coincidan.
ARG PLAYWRIGHT
FROM mcr.microsoft.com/playwright:v${PLAYWRIGHT}-noble

RUN apt-get update \
    && apt-get install -y --no-install-recommends pandoc fonts-dejavu-core \
    && rm -rf /var/lib/apt/lists/*
