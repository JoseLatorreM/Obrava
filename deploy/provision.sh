#!/usr/bin/env bash
# Aprovisiona el VPS con Docker + Docker Compose y deja /opt/obrava listo.
# Ejecutar como root en Ubuntu 24.04.
#
# Uso:
#   sudo DEPLOY_SSH_PUBKEY="$(cat ~/.ssh/id_ed25519.pub)" bash provision.sh
set -euo pipefail

DEPLOY_USER="${DEPLOY_USER:-deploy}"
APP_DIR="${APP_DIR:-/opt/obrava}"
TZ_NAME="${TZ_NAME:-America/Santiago}"
SWAP_SIZE="${SWAP_SIZE:-2G}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

log()  { printf '\n==> %s\n' "$*"; }
fail() { printf '\n[ERROR] %s\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || fail "Ejecutar como root."
grep -q '^VERSION_ID="24.04"' /etc/os-release || fail "Probado en Ubuntu 24.04."

export DEBIAN_FRONTEND=noninteractive

log "Actualizando el sistema"
apt-get update
apt-get -y upgrade

log "Zona horaria y swap"
timedatectl set-timezone "$TZ_NAME"
if ! swapon --show | grep -q .; then
    fallocate -l "$SWAP_SIZE" /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

log "Paquetes base"
apt-get -y install ca-certificates curl gnupg ufw fail2ban unattended-upgrades

log "Repositorio oficial de Docker"
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
cat > /etc/apt/sources.list.d/docker.list <<EOF
deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable
EOF
apt-get update
apt-get -y install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

log "Límites de logs de Docker"
install -d -m 755 /etc/docker
cat > /etc/docker/daemon.json <<'EOF'
{
  "log-driver": "json-file",
  "log-opts": { "max-size": "20m", "max-file": "3" }
}
EOF
systemctl enable --now docker
systemctl restart docker

log "Usuario ${DEPLOY_USER}"
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
fi
usermod -aG docker "$DEPLOY_USER"
usermod -aG www-data "$DEPLOY_USER"

PUBKEY="${DEPLOY_SSH_PUBKEY:-}"
if [[ -z "$PUBKEY" && -f "${DEPLOY_SSH_PUBKEY_FILE:-/root/deploy_key.pub}" ]]; then
    PUBKEY="$(cat "${DEPLOY_SSH_PUBKEY_FILE:-/root/deploy_key.pub}")"
fi
if [[ -n "$PUBKEY" ]]; then
    install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh"
    touch "/home/$DEPLOY_USER/.ssh/authorized_keys"
    while IFS= read -r key; do
        [[ -z "$key" ]] && continue
        grep -qF "$key" "/home/$DEPLOY_USER/.ssh/authorized_keys" || printf '%s\n' "$key" >> "/home/$DEPLOY_USER/.ssh/authorized_keys"
    done <<< "$PUBKEY"
    chown "$DEPLOY_USER:$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh/authorized_keys"
    chmod 600 "/home/$DEPLOY_USER/.ssh/authorized_keys"
else
    log "AVISO: sin llave SSH para ${DEPLOY_USER}."
fi

log "Estructura ${APP_DIR}"
install -d -m 755 /opt/obrava
cp -R "$SCRIPT_DIR"/. /opt/obrava/
install -d -m 755 "$APP_DIR/docker/nginx/conf.d" "$APP_DIR/app" "$APP_DIR/certbot" "$APP_DIR/letsencrypt"
install -d -m 2775 -o "$DEPLOY_USER" -g www-data \
    "$APP_DIR/shared/storage/app/private" \
    "$APP_DIR/shared/storage/app/public" \
    "$APP_DIR/shared/storage/app/sii" \
    "$APP_DIR/shared/storage/framework/cache/data" \
    "$APP_DIR/shared/storage/framework/sessions" \
    "$APP_DIR/shared/storage/framework/views" \
    "$APP_DIR/shared/storage/logs"
chown -R "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR"
chown -R "$DEPLOY_USER:www-data" "$APP_DIR/shared/storage"
chmod -R 2775 "$APP_DIR/shared/storage"

log "Variables de Compose"
HOST_UID="$(id -u "$DEPLOY_USER")"
HOST_GID="$(id -g "$DEPLOY_USER")"
cd "$APP_DIR"
if [[ ! -f .env ]]; then
    DB_PASSWORD="$(openssl rand -hex 24)"
    DB_ROOT_PASSWORD="$(openssl rand -hex 24)"
    cp env.compose.example .env
    sed -i \
        -e "s|__DB_PASSWORD__|${DB_PASSWORD}|" \
        -e "s|__DB_ROOT_PASSWORD__|${DB_ROOT_PASSWORD}|" \
        -e "s|^HOST_UID=.*|HOST_UID=${HOST_UID}|" \
        -e "s|^HOST_GID=.*|HOST_GID=${HOST_GID}|" \
        .env
fi

log "Entorno de Laravel"
if [[ ! -f shared/.env ]]; then
    # shellcheck disable=SC1091
    source .env
    cp env.laravel.example shared/.env
    sed -i \
        -e "s|__DB_PASSWORD__|${DB_PASSWORD}|" \
        -e "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" \
        -e "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" \
        shared/.env
fi
chown "$DEPLOY_USER:$DEPLOY_USER" .env
chmod 640 .env
chown "$DEPLOY_USER:www-data" shared/.env
chmod 640 shared/.env

if grep -q '^APP_KEY=$' shared/.env; then
    APP_KEY_VALUE="base64:$(openssl rand -base64 32 | tr -d '\n')"
    sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY_VALUE}|" shared/.env
    chown "$DEPLOY_USER:www-data" shared/.env
    chmod 640 shared/.env
