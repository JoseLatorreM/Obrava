---
tags:
  - obrava
  - adr
aliases:
  - ADR-002
updated: 2026-12-02
---

# ADR-002 · Configuración comercial en base de datos

**Estado:** aceptada con enmienda (2026-12-02)
**Fecha:** 2026-11 (P0)

## Contexto

Los umbrales comerciales (pedido mínimo, flete gratis, margen, contribución, IVA, precios públicos) cambian por decisión de Dirección y no deben requerir un deploy. A la vez, deben quedar auditados y versionados.

## Decisión

Usar **Spatie Laravel Settings** con un grupo `site` (`SiteSettings`) para toda la política comercial:

- Editable desde **Admin → Configuración → Políticas y datos**.
- Defaults cargados por migración de settings.
- Valores leídos por `PricingEngine`, carrito, vistas y órdenes.
- Cada cambio registra `settings.commercial_policy_updated` con `policy_version`.

## Enmienda 2026-12-02 · Parámetros TEC02 versionados

Las reglas comerciales publicadas (margen objetivo, contribución, mínimo de pedido, descuentos, partners y umbrales de despacho) pasan a vivir en un **JSON versionado en el repositorio** (`resources/data/parametros-motor/obrava-tec02-parametros-motor-rev1.2.json`), leído por `CommercialParameters`.

- El JSON es la fuente única para el motor de precios, el despacho y BRAVO; su versión viaja en la simulación y los snapshots.
- `SiteSettings` queda para **operación**: IVA, contacto, datos bancarios y toggles. También es el respaldo determinista si el JSON falta o es inválido (alerta `critical`).
- Los cambios de reglas requieren PR y nueva versión del JSON, no edición en caliente.
- El archivo actual es un **borrador derivado de la bóveda** hasta recibir el TEC02 oficial.

## Consecuencias

**Positivas**

- Cambios comerciales sin deploy.
- Una sola fuente de verdad para precios, umbrales y contacto.
- Auditoría del cambio y versión de política.
- Tests pueden sobrescribir valores con `app(SiteSettings::class)`.

**Negativas**

- La configuración no está en control de versiones como código; depende de la BD.
- Un cambio mal cargado impacta todas las operaciones.
- No hay historial completo de valores anteriores, solo el evento con algunos campos.
- El caché de settings debe refrescarse tras cambios.

## Reglas derivadas

- `thresholds_base_approved` debe estar ratificado antes de producción.
- La cotización guarda `policy_version`, no el valor de cada parámetro.
- Los valores por defecto son conservadores: sin precios públicos, sin checkout directo.

## Alternativas descartadas

- **Variables de entorno:** obligan a deploy y no son editables por negocio.
- **Tabla propia de parámetros:** reinvención de settings sin caché ni tipado.
- **Hardcode:** viola el requisito de política parametrizable.

## Referencias

- `app/Settings/SiteSettings.php`
- `database/settings/2026_11_26_000000_add_p0_commercial_settings.php`
- `app/Filament/Pages/ManageSiteSettings.php`
- [[Reglas comerciales y pricing]]
