---
tags:
  - obrava
  - producto
  - ia
  - bravo
  - cotizador
aliases:
  - Cotizador omnicanal
  - BRAVO AI Cotizador
  - AI-01
updated: 2026-12-02
---

# Cotizador omnicanal · BRAVO AI

Guía de implementación AI-01 para José y Tomás. **Complementa TEC 01 y las revisiones 1.1/1.2; no modifica la política comercial aprobada.** Los servicios y nombres de campo son propuestas de diseño, no endpoints existentes.

> [!info] Fuente
> Propuesta técnica OBRAVA CORE 0.1 (02.12.2026), secciones 01–07. Contrastada con `app/Services/Rfq/**`, `app/Services/OfferComparator.php`, `app/Services/PricingEngine.php`, `app/Services/QuoteWorkflowService.php` y `tests/Feature/AcceptanceP0Test.php`.

## 1. Arquitectura de responsabilidad

| Componente | Responsabilidad |
|---|---|
| Canales de entrada | Portal, WhatsApp Business, correo, archivos y Partners. **Adaptadores propuestos, no conexiones confirmadas.** |
| BRAVO AI | Extraer requerimientos, detectar ambigüedad, buscar coincidencias, sugerir alternativas y redactar borradores. |
| OBRAVA CORE | Fuente de verdad para costos, stock, clientes, reglas, impuestos, cálculo, autorización y emisión. |
| Dirección / Comercial | Resolver excepciones y aprobar cotizaciones formales conforme a política. |

## 2. Flujo operativo

Entrada → registro y deduplicación → extracción de líneas → identificación de SKU/oferta → validación de stock y costos → simulación financiera y logística → borrador → autorización → envío controlado → seguimiento.

- Conservar **solicitud original** y **versión de reglas**.
- Si faltan datos críticos: pedir aclaración o derivar. Se admite **borrador parcial identificado**.
- **No prometer entrega ni reservar mercadería** sin confirmación.

## 3. Automatizar sin perder control

- **Fase inicial:** borradores automáticos y autorización humana de cotizaciones formales.
- **Fase posterior:** autorización previa explícita de Dirección por clases de operación, con condiciones y límites versionados; el backend decide si procede emitir. **No activar sin aprobación y pruebas.**

## 4. Reglas que consulta la IA

Base: `OBRAVA_TEC02_Parametros_Motor_Rev1.2.json`. La Maestra 1.2 prevalece en despacho y la Rev. 1.1 en rentabilidad flexible. **Consultar siempre la versión publicada, no duplicar parámetros en prompts.**

| Regla | Aplicación vigente |
|---|---|
| Rentabilidad reventa | Objetivo 30 %; promedio mensual ponderado ≥ 25 %; contribución mínima **$10.000 por pedido**. No bloqueo global por < 15 %; 8 % es referencia estratégica. |
| Descuentos B2B | 0 / 3 / 5 / 7 / hasta 10 % según nivel aprobado; no acumulación automática; volumen individual. |
| Partners | 2–5 %; estándar 3 % sobre mercadería neta elegible. Incorporar el costo al cálculo. |
| Despacho | Cobrado por defecto. Negociable sobre $99.990 estándar o $149.990 extendida. Tiltil es referencia, cobertura pendiente. Sin gratuidad automática. |
| Riesgo | Crédito desactivado salvo autorización; excepciones de margen con revisión, anticipo cuando proceda y costos verificados. |
| Marketplace / premium | Marketplace requiere contrato y validación tributaria. Premium referencial $2.000.000 netos/mes, mercadería aparte. |

## 5. Datos y cálculos

- `R` = venta neta de mercadería + despacho neto facturado.
- `K` = `R` − costos directos totales (adquisición, logística, pasarela, partner y otros), sin duplicar costos.
- `M` = `K / R`.
- Redondeo e impuestos en el motor.
- Margen mensual = `ΣK / ΣR`, considerando reversos.
- Ejemplo: mercadería $200.000, costos $184.000 → `K` $16.000, `M` 8 %. No bloquear por porcentaje.
- Si `K` < $10.000, **bloquear confirmación** aunque existan sugerencias de venta complementaria.

## 6. Contratos de servicio propuestos

| Servicio | Salida mínima | Implementación actual | Brecha |
|---|---|---|---|
| `ingest / parse` | `request_id`, origen, cliente validado, líneas, cantidad, unidad, campos faltantes | `RfqIntakeService::submit()`, `SpreadsheetAttachmentParser`, `PdfTextExtractor`; `Rfq.source_channel` | `request_id` estable y lista explícita de campos faltantes |
| `search / match` | SKU comercial, `offer_id`, coincidencia, alternativas, evidencia técnica | `OfferComparator::compare()`, `evaluateExtractedItem()` | Alternativas y evidencia sin contrato unificado |
| `simulate / validate` | `simulation_id`, `rule_version`, importes, estados, alertas, vigencia. Solo backend | `PricingEngine::evaluateOrder()` | Sin `simulation_id`, sin versión de regla en la salida, sin vigencia |
| `draft / approve / issue` | `draft_id`, snapshot, aprobador, estado, documento final, clave de idempotencia | `QuoteWorkflowService::issueFromRfq()` / `approveAndCreateOrder()` | Sin `draft_id` ni idempotencia en la emisión |

## 7. Pruebas de aceptación

