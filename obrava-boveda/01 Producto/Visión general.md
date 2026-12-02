---
tags:
  - obrava
  - producto
aliases:
  - Visión
  - Qué es OBRAVA
updated: 2026-12-01
---

# Visión general

**OBRAVA.CL** es una plataforma B2B chilena de abastecimiento industrial. Centraliza la oferta de proveedores, cotiza requerimientos de obra y coordina la compra, el pago y la entrega para empresas. La promesa de marca es "Soluciones industriales · Tu aliado de abastecimiento".

> [!info] Fuente
> `resources/views/layouts/partials/footer.blade.php`, `resources/views/inicio/inicio.blade.php`, `routes/web.php`, `app/Http/Controllers/HomeController.php`.

## Problema que resuelve

Una constructora o industria compra insumos a decenas de proveedores distintos: herramientas, EPP, pernos, consumibles, materiales y maquinaria. Eso genera múltiples cotizaciones, condiciones heterogéneas, costos logísticos dispersos y poca trazabilidad documental.

OBRAVA propone:

1. **Un catálogo maestro** con productos homologados y ofertas de varios proveedores.
2. **Un requerimiento único** (texto o planilla) que se resuelve como una sola cotización.
3. **Precios B2B privados** para empresas verificadas, con reglas comerciales configurables.
4. **Un portal por empresa** con departamentos, aprobadores, órdenes, despachos y facturas.
5. **Abastecimiento gestionado** ("OBRAVA Empresas") para compras recurrentes.

## Audiencias

| Audiencia | Qué obtiene | Dónde |
|---|---|---|
| Empresa compradora | Precios privados, cotizador, órdenes, facturas | `/mi-empresa` |
| Persona natural | Cotización y compra pública | `/productos`, `/cotizar` |
| Proveedor / empresa que también vende | Catálogo propio y publicación | `/mi-empresa/mis-productos` |
| Equipo OBRAVA | Operación, verificación, pricing, SII | `/admin` |

## Alcance actual

Tres frentes implementados en el mismo monolito:

- **Web pública:** inicio, catálogo, categorías, ficha de producto, empresas, contacto, legales, RFQ público, carrito y cotizador.
- **Portal Empresa:** 11 secciones oficiales, con precios privados sujetos a verificación del RUT.
- **Panel administrativo Filament:** empresas, catálogo, reglas de precio, RFQ, cotizaciones, órdenes, DTE SII, integraciones, auditoría y configuración.

## Etapas declaradas en el producto

El código y las vistas etiquetan explícitamente etapas:

| Etapa | Estado | Qué incluye |
|---|---|---|
| **P0** | Implementado | Registro B2B, catálogo, pricing, RFQ, cotización, orden, Webpay, SII, auditoría, importación |
| **P1** | Parcial | Despachos con ETA manual; tracking multi-bulto y POD automático pendientes |
| **P2** | Placeholder | Presupuestos por obra/departamento y reportes ejecutivos |

> [!warning] Por confirmar
> El repositorio no contiene el manual de negocio ni el manual de marca (están en `.gitignore`: `MANUAL_DE_MARCA.md`, `Obrava Tecnicatura Final para implementar/`). Todo lo que dependa de definiciones comerciales formales debe contrastarse con esos documentos o con Dirección.

## Modelo de ingresos

El código implementa un **margen sobre el costo neto del proveedor**: el precio de venta se calcula con `P = C / (1 - m)` y se valida una contribución mínima por orden (ver [[Reglas comerciales y pricing]]). También existe la línea de **abastecimiento gestionado** descrita en la web de empresas, cuya tarifa no está definida en el código.

## Relacionado

- [[Modelo B2B]]
- [[Roles y accesos]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Arquitectura general]]
