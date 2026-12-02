---
tags:
  - obrava
  - producto
  - b2b
aliases:
  - Modelo B2B
  - Cuenta empresa
updated: 2026-12-01
---

# Modelo B2B

OBRAVA opera como una plataforma **empresa → empresa**: cada comprador es una empresa identificada por RUT, con uno o más usuarios organizados en departamentos y con permisos y cupos de aprobación propios.

> [!info] Fuente
> `app/Models/Company.php`, `app/Models/Membership.php`, `app/Models/Department.php`, `app/Http/Controllers/CompanyRegistrationController.php`, `app/Http/Middleware/EnsureActiveCompanyMembership.php`, `app/Http/Controllers/PortalController.php`.

## Entidades del comprador

```mermaid
erDiagram
    COMPANY ||--o{ DEPARTMENT : tiene
    COMPANY ||--o{ MEMBERSHIP : agrupa
    USER ||--o{ MEMBERSHIP : participa
    DEPARTMENT ||--o{ MEMBERSHIP : ubica
    COMPANY ||--o{ RFQ : solicita
    COMPANY ||--o{ QUOTE : recibe
    COMPANY ||--o{ ORDER : compra
```

| Entidad | Rol |
|---|---|
| `Company` | Empresa compradora. RUT normalizado único, razón social, giro, direcciones, estado, crédito y ejecutivo asignado. |
| `Department` | Centro de costo o área (`Compras`, `Bodega`, `Finanzas`…). Nombre único por empresa. |
| `Membership` | Vínculo usuario ↔ empresa, con rol, departamento, visibilidad de precios, cupo de aprobación y estado de invitación. |
| `User.active_company_id` | Empresa activa cuando un usuario pertenece a varias. |

## Registro y verificación

El registro abierto está **desactivado por defecto** (`COMPANY_REGISTRATION_ENABLED=false`). Se activa por variable de entorno y muestra el formulario `/registro-empresa`; si está apagado, la web invita a "Solicitar acceso empresa" por contacto.

Flujo implementado:

1. La empresa se registra con RUT validado (módulo 11), razón social, giro, contacto, direcciones y términos aceptados.
2. Se crea `Company` en estado **`pendiente_verificacion`**, un departamento **Administración / Compras** y un usuario **cliente** con rol de empresa.
3. Se crea una `Membership` **activa** con rol **Administrador empresa**.
4. El usuario queda autenticado y entra al portal: puede cargar requerimientos, pero **no ve precios privados** hasta que OBRAVA verifique el RUT.
5. En el admin, la acción **Verificar y activar** cambia el estado a `activa`, registra quién verificó y promueve las ofertas de catálogo pendientes de esa empresa.

> [!warning] Privacidad del registro
> Si el RUT ya existe, el formulario no revela datos de la empresa existente: solo invita a pedir una invitación al administrador. Es una decisión anti-enumeración (AC01).

### Caminos alternativos de alta

- **Invitación por correo:** un administrador de empresa invita a un correo con rol, departamento, visibilidad de precios y cupo; el enlace vence en **7 días**. Al aceptar se crea o reutiliza el usuario y se activa la membresía.
- **Alta manual desde el admin:** el panel permite crear empresas y usuarios; no hay un flujo automático que genere la membresía al crear la empresa desde Filament (hay que crearla aparte).
- **Registro público de Fortify:** `/register` crea un `User` con `customer_type` persona o empresa, pero **no crea empresa ni membresía**. Un usuario "empresa" registrado por esa vía no accede al portal hasta que se le asocie una empresa. Ver [[Hallazgos 2026-12-01]].

## Acceso al portal

Todo `/mi-empresa` pasa por `auth` + `EnsureActiveCompanyMembership`:

- Busca la membresía **activa y no revocada** del usuario.
- Si el usuario tiene varias empresas, respeta `active_company_id`; si no, usa la primera y la persiste.
- Deja `activeCompany` y `activeMembership` como atributos del request.
- Responde `403` si no hay membresía y agrega cabeceras `no-store` a todo el portal.

Cada controlador vuelve a validar el contexto y aplica **anti-IDOR**: un RFQ, cotización, orden, factura u oferta de otra empresa responde `404`.

## Doble rol: comprar y vender

Toda empresa registrada puede además vender. `Company::ensureSupplierProfile()` crea o actualiza un `Supplier` vinculado:

- Código `EMP-000000` y driver `company_upload`.
- Empresa activa → proveedor `autorizado` y `is_authorized_for_publication = true`.
- Empresa pendiente → queda en revisión; sus productos se publican al verificarse.

Esto habilita **Mis productos** en el portal (carga masiva o ficha individual). Ver [[Catálogo y sincronización]].

## Precios privados

Un usuario ve precios B2B solo si:

1. Es staff de OBRAVA, **o**
2. Su membresía activa tiene `can_view_prices = true` **y** la empresa está `activa`.

La regla vive en `User::canViewPrivatePrices()` y se usa en catálogo, producto, portal y descargas. Los precios internos (costo, margen, contribución) nunca se serializan: están en `$hidden` de los modelos.

## Crédito comercial

El crédito no es un flag aislado: exige empresa activa, crédito habilitado, aprobación de caja, carpeta tributaria revisada, cupo > 0 y que el monto solicitado no exceda el cupo (`Company::hasApprovedCredit()`). Si se aprueba, la cotización indica "Crédito comercial N días" y la orden nace con `payment_status = credito_aprobado`.

## Orden de compra del cliente (OC)

Cada empresa puede registrar una **OC cliente** al aceptar una cotización. La combinación `(company_id, client_po_number)` es única: no se puede reutilizar la misma OC en dos órdenes. La OC viaja como referencia **801** en el DTE 33.

## Relacionado

- [[Roles y accesos]]
- [[Reglas comerciales y pricing]]
- [[Portal empresarial]]
- [[Ciclo RFQ → Cotización → Orden]]
