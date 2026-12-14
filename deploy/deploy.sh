#!/usr/bin/env bash
# Publica una versión nueva de OBRAVA.CL en /opt/obrava.
# Ejecutar como el usuario de despliegue:
#   sudo -u deploy bash /opt/obrava/deploy.sh
# Variables opcionales: BRANCH (main), REPO_URL.
set -euo pipefail

APP_DIR="${APP_DIR:-/opt/obrava}"
BRANCH="${BRANCH:-main}"
REPO_URL="${REPO_URL:-https://github.com/JoseLatorreM/Obrava.git}"
DEPLOY_USER="${DEPLOY_USER:-deploy}"

log()  { printf '\n==> %s\n' "$*"; }
fail() { printf '\n[ERROR] %s\n' "$*" >&2; exit 1; }

cd "$APP_DIR"
[[ "$(id -un)" == "$DEPLOY_USER" ]] || fail "Ejecutar como ${DEPLOY_USER} (sudo -u ${DEPLOY_USER} bash ${APP_DIR}/deploy.sh)."
[[ -f .env ]] || fail "Falta ${APP_DIR}/.env. Ejecuta provision.sh."
[[ -f shared/.env ]] || fail "Falta ${APP_DIR}/shared/.env. Ejecuta provision.sh."

RUN_UID="$(id -u)"
RUN_GID="$(id -g)"
compose_run() { docker compose run --rm --user "${RUN_UID}:${RUN_GID}" "$@"; }

log "Código (${BRANCH})"
if [[ -d app/.git ]]; then
    git -C app fetch --depth 1 origin "$BRANCH"
    git -C app checkout -q "$BRANCH" 2>/dev/null || git -C app checkout -q -b "$BRANCH" "origin/$BRANCH"
    git -C app reset --hard "origin/$BRANCH"
else
    git clone --depth 1 --branch "$BRANCH" "$REPO_URL" app
fi

# Punto de montaje de shared/.env. Si Docker lo crea, queda root y luego
# deploy no puede ajustar permisos; lo creamos nosotros antes de Compose.
# No borrar un archivo existente: el bind mount de Docker apunta a ese path.
if [[ ! -f app/.env ]]; then
    rm -rf app/.env
    touch app/.env
fi

log "Verificando .env"
if ! docker compose exec -T php test -s /var/www/html/.env 2>/dev/null; then
    log "El .env no está montado; recreando php, queue y scheduler"
    docker compose up -d --force-recreate php queue scheduler
    docker compose exec -T web nginx -s reload || true
fi

if ! docker compose exec -T php sh -c 'grep -q "^APP_KEY=base64:" /var/www/html/.env'; then
    fail "APP_KEY no está disponible en /var/www/html/.env. Revisa shared/.env y el montaje de Docker."
fi

log "Composer"
compose_run php composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

log "Assets (Vite)"
docker compose run --rm node sh -c 'npm ci --no-audit --no-fund && npm run build'

if ! grep -q '^APP_KEY=base64:' shared/.env; then
    log "Generando APP_KEY"
    compose_run php php artisan key:generate --force
fi
chgrp www-data shared/.env
chmod 640 shared/.env

log "Migraciones"
compose_run php php artisan migrate --force

log "Storage link"
compose_run php php artisan storage:link

log "Cachés"
compose_run php php artisan config:cache
compose_run php php artisan view:cache
compose_run php php artisan event:cache
# route:cache se omite: routes/web.php y routes/admin.php tienen closures.

log "SEO"
compose_run php php artisan obrava:generate-seo

log "Permisos de lectura para Nginx"
chmod -R a+rX app
# El scheduler corre como 33:33 y debe poder regenerar sitemap/robots/llms en public/.
chmod -R a+rwX app/public

log "Levantando servicios"
docker compose up -d --remove-orphans
# nginx resuelve "php" al arrancar; si el contenedor cambia de IP, hay que recargarlo.
docker compose exec -T web nginx -s reload || docker compose restart web
docker compose restart queue scheduler

# Si Docker perdió el bind mount del .env al recrear, se recupera antes del
# health check y se reconstruyen las cachés con el APP_KEY correcto.
if ! docker compose exec -T php test -s /var/www/html/.env 2>/dev/null; then
    log "Restaurando montaje de .env"
    docker compose up -d --force-recreate php queue scheduler
    docker compose exec -T web nginx -s reload || true
    compose_run php php artisan config:cache
    compose_run php php artisan view:cache
    compose_run php php artisan event:cache
fi

if ! docker compose exec -T php sh -c 'grep -q "^APP_KEY=base64:" /var/www/html/.env'; then
    fail "APP_KEY no está disponible después del despliegue. Revisa shared/.env y el montaje de Docker."
fi

log "Health check"
HEALTH_OK=0
for _ in 1 2 3 4 5 6; do
    if curl -kfsS --resolve obrava.cl:443:127.0.0.1 https://obrava.cl/up >/dev/null 2>&1 \
        || curl -fsS -H 'Host: obrava.cl' http://127.0.0.1/up >/dev/null 2>&1; then
        HEALTH_OK=1
        break
    fi
    sleep 2
done
[[ "$HEALTH_OK" -eq 1 ]] || fail "Health check falló. Revisa 'docker compose logs php web' y shared/storage/logs."

log "Despliegue terminado"
docker compose ps
