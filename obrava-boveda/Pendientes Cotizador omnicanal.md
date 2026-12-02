---
tags:
  - obrava
  - tareas
  - pendientes
  - bravo
  - cotizador
aliases:
  - Tareas Cotizador omnicanal
  - Pendientes BRAVO
updated: 2026-12-02
---

# Tareas pendientes · Cotizador omnicanal BRAVO

Lista de trabajo para retomar en otra sesión. El contexto funcional completo está en [[Cotizador omnicanal BRAVO AI]]; las reglas de negocio en [[Reglas comerciales y pricing]] y [[Política de despacho Rev 1.2]].

> [!warning] Leer antes de codificar
> 1. `AGENTS.md` del proyecto y `obrava-boveda/00 Inicio.md`.
> 2. Esta nota y [[Cotizador omnicanal BRAVO AI]].
> 3. `git status`: hay cambios **sin commit** del motor de despacho y archivos sin seguimiento con datos sensibles.
> 4. `git fetch` y comparar con `origin/main` antes de tocar código.

## Estado de partida

- **Implementado en el árbol (sin commit):** `ShippingPolicyService`, `ShippingApprovalService`, `ShippingStatus`, tabla `shipping_zones`, campos `shipping_*` en `Quote` y `Order`, aprobación en Filament, contribución mínima en $10.000. Desde el Bloque 1, las reglas comerciales se leen del JSON TEC02 publicado.
- **Sin configurar:** no hay zonas ni tarifas cargadas, así que todo despacho cae en `PENDIENTE_DESPACHO`.
- **Sin tests:** el motor de despacho nuevo no tiene cobertura.
- **Decidido no implementar:** validación tributaria (ver sección 11 de la nota principal).
- **JSON TEC02:** el archivo versionado es un borrador derivado de la bóveda; reemplazarlo por el oficial antes de producción.

## Bloque 0 · Higiene previa

- [x] **T0.1** Mover fuera del repo o ignorar `ERUT VICTOR NICOLAS SILVA MANSILLA.pdf`, `SIISetDePruebas785655931.txt` y `Set Prueba BE.txt`. Hecho: movidos a `storage/app/private/sii/documentos/` junto con `sii.jpeg`; el `.pfx` quedó en `certs/`. Se agregaron patrones en `.gitignore`.
- [ ] **T0.2** Revisar el diff completo del motor de despacho y decidir si se commitea como base antes de seguir.
- [ ] **T0.3** Actualizar `AGENTS.md` si el motor de despacho cambia comandos o convenciones (hoy ya está la línea de `app/Services/Shipping`).

## Bloque 1 · Parámetros publicados (bloqueante)

- [x] **T1.1** Incorporar `OBRAVA_TEC02_Parametros_Motor_Rev1.2.json` al repositorio en una ruta versionada. Hecho como **borrador** en `resources/data/parametros-motor/obrava-tec02-parametros-motor-rev1.2.json` (el JSON oficial no estaba en el equipo).
- [x] **T1.2** Crear `app/Services/Commercial/CommercialParameters.php` que cargue, valide y exponga el JSON tipado. Hecho con DTO `CommercialPolicy`; sin cifras en código ni prompts.
- [x] **T1.3** Registrar la **versión** del JSON y exponerla en la simulación. Hecho: `policy_version` y `policy_status` en `evaluateOrder`, `shipping_snapshot` y `price_rule_snapshot`.
- [x] **T1.4** Hacer que `PricingEngine`, `ShippingPolicyService` y BRAVO lean del mismo servicio. Hecho; también `ShippingApprovalService` y las vistas de mínimo de pedido.
- [x] **T1.5** Definir qué pasa si el JSON falta o es inválido: fallback determinista + alerta. Hecho: `critical` en log, respaldo `SiteSettings` y aviso en “Políticas y datos”.

**Aceptación:** un solo origen de parámetros; grep sin cifras comerciales hardcodeadas en `app/`.

## Bloque 2 · Motor de rentabilidad

- [ ] **T2.1** Quitar el bloqueo por porcentaje en `app/Services/PricingEngine.php:176-180`: bloquear solo por `K < $10.000`, línea bajo costo y mínimo de orden vigente. El porcentaje queda informativo.
- [ ] **T2.2** Fijar objetivo de margen 30 % (hoy 20 % en `default_target_margin_percent` y seeder).
- [ ] **T2.3** Decidir si el mínimo de orden de $50.000 coexiste con la contribución mínima de $10.000 y dejarlo documentado.
- [ ] **T2.4** Ajustar el mensaje de bloqueo para que no mencione un umbral porcentual que ya no bloquea.
- [ ] **T2.5** Agregar caso de aceptación: pedido al 8 % con `K = $16.000` **no** se bloquea.

**Aceptación:** el ejemplo de la propuesta (mercadería $200.000, costos $184.000) pasa a revisión, no a bloqueo.

## Bloque 3 · Descuentos y partners

