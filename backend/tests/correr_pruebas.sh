#!/usr/bin/env bash
# Prepara una base de pruebas limpia, levanta el backend con el simulador de Webpay y corre las pruebas.
# Requiere: php 8.2+, mysql/mariadb en marcha y un usuario "astrid" (clave "astrid_test") con permisos sobre store_astrid.
set -e
cd "$(dirname "$0")/.."
mysql_cmd=${MYSQL_CMD:-mariadb}

$mysql_cmd -uroot -e "DROP DATABASE IF EXISTS store_astrid; CREATE USER IF NOT EXISTS 'astrid'@'%' IDENTIFIED BY 'astrid_test'; CREATE USER IF NOT EXISTS 'astrid'@'localhost' IDENTIFIED BY 'astrid_test'; GRANT ALL ON store_astrid.* TO 'astrid'@'%'; GRANT ALL ON store_astrid.* TO 'astrid'@'localhost'; FLUSH PRIVILEGES;"
$mysql_cmd -uroot < database/schema.sql

cp -f .env .env.respaldo 2>/dev/null || true
cat > .env <<ENV
APP_ENV=desarrollo
DB_HOST=127.0.0.1
DB_NAME=store_astrid
DB_USER=astrid
DB_PASS=astrid_test
APP_URL=http://127.0.0.1:8081
RESULTADO_URL=http://127.0.0.1:8081/resultado.html
WEBPAY_ENV=integracion
ENV
mkdir -p tests/tmp uploads/productos && rm -f tests/tmp/* uploads/productos/*.png uploads/productos/*.jpg uploads/productos/*.webp

php -d auto_prepend_file="$PWD/tests/simulador_webpay.php" -d upload_max_filesize=3M -d post_max_size=8M -S 127.0.0.1:8081 -t . >tests/tmp/servidor.log 2>&1 &
PID=$!
trap 'kill $PID 2>/dev/null; rm -f uploads/productos/*.png uploads/productos/*.jpg uploads/productos/*.webp; if [ -f .env.respaldo ]; then mv -f .env.respaldo .env; else rm -f .env; fi' EXIT
sleep 1
php tests/correr_pruebas.php
