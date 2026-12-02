---
tags:
  - obrava
  - bitacora
aliases:
  - Creación de la base 2026-12-01
updated: 2026-12-01
---

# 2026-12-01 · Creación de la base de conocimiento

## Qué se hizo

Se creó la bóveda de Obsidian `obrava-boveda/` en la raíz del repositorio, con la misma convención usada en VeRápido: `00 Inicio.md`, carpetas numeradas, frontmatter YAML, wikilinks, callouts y bitácora fechada.

### Estructura creada

- `00 Inicio.md` — mapa de contenido y estado.
- `01 Producto` — 6 notas.
- `02 Plataforma` — 8 notas.
- `03 Integraciones` — 4 notas.
- `04 Diseño` — 3 notas.
- `05 Operación` — 5 notas.
- `06 Decisiones` — 4 ADR.
- `07 Referencias` — 4 notas.
- `Hallazgos 2026-12-01` — riesgos priorizados.
- `99 Bitácora` — esta nota.
- `_Plantillas/Nota.md` — plantilla base.
- `.obsidian/` — configuración mínima del vault.

## Fuentes revisadas

- `routes/web.php`, `routes/admin.php`, `routes/console.php`, `bootstrap/app.php`.
- Los 12 controladores, los 16 recursos de Filament y las 2 páginas de settings.
- Los 14 servicios de dominio y sus contratos/conectores.
- Los 36 modelos y las 12 migraciones.
- `config/*.php`, `.env.example`, `composer.json`, `package.json`, `vite.config.js`.
- Layouts, componentes, vistas públicas, portal y Livewire.
- Los 13 archivos de test y el seeder.

## Decisiones de documentación

1. **Español de Chile**, igual que el producto.
2. **Citar archivos** en cada nota para poder verificar.
3. **No inventar reglas de negocio**: lo que no está en el código se marca "por confirmar" o "pendiente".
4. **Separar producto, plataforma, integraciones, diseño y operación** para que cada lector encuentre su nivel.
5. **Registrar la deuda** en una nota de hallazgos en vez de mezclarla con la descripción.
6. **No modificar código** en esta tarea.

## Hallazgos principales

- Faltan `.env`, dependencias y base de datos; `composer` no está instalado.
- `.env.example` no incluye `OBRAVA_*`, `WEBPAY_*` ni `SII_*`.
- El registro público de Fortify crea usuarios sin empresa.
- Los permisos del panel solo se segmentan en SII.
- Boletas 39 sin envío al SII.
- Archivos de más de 600 y 1.000 líneas.
- Sin CI, monitoreo, backups ni alertas.
- Sin auditoría de accesibilidad.

Detalle completo en [[Hallazgos 2026-12-01]].

## Verificación

No se ejecutaron tests, lint, build ni la aplicación, siguiendo la regla del proyecto. La bóveda se construyó por lectura estática. No se modificó ningún archivo de la aplicación.

## Próximos pasos sugeridos

1. Completar `.env.example` y probar el arranque local.
2. Decidir el destino del registro público.
3. Cerrar permisos del panel por rol.
4. Completar boletas 39 y certificación SII.
5. Resolver P1/P2 o retirarlos de la navegación.
6. Agregar CI, monitoreo y respaldos.

## Relacionado

- [[00 Inicio]]
- [[Checklist de producción]]
- [[QA y pruebas]]
