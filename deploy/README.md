# Despliegue con Docker Compose — OBRAVA.CL

Stack de producción en el VPS de SolucionHost. **Estado: desplegado y operativo** desde el 2026-12-06.

## Servidor

| Dato | Valor |
|---|---|
| Plan | Estándar Plus 8 GB |
| IP | `190.114.252.57` |
| Hostname | `obrava` |
| SO | Ubuntu 24.04.5 LTS |
| Recursos | 4 vCPU · 7.8 GB RAM · 154 GB |
| Proyecto | `/opt/obrava` |

## Estado actual

- `obrava.cl` y `www.obrava.cl` resuelven al VPS.
- HTTPS con Let's Encrypt (vence **2027-03-06**), renovación automática y HSTS.
- Base MySQL 8.4 migrada desde el hosting antiguo (`pulsocl_obrava`).
- 5 usuarios, 2 empresas y 8 productos importados; cuentas demo desactivadas.
- Correo SMTP, IA MiniMax y Cloudinary configurados y probados.
- SII encendido en **producción**, emisor `78565593-1`, certificado cargado (vence **2027-11-25**).
- CAF: **pendiente** de solicitar/cargar.
- Worker de cola y scheduler activos.
- Backup diario a las 03:30 y renovación de certificados a las 03:17.

## Arquitectura

| Servicio | Imagen | Función |
|---|---|---|
| `php` | `obrava/php:8.5` (build local) | PHP-FPM con extensiones del proyecto |
| `web` | `nginx:stable-alpine` | Nginx, único servicio publicado (80/443) |
| `mysql` | `mysql:8.4` | Base de datos, volumen `obrava-mysql-data` |
| `queue` | `obrava/php:8.5` | Worker de cola |
| `scheduler` | `obrava/php:8.5` | `artisan schedule:work` |
| `node` | `node:24-alpine` | Solo en deploy para compilar assets |
| `certbot` | `certbot/certbot` | Emisión y renovación del certificado |

- Código en `/opt/obrava/app`, montado en los contenedores.
- Persistencia: `shared/storage` (DTE, adjuntos, certificados, logs) y `shared/.env`.
- MySQL y PHP-FPM no se publican; solo Nginx expone 80/443.
- Composer, npm y Artisan corren con el UID de `deploy` para no dejar archivos root.
- Los comandos Artisan manuales que escriban en `storage` deben correr como `www-data`:
  `docker compose exec -T --user 33:33 php php artisan ...`. Si se ejecutan como root,
  los archivos quedan con permisos que el worker no puede leer (pasó con los adjuntos de la bandeja).
- `queue` y `scheduler` corren como UID/GID 33 (`www-data`).

## Capacidad

- **PHP-FPM:** `pm.max_children = 24`, `start_servers = 8`, `min_spare = 4`, `max_spare = 8`, `max_requests = 500`. Dimensionado para picos de catálogo en 4 vCPU / 8 GB; con ~100 MB por worker ocupa ~2,5 GB.
- **MySQL:** `innodb_buffer_pool_size = 1G` para cachear catálogo, sesiones y caché de Laravel (que viven en la misma base).
- **Nginx:** sirve imágenes y assets estáticos con caché de 7 días; no pasan por PHP-FPM.
- Al cambiar el pool o la configuración de MySQL hay que reconstruir la imagen PHP y recrear los contenedores:
  ```bash
  cd /opt/obrava
  docker compose build php
  docker compose up -d --force-recreate php queue scheduler mysql
  docker compose exec -T web nginx -s reload   # Nginx cachea la IP de php:9000
  ```

## Estructura en el servidor

```
/opt/obrava/
├── docker-compose.yml
├── .env                      # variables de Compose (contraseñas, UID)
├── provision.sh / deploy.sh / ssl.sh / backup.sh / harden-ssh.sh
├── app/                      # clon de GitHub (rama Dev)
├── shared/
│   ├── .env                  # entorno de Laravel
│   └── storage/              # persistente (DTE, adjuntos, logs, cachés)
├── docker/
│   ├── php/Dockerfile
│   └── nginx/{http,ssl}.conf + conf.d/obrava.conf
├── certbot/                  # webroot ACME
└── letsencrypt/              # certificados
```

## Flujo de despliegue

```bash
# Actualizar código y dependencias
sudo -u deploy BRANCH=Dev bash /opt/obrava/deploy.sh

# Estado
cd /opt/obrava && docker compose ps
docker compose logs -f php web queue
```

`deploy.sh` clona/actualiza `app/`, ejecuta Composer, compila Vite, migra, cachea
config/vistas/eventos, levanta servicios y valida `/up`.

No se ejecuta `route:cache`: hay rutas con closures.

## SII en producción

- Emisor y certificado cargados desde el panel (`Facturación SII`).
- El contenedor habilita el **OpenSSL Legacy Provider** para `.pfx` con RC2/3DES.
- Solicitud de CAF: el portal SII usa AUT2000; el cliente emula la cookie
  `NETSCAPE_LIVEWIRE.locexp` y el redirect posterior al login con certificado.
- Nginx deja pasar `/livewire-<hash>/...` a Laravel (Livewire 4); si no, el panel
  renderiza solo el sidebar.
- Emisión y envío automático permanecen apagados hasta validar CAF y flujo real.

## Base de datos

- Motor: MySQL 8.4, base `obrava`, usuario `obrava` de permisos acotados.
- Migración del hosting antiguo: dump `pulsocl_obrava` + respaldo previo y posterior
  en `/var/backups/obrava/`.
- `APP_KEY` es la del VPS (no se reutilizó la del hosting antiguo; no había datos
  cifrados que lo exigieran).

## Respaldos

- Diario 03:30 en `/var/backups/obrava`: `mysqldump` + `tar` de `shared/storage` y `.env`.
- Retención 7 días.
- Pendiente: copiar respaldos fuera del VPS y probar restauración.

## Seguridad

- SSH en el puerto **29256**, solo con llaves (`atlasdesarrollo25compass` y `obrava-vps`), sin contraseña.
- Conexión: `ssh -i ~/.ssh/obrava_vps -p 29256 deploy@190.114.252.57`.
- UFW activo (29256/80/443), fail2ban y actualizaciones automáticas.
- El usuario `deploy` está en el grupo `docker` (equivale a root para contenedores).
- Rotar contraseñas compartidas por chat y revisar 2FA de staff.

## Pendientes

1. Solicitar/cargar **CAF de producción** (33 y 61; 52 si se usan guías).
2. Probar emisión real de un DTE y luego activar `SII_AUTO_ISSUE_ON_PAYMENT`/`AUTO_SEND`.
3. Configurar 2FA obligatorio y permisos del panel por rol.
4. CSP, antivirus de adjuntos y monitoreo de errores/alertas.
5. Sacar los respaldos del VPS y documentar restauración.
6. Revisar usuarios/empresas importados y completar datos reales.
