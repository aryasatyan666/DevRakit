FROM php:8.3-apache
RUN if ! php -m | grep -qx pdo_sqlite; then apt-get update && apt-get install -y --no-install-recommends libsqlite3-dev && docker-php-ext-install pdo_sqlite && rm -rf /var/lib/apt/lists/*; fi
WORKDIR /app
COPY public/ /app/public/
COPY src/ /app/src/
COPY bin/ /app/bin/
RUN mkdir -p /app/data && chown www-data:www-data /app/data && chmod 700 /app/data \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /app/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /app/public>\n    Options -Indexes\n    AllowOverride None\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/devrakit.conf \
    && a2enconf devrakit \
    && sed -ri 's/ServerTokens OS/ServerTokens Prod/;s/ServerSignature On/ServerSignature Off/' /etc/apache2/conf-available/security.conf
ENV DATA_DIR=/app/data
EXPOSE 80
