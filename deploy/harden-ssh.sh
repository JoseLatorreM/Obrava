#!/usr/bin/env bash
# Endurece SSH: solo llaves, sin login root por contraseña.
# Requiere haber probado ANTES el acceso con llave.
#
# Uso:
#   sudo CONFIRM=yes bash /opt/obrava/harden-ssh.sh
set -euo pipefail

DEPLOY_USER="${DEPLOY_USER:-deploy}"
AUTHORIZED_KEYS="/home/${DEPLOY_USER}/.ssh/authorized_keys"

fail() { printf '\n[ERROR] %s\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || fail "Ejecutar como root."
[[ "${CONFIRM:-}" == "yes" ]] || fail "Prueba 'ssh ${DEPLOY_USER}@<IP>' y ejecuta con CONFIRM=yes."
[[ -s "$AUTHORIZED_KEYS" ]] || fail "No hay llaves en ${AUTHORIZED_KEYS}."

install -d -m 755 /etc/ssh/sshd_config.d
# OpenSSH usa el PRIMER valor que encuentra y los drop-ins se leen en orden
# alfabético. 50-cloud-init.conf trae "PasswordAuthentication yes", así que
# el archivo debe llamarse 00- para ganar.
cat > /etc/ssh/sshd_config.d/00-obrava.conf <<'EOF'
PermitRootLogin prohibit-password
PasswordAuthentication no
KbdInteractiveAuthentication no
PubkeyAuthentication yes
MaxAuthTries 3
EOF
rm -f /etc/ssh/sshd_config.d/99-obrava.conf

sshd -t
systemctl reload ssh 2>/dev/null || systemctl reload sshd

cat <<'EOF'
SSH endurecido.

Verifica en OTRA terminal (no cierres la actual):
  ssh deploy@<IP>

Luego rota la contraseña root:
  passwd root
EOF
