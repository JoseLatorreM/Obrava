# 01 · Planificación — Envío masivo de correos

**Proyecto:** OBRAVA.CL — campañas de correo a prospectos y clientes
**Fecha:** 2026-12-10
**Estado:** propuesta para aprobación

## 1. Objetivo

Enviar campañas de correo (novedades de catálogo, promociones, comunicación comercial) a
contactos con consentimiento, usando **Resend** como proveedor y `ventas@obrava.cl` como
remitente, sin afectar el correo transaccional (órdenes, cotizaciones, facturas).

## 2. Alcance

### Entra
- Importar contactos desde CSV a listas.
- Crear campañas con asunto, previsualización y cuerpo HTML.
- Envío por lotes respetando un **cupo diario configurable**.
- Bajas con enlace firmado y cabecera `List-Unsubscribe`.
- Lista de supresión (bajas, rebotes duros, quejas) que nunca vuelve a recibir.
- Panel Filament: listas, contactos, campañas y métricas básicas.
- Webhook de Resend para estados, rebotes y quejas.

### No entra (por ahora)
- Constructor visual drag & drop de plantillas.
- Segmentación por comportamiento de compra.
- A/B testing.
- Automatizaciones (bienvenida, carrito abandonado).
- Envío desde el portal del cliente.

## 3. Usuarios

| Rol | Qué hace |
|---|---|
| Admin / Dirección | Crea listas y campañas, importa contactos, aprueba y envía |
| Comercial | Prepara borradores y revisa métricas |
| Sistema | Ejecuta el envío diario y procesa rebotes/bajas |

## 4. Restricciones

1. **Plan de Resend.** Free = 100/día y 3.000/mes. Las campañas se limitan a **90/día**,
   dejando 10 de reserva. El correo transaccional usa el SMTP del hosting, no Resend.
2. **Día calendario UTC.** El cupo se reinicia a las 00:00 UTC (21:00 de Chile en verano).
3. **Reputación del dominio.** `obrava.cl` ya tiene SPF y DKIM; DMARC está en `p=none`.
   Subir a `quarantine` solo después de validar el envío.
4. **Legal.** Ley 21.719 (datos personales) y Ley 19.496 (consumidor): base de licitud,
   identificación del remitente, baja fácil y registro de consentimiento.
5. **No se usa el SMTP del hosting** para masivos: cuota y reputación compartida.

## 5. Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Lista sin consentimiento | Quejas, bloqueo del dominio | Registrar origen y fecha; excluir suprimidos |
| Rebotar a `ventas@` con spam | Pérdida del correo comercial | Empezar con volumen bajo y monitorear |
| Agotar el cupo con transaccionales | Órdenes sin notificación | Reserva diaria y alerta al 80% |
| HTML que cae en spam | Campaña invisible | Texto plano alternativo, sin imágenes pesadas, dominio verificado |
| Error de importación | Correos a personas equivocadas | Validación, deduplicación y previsualización obligatoria |

## 6. Viabilidad

Técnicamente viable con el stack actual (Laravel 13 + colas + Resend nativo). El único
requisito nuevo es `resend/resend-php` y la clave de API en `.env`.

## 7. Decisiones pendientes del usuario

1. Tamaño real de la lista inicial y su origen (para definir el cupo diario).
2. Plan de Resend (Free o Pro) para fijar el tope.
3. Quién aprueba el envío final: ¿basta Admin o requiere Dirección?
