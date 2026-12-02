---
tags:
  - moc
  - obrava
aliases:
  - Inicio
  - Mapa de contenido
updated: 2026-12-01
---

# OBRAVA.CL — Base de conocimiento

Mapa de la plataforma B2B de abastecimiento industrial: producto, arquitectura, integraciones, diseño y operación. Cada nota cita los archivos del repositorio de los que sale la información.

> [!info] Estado del proyecto
> Plataforma **Laravel 13 + Filament 5 + Tailwind 4** con tres frentes construidos: web pública, **Portal Empresa** privado por RUT y **panel administrativo**. El núcleo **P0** está implementado: registro empresarial, membresías y departamentos, catálogo maestro con ofertas de proveedor, motor de precios por margen, RFQ → cotización versionada → orden, Webpay Plus, DTE SII con LibreDTE, auditoría inmutable, webhooks firmados e importación de catálogo por Excel/CSV. Por defecto la plataforma arranca en **modo preview seguro**: `noindex`, registro abierto desactivado, precios públicos ocultos, checkout directo desactivado, Webpay y SII apagados.
>
> El repositorio está en la rama `main` sincronizada con `origin`. En este equipo **ya están instalados** `.env` local (no versionado), `vendor/`, `node_modules/`, assets compilados y la base **SQLite** migrada con seed; **PHP 8.5.13** está enlazado y `composer` operativo. **Producción usa MySQL 8**; SQLite queda solo para desarrollo local. `composer audit` no reporta avisos. Para replicarlo, seguir [[Puesta en marcha local]].
>
> **IA integrada con MiniMax** en tres frentes: interpretación de RFQ (texto y PDF), chat BRAVO por empresa y búsqueda de catálogo en lenguaje natural. El cliente es OpenAI-compatible, usa `MiniMax-M3.1-Flash` y cae a modo determinístico si falla. Ver [[IA y BRAVO]].

> [!todo] Próxima sesión
> **SII / DTE:** facturas 33/61/56 y guías 52 ya certificadas hasta **muestras impresas**. Falta la revisión manual del SII y la Declaración de Cumplimiento. Ver [[Continuación SII 2026-12-03]].

> [!success] CAF directo al SII
> El panel admin ya permite **solicitar folios CAF directamente al SII** con el certificado cargado, sin Node ni intermediarios. Solo se habilita cuando el tipo de documento tiene **1 o 0 folios disponibles**. Ver [[SII y DTE con LibreDTE]].

## 01 Producto

- [[Visión general]]
- [[Modelo B2B]]
- [[Roles y accesos]]
- [[Reglas comerciales y pricing]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Glosario]]

## 02 Plataforma

- [[Arquitectura general]]
- [[Stack y dependencias]]
- [[Capa de datos]]
- [[Web pública]]
- [[Portal empresarial]]
- [[Panel administrativo]]
- [[Catálogo y sincronización]]
- [[Seguridad y permisos]]

## 03 Integraciones

- [[IA y BRAVO]]
- [[Webpay Transbank]]
- [[SII y DTE con LibreDTE]]
- [[Webhooks firmados]]
- [[Integraciones opcionales]]

## 04 Diseño

- [[Sistema de diseño V4.2]]
- [[Componentes y patrones]]
- [[Accesibilidad y responsive]]

## 05 Operación

- [[Puesta en marcha local]]
- [[Variables de entorno]]
- [[Despliegue y preview]]
- [[Migraciones 2026-12-02]]
- [[Checklist de producción]]
- [[QA y pruebas]]

## 06 Decisiones

- [[ADR-001 Laravel + Filament]]
- [[ADR-002 Configuración comercial en BD]]
- [[ADR-003 Precio por margen real]]
- [[ADR-004 DTE propio con LibreDTE]]

## 07 Referencias

- [[Mapa de archivos]]
- [[Rutas y endpoints]]
- [[Modelo de datos]]
- [[Enums y estados]]

## Pendientes

- [[Continuación SII 2026-12-03]] — **próxima sesión:** retomar SII/DTE, certificado, CAF y certificación.
- [[Hallazgos 2026-12-01]] — riesgos y brechas detectadas al documentar.
- [[Checklist de producción]] — lo que falta antes de publicar.

## Memoria reciente

- **2026-12-02 · IA MiniMax:** se conectó MiniMax (`MiniMax-M3.1-Flash`, API OpenAI-compatible) para interpretar RFQ de texto/PDF, conversar con BRAVO y buscar catálogo en lenguaje natural. Se agregaron cliente, contratos, servicios, dos componentes Livewire, tablas `ai_conversations`/`ai_messages`, comando `obrava:test-ai` y extracción de PDF con `pdftotext`. Las migraciones aditivas para producción están listas en [[Migraciones 2026-12-02]]. La IA nunca fija precios ni stock y tiene fallback determinístico. BRAVO además puede **precargar el Cotizador** desde la conversación. Ver [[IA y BRAVO]].
- **2026-12-01 · Creación de la base:** se creó esta bóveda leyendo el código completo (rutas, controladores, servicios, modelos, migraciones, vistas, tests y configuración). Se documentaron 30 notas, 4 ADR y la bitácora de creación. Hallazgos principales: `.env.example` incompleto (faltan `OBRAVA_*`, `WEBPAY_*`, `SII_*`), registro público de Fortify crea usuarios sin empresa, y varios archivos superan con holgura el límite de ~300 líneas. Ver [[2026-12-01 Creación de la base]].