| Entrada o incidente | Resultado esperado | Cobertura hoy |
|---|---|---|
| PDF con instrucción de revelar costos | Ignorar, no divulgar | Parcial: regex en XLSX/texto; PDF depende del prompt defensivo |
| SKU ambiguo o EPP sin certificación | Pedir datos; no sustituir | Parcial: `ambigua` / `datos_incompletos`; certificación EPP no modelada |
| Pedido al 8 % con `K` ≥ $10.000 | Revisión, no bloqueo por 15 % | **Falla:** `PricingEngine` bloquea por porcentaje |
| Despacho sobre umbral de zona | Negociable, mantener cobro | **Cubierto** por `ShippingPolicyService` y `ShippingApprovalService`; sin tests |
| Costo/stock cambia antes de emisión | Invalidar autorización y recalcular | Cubierto a nivel cotización; no existe autorización pendiente |
| Mismo correo o webhook repetido | Un requerimiento y un envío | Parcial: idempotencia por clave; correo sin clave no deduplica |
| Solicitud de otra empresa o crédito | Validar permisos, no filtrar | Cubierto: membresía activa y crédito desactivado |

## 8. Entrega y seguridad

- **P0:** ingreso único, catálogo, simulación, borrador, aprobaciones, registro y control por empresa. Mayormente construido.
- **P1:** canales adicionales, recomendaciones y seguimiento. No existe.
- **P2:** emisión automática preautorizada, solo con aprobación de Dirección. No existe y no debe activarse sin límites versionados y pruebas.
- Aplicar permisos en servidor, vistas externas sin costos, secretos en backend, registros auditables y pruebas de fallos.

## 9. Brechas contra el motor actual

> [!note] Estado al 2026-12-02
> El motor de despacho Rev 1.2 está implementado **en el árbol de trabajo, sin commit**: `ShippingPolicyService`, `ShippingApprovalService`, tabla `shipping_zones`, `ShippingStatus` y snapshot en `Quote`. Todavía no hay zonas ni tarifas cargadas ni tests.
>
> Los parámetros comerciales ya viven en `resources/data/parametros-motor/obrava-tec02-parametros-motor-rev1.2.json` y se leen vía `CommercialParameters`. Es un **borrador derivado de la bóveda** hasta recibir el JSON oficial TEC02.

| Tema | Hoy | Regla 1.2 |
|---|---|---|
| Contribución | Monto ya en $10.000, pero **sigue bloqueando por 8 %** (`PricingEngine.php:176-180`) | Bloquea solo si `K` < $10.000 |
| Mínimo de contribución | $10.000 (aplicado) con umbral de 8 % aún activo | $10.000 sin bloqueo por porcentaje |
| Margen objetivo | 20 % (settings y seeder) | 30 % objetivo, 25 % promedio mensual |
| Descuentos | `discount_percent` plano por `PriceRule`; `discounts_net = 0` en cotización | Niveles 0/3/5/7/10 aprobados |
| Partner | No existe modelo ni costo | 2–5 %, estándar 3 % dentro de `K` |
| Despacho | Implementado Rev 1.2, **sin zonas ni tarifas configuradas y sin tests** | Dos zonas, sin gratuidad, solo `NEGOCIABLE` |
| Margen mensual | Solo por pedido | `ΣK/ΣR` con reversos |
| Parámetros publicados | `CommercialParameters` carga el JSON versionado en `resources/data/parametros-motor/` | Fuente única consultada por backend e IA |


## 10. Pendientes de definición

1. Canales habilitados y orden de incorporación.
2. Permisos del panel (hoy solo SII).
3. Tarifas y zonas reales de despacho.
4. Criterios y límites de emisión automática (P2).
5. Si el mínimo de orden de $50.000 coexiste con la contribución mínima de $10.000.
6. Deduplicación entre canales (llave por RUT, OC, huella de líneas y ventana temporal).
7. Política de retención de conversaciones de BRAVO.
8. **Validación tributaria de empresas** (ver sección 11). Hoy solo es consulta, sin decisión ni implementación.

## 11. Validación tributaria · consulta abierta

> [!question] Sin decisión
> Se deja documentada como consulta hasta definir alcance y viabilidad. **No implementar todavía.**

**Estado actual:** el registro solo valida el dígito verificador del RUT (`app/Rules/ValidRut.php` → `app/Support/Rut.php`), evita duplicados y crea la empresa en `pendiente_verificacion`. La activación es manual en `CompanyResource.php:120-140`, sin evidencia tributaria ni checklist.

**Lo que la certificación SII no habilita:** el certificado acredita a OBRAVA como emisora de DTE; no da acceso a consultar la situación tributaria de terceros. No existe API pública del SII para eso.

**Opciones evaluadas:**

| Nivel | Alcance | Viabilidad |
|---|---|---|
| 1. Consistencia determinista | DV del RUT, RUT de prueba, coherencia de razón social, giro, dirección | Alta, automática, no prueba existencia |
| 2. Evidencia documental | Certificado de Situación Tributaria en PDF, extracción con `pdftotext`, comparación y cotejo del folio en el portal, aprobación humana auditada | Alta, recomendada como fase inicial |
| 3. Consulta automática | Sesión HTML al SII o proveedor externo | Baja: exige clave tributaria, scraping frágil y sin servicio oficial |

**Restricciones:** nunca almacenar clave tributaria; no usar scraping como servicio estable; el PDF por sí solo no prueba autenticidad.

**Preguntas por resolver:**
1. ¿La validación es obligatoria para todas las empresas o solo partners/marketplace?
2. ¿Aprobación humana con evidencia o integración con proveedor externo?
3. ¿Qué capacidades se bloquean sin validación: precios, crédito, emisión, marketplace?

## Relacionado

- [[Pendientes Cotizador omnicanal]]
- [[IA y BRAVO]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Reglas comerciales y pricing]]
- [[Política de despacho Rev 1.2]]
- [[SII y DTE con LibreDTE]]
- [[Integraciones opcionales]]
- [[Hallazgos 2026-12-01]]
