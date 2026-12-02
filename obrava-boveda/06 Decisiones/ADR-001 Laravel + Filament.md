---
tags:
  - obrava
  - adr
aliases:
  - ADR-001
updated: 2026-12-01
---

# ADR-001 · Laravel + Filament como monolito

**Estado:** aceptada
**Fecha:** 2026-11 (implementación inicial)

## Contexto

OBRAVA necesita web pública, portal B2B y backoffice operativo en un solo producto, con un equipo pequeño y despliegue simple. El catálogo y los documentos requieren lógica de servidor fuerte (precios, stock, DTE), no un frontend desacoplado.

## Decisión

Construir un **monolito Laravel 13** con:

- Blade + Livewire + Tailwind 4 para la web y el portal.
- **Filament 5** para el backoffice.
- Servicios de dominio en `app/Services` y modelos Eloquent.
- Sin API pública separada ni SPA.

## Consecuencias

**Positivas**

- Un solo despliegue, una sola base y un solo lenguaje de dominio.
- Filament acelera CRUDs, permisos y acciones operativas.
- Blade/Livewire reduce complejidad de estado en formularios B2B.
- Facilita auditoría y transacciones en servidor.

**Negativas**

- El acoplamiento UI-lógica crece si los controladores siguen engordando.
- Filament impone su modelo de recursos y acciones.
- No hay contrato de API para futuras apps móviles o integraciones.
- El frontend no se puede escalar o desplegar por separado.

## Alternativas descartadas

- **SPA + API:** más flexibilidad, pero duplica auth, validaciones y despliegue para un equipo pequeño.
- **Laravel + Inertia:** buena opción, pero no resuelve el backoffice tan rápido como Filament.
- **CMS/ERP existente:** no cubre el flujo RFQ → cotización → DTE con las reglas propias.

## Referencias

- `composer.json`
- `app/Providers/Filament/AdminPanelProvider.php`
- [[Arquitectura general]]
- [[Stack y dependencias]]
