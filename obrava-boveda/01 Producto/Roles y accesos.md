---
tags:
  - obrava
  - producto
  - permisos
aliases:
  - Roles
  - Permisos
updated: 2026-12-01
---

# Roles y accesos

Hay **dos sistemas de roles independientes**: los roles internos de OBRAVA (`UserRole`) y los roles dentro de una empresa cliente (`CompanyMemberRole`). No se deben mezclar.

> [!info] Fuente
> `app/Enums/UserRole.php`, `app/Enums/CompanyMemberRole.php`, `app/Models/User.php`, `app/Models/Membership.php`, `app/Http/Middleware/EnsureUserIsStaff.php`, `app/Http/Middleware/AdminAuthenticate.php`.

## Roles internos (OBRAVA)

| Rol | Etiqueta | Acceso al panel | Costos internos | Override comercial |
|---|---|:---:|:---:|:---:|
| `admin` | Administrador OBRAVA | Sí | Sí | Sí |
| `comercial` / `ventas` | Comercial / Comprador | Sí | Sí | No |
| `supervisor` | Supervisor Comercial | Sí | Sí | Sí |
| `logistica` | Logística | Sí | No | No |
| `finanzas` | Finanzas | Sí | Sí | No |
| `catalogo` | Catálogo | Sí | No | No |
| `cliente` | Usuario Empresa / Cliente | **No** | No | No |

Reglas:

- `UserRole::isStaff()` = cualquier rol distinto de `cliente`.
- `User::canAccessPanel()` exige ser staff; si un cliente entra a `/admin`, el middleware responde **404** (no revela la existencia del panel).
- `canViewRestrictedCosts()` habilita la lectura de costos/márgenes.
- `canApproveOverrides()` solo admin y supervisor; se exige además un motivo escrito para emitir una cotización con override.
- El login del admin es propio (`/admin/login`, throttle 5/min) y rechaza cuentas no administrativas.

## Roles dentro de la empresa cliente

| Rol | Crear RFQ | Aprobar cotizaciones | Administrar empresa | Cargar catálogo |
|---|:---:|:---:|:---:|:---:|
| `administrador_empresa` | Sí | Sí | Sí | Sí |
| `solicitante` | Sí | No | No | Sí |
| `aprobador` | Sí | Sí | No | Sí |
| `finanzas` | No | No | No | No |
| `lector` | No | No | No | No |

Atributos adicionales de la membresía:

- **`can_view_prices`**: habilita precios privados (si la empresa está activa). Un solicitante puede cargar requerimientos sin ver precios.
- **`approval_limit`**: monto máximo que puede aprobar. `null` = sin límite; `0` = no puede aprobar montos.
- **`status`**: `pendiente`, `activa`, `revocada`. Revocar es inmediato y borra el token de invitación.
- **`department_id`**: centro de costo de la membresía.

`Membership::canApproveAmount($monto)` exige membresía activa, rol aprobador y, si hay límite, que el monto no lo supere.

## Matriz de acceso por zona

| Zona | Middleware / control | Quién entra |
|---|---|---|
| Web pública | `web` + cabeceras de seguridad | Todos |
| `/mi-cuenta` | `auth` | Cualquier usuario autenticado |
| `/mi-empresa/*` | `auth` + `EnsureActiveCompanyMembership` | Membresía activa y no revocada |
| `/admin/*` | `AdminAuthenticate` (Filament) | Solo staff |
| `/panel`, `/administracion` | `EnsureUserIsStaff` | Solo staff; cliente recibe 404 |
| Descargas de facturas | `sii.enabled` + empresa + precios | Empresa dueña con visibilidad de precios |
| Acciones SII del admin | `sii.enabled` + roles admin/finanzas/supervisor | Solo esos tres roles |

> [!warning] Asimetría de permisos
> En el panel, **solo los recursos SII** restringen por rol. El resto de recursos (empresas, usuarios, reglas de precio, auditoría, configuración) está disponible para cualquier staff que pueda entrar al panel. Si se requiere separación por función, hay que agregar `canAccess()`/`canView()` a cada recurso. Ver [[Hallazgos 2026-12-01]].

## Cambio de empresa

Un usuario puede pertenecer a varias empresas. El selector del portal llama a `POST /mi-empresa/cambiar-empresa`, que valida que exista una membresía **activa y no revocada** para esa empresa antes de persistir `active_company_id`.

## Relacionado

- [[Modelo B2B]]
- [[Portal empresarial]]
- [[Panel administrativo]]
- [[Seguridad y permisos]]
