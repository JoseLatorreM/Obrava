#!/usr/bin/env bash
# Emite el certificado HTTPS con Certbot (contenedor) y activa el vhost SSL.
# Requiere que obrava.cl y www.obrava.cl apunten al servidor.
#
# Uso:
#   sudo bash /opt/obrava/ssl.sh
set -euo pipefail

APP_DIR="${APP_DIR:-/opt/obrava}"
DOMAIN="${DOMAIN:-obrava.cl}"
EMAIL="${EMAIL:-admin@obrava.cl}"
EXPECTED_IP="${EXPECTED_IP:-190.114.252.57}"
DEPLOY_USER="${DEPLOY_USER:-deploy}"

fail() { printf '\n[ERROR] %s\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || fail "Ejecutar como root."
cd "$APP_DIR"

RESOLVED="$(dig +short @1.1.1.1 A "$DOMAIN" | tail -1)"
[[ "$RESOLVED" == "$EXPECTED_IP" ]] || fail "${DOMAIN} resuelve a '${RESOLVED:-nada}' (1.1.1.1) y se esperaba '${EXPECTED_IP}'."

docker compose up -d web
docker compose run --rm certbot certonly --webroot -w /var/www/certbot \
    -d "$DOMAIN" -d "www.$DOMAIN" \
    --email "$EMAIL" --agree-tos --no-eff-email

cp docker/nginx/ssl.conf docker/nginx/conf.d/obrava.conf
docker compose exec -T web nginx -t
docker compose exec -T web nginx -s reload

if grep -q '^APP_URL=http' shared/.env; then
    sed -i "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" shared/.env
    chown "$DEPLOY_USER:www-data" shared/.env
    chmod 640 shared/.env
    docker compose run --rm --user "$(id -u "$DEPLOY_USER"):$(id -g "$DEPLOY_USER")" \
        php php artisan config:cache
fi

printf '\nHTTPS listo para %s.\n' "$DOMAIN"
