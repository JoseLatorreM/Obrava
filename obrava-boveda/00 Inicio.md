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
> Plataforma **Laravel 13 + Filament 5 + Tailwind 4** con tres frentes construidos: web pública, **Portal Empresa** privado por RUT y **panel administrativo**. El núcleo **P0** está implementado: registro empresarial, membresías y departamentos, catálogo maestro con ofertas de proveedor, motor de precios por margen, RFQ → cotización versionada → orden, Webpay Plus, DTE SII con LibreDTE, auditoría inmutable, webhooks firmados e importación de catálogo por Excel/CSV. Por defecto la plataforma arranca en **modo preview seguro**: `noindex`, registro abierto desactivado, precios públicos ocultos en catálogo, checkout directo desactivado, Webpay y SII apagados. El agente público de BRAVO sí muestra precios netos de referencia (+ IVA) y deriva al registro para descuentos.
>
> El repositorio está en la rama de trabajo `ia-y-sii`; `origin/main` no tiene commits nuevos y los cambios de despacho, pagos y parámetros siguen **sin commit**. En este equipo **ya están instalados** `.env` local (no versionado), `vendor/`, `node_modules/`, assets compilados y la base **SQLite** migrada con seed; **PHP 8.5.13** está enlazado y `composer` operativo. **Producción usa MySQL 8**; SQLite queda solo para desarrollo local. `composer audit` no reporta avisos. Para replicarlo, seguir [[Puesta en marcha local]].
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
- [[Política de despacho Rev 1.2]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Cotizador omnicanal BRAVO AI]]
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
- [[Pagos y transferencia]]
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

- [[Pendientes Cotizador omnicanal]] — **hecho:** higiene y parámetros TEC02. **Siguiente:** motor de rentabilidad (Bloque 2), descuentos, despacho, canales y pruebas.
- [[Política de despacho Rev 1.2]] — configurar tarifas/costos de zonas y definir comunas extendidas antes de cotizar.
- [[Continuación SII 2026-12-03]] — **próxima sesión:** retomar SII/DTE, certificado, CAF y certificación.
- [[Hallazgos 2026-12-01]] — riesgos y brechas detectadas al documentar.
- [[Checklist de producción]] — lo que falta antes de publicar.

## Memoria reciente

- **2026-12-02 · BRAVO público en la landing:** se agregó un chat flotante en `/` con tres guías (comprar/cotizar, registro y descuentos B2B, despacho/pagos/facturación), contexto público sin costos ni márgenes y fallback determinístico. Muestra **precios netos de referencia (+ IVA)** y el visitante puede generar una **cotización referencial con precios**, verla en `/cotizacion-publica/{token}`, descargarla en PDF y enviar el listado al formulario público. Al registrar la empresa se accede a descuentos y condiciones especiales. La conversación pública no se persiste en base de datos. Ver [[IA y BRAVO]] y [[Web pública]].
- **2026-12-02 · Parámetros TEC02 centralizados:** se agregó `CommercialParameters` + DTO `CommercialPolicy` y el JSON versionado en `resources/data/parametros-motor/` (borrador derivado de la bóveda). `PricingEngine`, `ShippingPolicyService`, `ShippingApprovalService` y BRAVO leen de ahí; la versión viaja en la simulación y los snapshots. Fallback determinista a `SiteSettings` con alerta. Además se sacaron de la raíz los ERUT/sets SII y los certificados quedaron en `storage/app/private/sii/`. Ver [[Reglas comerciales y pricing]] y [[Pendientes Cotizador omnicanal]].

- **2026-12-02 · Despacho Rev 1.2 implementado:** el despacho se cobra por defecto por zona; RM estándar > $99.990 y RM extendida > $149.990 solo marcan `NEGOCIABLE` y el cargo se mantiene hasta aprobación de Admin/Dirección. Se agregaron `shipping_zones`, snapshot por cotización/orden, `PENDIENTE_DESPACHO`, simulación/aprobación de beneficios, mínimo de contribución de $10.000 y bloqueo de confirmación. Las zonas deben configurarse con tarifa y costo antes de cotizar. Ver [[Política de despacho Rev 1.2]].
- **2026-12-02 · Pagos por transferencia:** se habilitó el pago por transferencia bancaria como método principal: datos de cobro configurables en `SiteSettings`, comprobante obligatorio en disco privado, estados `verificando_transferencia`, confirmación/rechazo en Filament, aviso interno con adjunto, **notificación en la campana del panel** para Admin/Finanzas/Supervisor y cierre compartido con Webpay vía `PaymentApprovalService`. Webpay queda visible como *"Próximamente"* detrás de `WEBPAY_ENABLED`. Ver [[Pagos y transferencia]] y [[2026-12-02 Pagos por transferencia|bitácora de la sesión]].
- **2026-12-02 · IA MiniMax:** se conectó MiniMax (`MiniMax-M3.1-Flash`, API OpenAI-compatible) para interpretar RFQ de texto/PDF, conversar con BRAVO y buscar catálogo en lenguaje natural. Se agregaron cliente, contratos, servicios, dos componentes Livewire, tablas `ai_conversations`/`ai_messages`, comando `obrava:test-ai` y extracción de PDF con `pdftotext`. Las migraciones aditivas para producción están listas en [[Migraciones 2026-12-02]]. La IA nunca fija precios ni stock y tiene fallback determinístico. BRAVO además puede **precargar el Cotizador** desde la conversación. Ver [[IA y BRAVO]].
- **2026-12-01 · Creación de la base:** se creó esta bóveda leyendo el código completo (rutas, controladores, servicios, modelos, migraciones, vistas, tests y configuración). Se documentaron 30 notas, 4 ADR y la bitácora de creación. Hallazgos principales: `.env.example` incompleto (faltan `OBRAVA_*`, `WEBPAY_*`, `SII_*`), registro público de Fortify crea usuarios sin empresa, y varios archivos superan con holgura el límite de ~300 líneas. Ver [[2026-12-01 Creación de la base]].