fi

log "Vhost HTTP"
if [[ -f letsencrypt/live/obrava.cl/fullchain.pem ]]; then
    log "Certificado existente: se conserva docker/nginx/conf.d/obrava.conf."
elif [[ ! -f docker/nginx/conf.d/obrava.conf ]]; then
    cp docker/nginx/http.conf docker/nginx/conf.d/obrava.conf
fi

log "Cachés de Composer y npm"
docker volume create obrava-composer-cache >/dev/null
docker volume create obrava-npm-cache >/dev/null
docker run --rm -v obrava-composer-cache:/data alpine chown -R "${HOST_UID}:${HOST_GID}" /data
docker run --rm -v obrava-npm-cache:/data alpine chown -R "${HOST_UID}:${HOST_GID}" /data

log "Construyendo la imagen PHP 8.5"
docker compose build php
docker compose pull web mysql >/dev/null

log "Firewall y fail2ban"
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable
systemctl enable --now fail2ban

log "Actualizaciones automáticas de seguridad"
cat > /etc/apt/apt.conf.d/20auto-upgrades <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
EOF
systemctl enable --now unattended-upgrades

log "Backups y renovación de certificados"
install -m 755 "$APP_DIR/backup.sh" /usr/local/bin/obrava-backup
install -m 664 -o "$DEPLOY_USER" -g www-data /dev/null /var/log/obrava-backup.log
install -m 664 -o "$DEPLOY_USER" -g www-data /dev/null /var/log/obrava-certbot.log
cat > /etc/cron.d/obrava-backup <<EOF
SHELL=/bin/sh
PATH=/usr/local/bin:/usr/bin:/bin
30 3 * * * root /usr/local/bin/obrava-backup >> /var/log/obrava-backup.log 2>&1
EOF
cat > /etc/cron.d/obrava-certbot <<EOF
SHELL=/bin/sh
PATH=/usr/local/bin:/usr/bin:/bin
17 3 * * * root cd ${APP_DIR} && docker compose run --rm certbot renew --quiet && docker compose exec -T web nginx -s reload >> /var/log/obrava-certbot.log 2>&1
EOF
chmod 644 /etc/cron.d/obrava-backup /etc/cron.d/obrava-certbot

log "Aprovisionamiento terminado"
cat <<EOF
Siguientes pasos:
1. Probar el acceso con llave:   ssh ${DEPLOY_USER}@<IP>
2. Endurecer SSH:                 sudo CONFIRM=yes bash /opt/obrava/harden-ssh.sh
3. Publicar la aplicación:        sudo -u ${DEPLOY_USER} bash /opt/obrava/deploy.sh
4. Cuando el DNS apunte aquí:     sudo bash /opt/obrava/ssl.sh

Proyecto: ${APP_DIR}
EOF