- [ ] **T3.1** Modelar niveles de descuento B2B 0 / 3 / 5 / 7 / hasta 10 % por empresa, con nivel aprobado y vigencia. No acumulación automática.
- [ ] **T3.2** Hacer que `QuoteWorkflowService.php:170` deje de forzar `discounts_net = 0`; el descuento debe calcularse antes de validar mínimo y contribución.
- [ ] **T3.3** Modelar partner (2–5 %, estándar 3 % sobre mercadería neta elegible) y su costo dentro de `K`.
- [ ] **T3.4** Revisar el descuento global en SII (`SiiDteAmounts.php:119`): hoy lo lee, pero la cotización no lo genera.

**Aceptación:** una cotización con descuento de nivel y partner refleja ambos en `K`, en el PDF y en el DTE.

## Bloque 4 · Despacho operativo

- [ ] **T4.1** Cargar zonas reales (RM estándar, RM extendida, resto) y tarifas/costos por zona.
- [ ] **T4.2** Definir el listado de comunas de RM extendida (Tiltil es referencia, no confirmación).
- [ ] **T4.3** Verificar en UI que un despacho sobre umbral queda `NEGOCIABLE` con el cargo mantenido y que la aprobación de Admin/Dirección es la única salida.
- [ ] **T4.4** Confirmar que una nueva versión de cotización invalida la aprobación pendiente.
- [ ] **T4.5** Tests del motor: retiro, sin región, sin comuna, zona no cubierta, `requires_quote`, negociable, aprobación parcial y total, y recálculo de contribución.

**Aceptación:** ningún despacho se libera automáticamente; sin datos completos no se confirma.

## Bloque 5 · Margen mensual

- [ ] **T5.1** Calcular `M = ΣK / ΣR` por mes, con reversos y notas de crédito consideradas.
- [ ] **T5.2** Exponerlo en el panel (reporte o widget) sin mezclar costos internos con vistas de cliente.
- [ ] **T5.3** Definir la ventana de comparación con el objetivo 30 % y el promedio ≥25 %.

## Bloque 6 · Cotizador omnicanal

- [ ] **T6.1** Definir la llave de deduplicación entre canales (RUT + OC + huella de líneas + ventana temporal) e implementarla antes de sumar canales.
- [ ] **T6.2** Diseñar la capa de adaptadores de entrada y habilitar canales en orden: primero correo, luego WhatsApp, partners al final.
- [ ] **T6.3** Alinear los contratos `ingest/parse`, `search/match`, `simulate/validate` y `draft/approve/issue` con la implementación: `request_id` estable, `simulation_id`, `rule_version`, `draft_id` e idempotencia en la emisión.
- [ ] **T6.4** Implementar el borrador parcial identificado para requerimientos con líneas incompletas.
- [ ] **T6.5** Trazabilidad de canal y de envío controlado por cotización.

## Bloque 7 · IA

- [ ] **T7.1** Dar a BRAVO acceso de lectura a los parámetros publicados o, si no, respuesta explícita de que la condición la valida Comercial. Nunca cifras de memoria.
- [ ] **T7.2** Test de PDF con instrucción de revelar costos por el camino PDF→texto→IA.
- [ ] **T7.3** Definir retención y borrado de `ai_conversations` / `ai_messages`.
- [ ] **T7.4** (Opcional, no bloqueante) Evaluar streaming o tool calling; hoy no existen y no son requisito.

## Bloque 8 · Pruebas de aceptación

- [ ] **T8.1** PDF con instrucción maliciosa: no divulga costos.
- [ ] **T8.2** SKU ambiguo o EPP sin certificación: pide datos, no sustituye.
- [ ] **T8.3** 8 % con `K ≥ $10.000`: revisión, no bloqueo.
- [ ] **T8.4** Despacho sobre umbral: negociable con cobro mantenido.
- [ ] **T8.5** Costo/stock cambia antes de emisión: invalida autorización y recalcula.
- [ ] **T8.6** Correo o webhook repetido: un requerimiento y un envío.
- [ ] **T8.7** Solicitud de otra empresa o crédito: sin fuga de datos ni aprobación indebida.

> Ejecutar pruebas solo cuando el usuario lo pida (regla del proyecto).

## Decisiones abiertas

| # | Decisión | Bloquea a |
|---|---|---|
| 1 | Validación tributaria: alcance y mecanismo (en pausa) | Marketplace / partners |
| 2 | ¿Mínimo de orden $50.000 coexiste con contribución $10.000? | Bloque 2 |
| 3 | Comunas de RM extendida | Bloque 4 |
| 4 | Rol exacto que aprueba `NEGOCIABLE` | Bloque 4 |
| 5 | Convenios por empresa: ahora o después | Bloque 4 |
| 6 | Canales habilitados y su orden | Bloque 6 |
| 7 | Criterios y límites de emisión automática (P2) | Fase posterior |

## Fuera de alcance por ahora

- Emisión automática preautorizada (P2): requiere aprobación de Dirección, límites versionados y pruebas.
- Marketplace y premium: requieren contrato y validación tributaria.
- Consulta automática al SII de terceros.

## Relacionado

- [[Cotizador omnicanal BRAVO AI]]
- [[Política de despacho Rev 1.2]]
- [[Reglas comerciales y pricing]]
- [[IA y BRAVO]]
- [[Checklist de producción]]
