---
tags:
  - obrava
  - operacion
  - sii
  - pendientes
aliases:
  - Continuación SII
  - Sesión SII 2026-12-03
updated: 2026-12-02
---

# Continuación SII · 2026-12-03

> [!todo] Objetivo de la próxima sesión
> Retomar la integración **SII / DTE** y dejar definido el camino a certificación y producción. La IA MiniMax ya quedó implementada y desplegada en la rama `ia-y-sii`; lo pendiente es tributario.

## Estado al cierre del 2026-12-02

- `SII_ENABLED=false` en el `.env` local.
- `SII_ENVIRONMENT=certificacion` por defecto.
- El emisor se crea desde `config/sii.php` si no existe uno activo.
- **No hay certificado `.pfx` cargado** ni CAF en la base local.
- La emisión 33/39/61, firma, TED, PDF y sobre EnvioDTE están implementados en el módulo `app/Services/Sii`.
- **Boletas 39 ya tienen canal REST** (`SiiBoletaService`: semilla, token firmado, envío a pangal/rahue y consulta de estado). Falta probarlo contra el SII.
- El estado SII ahora se interpreta con `resume`/`resumen` (`accepted`, `rejected`, `repairs`), no solo con `EPR`.
- Los CAF se validan por RUT, ambiente (`IDK 300`), vencimiento y folios ya emitidos.
- **Guía de despacho (52)** implementada: se emite antes de la factura, con datos de transporte y referencia desde la factura 33.
- **Canal de venta solo empresas**: `/register` redirige a `/registro-empresa`; boleta 39 queda deshabilitada.
- **Facturas**: permiso `can_view_invoices` independiente de precios; en crédito se factura al confirmar la orden.
- Los tests de SII/Webpay existen pero no se ejecutaron.
- La rama `ia-y-sii` está subida; la PR sigue pendiente de merge.

## Preguntas para cerrar el alcance

1. ¿Ambiente objetivo primero: **certificación** o **producción**?
2. ¿RUT emisor, razón social, giro, ACTECO, dirección, comuna y resolución definitivos?
3. ¿Certificado digital `.pfx`/`.p12` vigente y contraseña? (No subir a git.)
4. ¿Qué CAF están disponibles: 33, 39, 61? ¿Folios desde/hasta?
5. ¿Se emitirán **boletas 39**? Si sí, hay que implementar el canal REST.
6. ¿La certificación SII ya se inició? ¿En qué etapa está?
7. ¿Facturación automática al pagar (`SII_AUTO_ISSUE_ON_PAYMENT`) o manual?
8. ¿Envío automático al SII (`SII_AUTO_SEND_TO_SII`) o revisión previa?

## Primeros pasos sugeridos

```bash
php artisan migrate:status
php artisan obrava:test-ai   # solo para confirmar que la IA sigue operativa
```

Luego, en el admin:

1. **Facturación SII → Emisor y Firma Digital**: cargar datos legales y certificado.
2. **Facturación SII → Folios CAF SII**: cargar CAF de certificación (33, 39, 52 y 61).
3. Emitir una **Guía de Despacho 52** desde una orden de despacho y verificar PDF, XML, TED y TrackID.
4. Emitir un **DTE 33** de prueba desde una orden y verificar que referencie la guía y que el PDF, XML, TED y TrackID estén correctos.
5. Probar **Nota de Crédito 61** contra la factura anterior.
6. Definir y ejecutar la etapa de certificación que corresponda.
7. Recién después, evaluar boletas 39 y paso a producción.

## Archivos y notas clave

- `app/Services/Sii/SiiDteService.php`
- `app/Filament/Pages/ManageSiiSettings.php`
- `app/Filament/Resources/InvoiceRefResource.php`
- `config/sii.php`
- `database/migrations/2026_11_30_000001_create_sii_dte_tables_and_upgrade_invoices.php`
- [[SII y DTE con LibreDTE]]
- [[Checklist de producción]]
- [[Migraciones 2026-12-02]]

## Reglas para la sesión

- **No** hacer `migrate:fresh` ni borrar datos.
- **No** emitir documentos reales sin certificación y respaldo.
- **No** commitear `.pfx`, `.p12`, CAF ni contraseñas.
- Probar primero en **certificación** (Maullín) y con CAF de prueba.
- Documentar en esta misma nota o en una bitácora lo que se avance.

## Relacionado

- [[SII y DTE con LibreDTE]]
- [[Checklist de producción]]
- [[2026-12-02 Integración MiniMax]]
