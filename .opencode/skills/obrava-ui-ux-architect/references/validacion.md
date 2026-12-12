# OBRAVA — Validación y criterios de aceptación

## Antes de editar
- [ ] Revisar instrucciones locales, git status/diff, framework y scripts reales.
- [ ] Identificar rutas, API, datos, permisos, tokens de marca y flujos afectados.
- [ ] Registrar estado inicial y errores previos si son reproducibles.
- [ ] Capturar vistas iniciales si hay navegador de pruebas disponible.
- [ ] Plan acotado y riesgos; sin cambios destructivos, despliegues ni dependencias no autorizadas.

## Verificación funcional (aplicar solo a lo existente y al alcance)
- [ ] Buscador: nombre/SKU/atributos soportados, consulta sin resultados, caracteres especiales, limpiar y cambio de filtros, errores y peticiones obsoletas.
- [ ] Catálogo: selección de categoría, filtros combinados, paginación, cantidades positivas y límites reales, tarjetas/lista, ficha, favoritos si existen.
- [ ] Cotización: agregar uno y varios, editar, eliminar, revisar, recuperar borrador permitido, cancelar y errores de red. Comprobar que no se producen envíos duplicados. Nunca enviar solicitudes reales en pruebas sin permiso.
- [ ] BRAVO: entrada vacía, estados de carga, respuesta/error con entorno de prueba, adjuntos solo si existen; sin fingir llamadas exitosas.
- [ ] Portal: enlaces, sesiones y permisos, acceso por rol, estados de datos, sin exposición de información privada.
- [ ] Sin nuevas regresiones en rutas, API, formatos comerciales, SEO, enlaces y contratos existentes.

## Verificación visual y responsive
Probar 320, 390, 768, 1024, 1440 y 1920 CSS px cuando sea viable, altura baja (p. ej. 390×500), landscape, zoom al 200% y reflow a 320 CSS px. Estos tamaños son escenarios de prueba, no breakpoints obligatorios.
- [ ] Identidad azul/amarillo y logo conservados; contrastes reales comprobados.
- [ ] Hero ocupa primera pantalla junto con header cuando cabe; CTA visible y accesible; contenido puede crecer; sin clipping ni overflow horizontal accidental.
- [ ] Navegación, buscador y cotización fácilmente accesibles en móvil; sticky header no tapa focos o anchors.
- [ ] Retícula alineada, imágenes con proporciones consistentes, SKU/nombres largos, datos vacíos y distintos tamaños de pantalla.
- [ ] Scroll natural, animaciones no bloquean tareas, contenido disponible sin animación, `prefers-reduced-motion` verificado.
- [ ] Comparar capturas antes/después si se dispone de browser. No afirmar aprobación visual sin inspección.

## Accesibilidad: objetivo WCAG 2.2 AA
- [ ] Semántica, landmarks, título descriptivo, jerarquía de encabezados, lang es y skip link cuando corresponda.
- [ ] Navegación completa por teclado: Tab/Shift+Tab, Enter/Espacio, Escape para diálogos, foco visible y restaurado al cerrar, sin trampas. Modal con semántica y focus management; menú desplegable con estado accesible.
- [ ] Labels e instrucciones de formulario, mensajes de error asociados, alt pertinente, decoraciones aria-hidden, live regions discretas para resultados/feedback.
- [ ] Contraste de texto y componentes según WCAG, estados no dependientes solo del color; área táctil de diseño 44×44 cuando posible (AA 24×24 con excepciones).
- [ ] Movimiento reducido, no flashes, no animación esencial para acceder a información.
- [ ] Reflow y zoom, sin pérdida de información ni acción; scroll propio permitido para tablas bidimensionales que lo necesiten.
- [ ] Si hay axe u otra herramienta instalada, ejecutar y complementar con pruebas manuales; un escaneo automático no certifica conformidad WCAG.

## Rendimiento y calidad
- Objetivos de campo Core Web Vitals al percentil 75: LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1; distinguir métricas reales de datos de laboratorio. Sin datos de campo no afirmar que se alcanzaron.
- Medir antes/después si hay Lighthouse, DevTools u otro recurso; registrar entorno, ancho de pantalla, throttling, versión y mediciones. En laboratorio usar TBT solo como señal diagnóstica, no como INP equivalente.
- No cargar lazy el recurso LCP, reservar espacio de imágenes, optimizar formatos, lazy-load fuera de primera pantalla, evitar scripts adicionales y renders por scroll, mantener caché/SSR/SEO existentes.
- Verificar title, meta description, enlaces canónicos y datos estructurados existentes; no introducir SEO engañoso.
- Ejecutar scripts disponibles de lint, typecheck, tests, build con gestor real; no instalar paquetes sin necesidad/autorización. Revisar consola y red si hay navegador. Si falta una herramienta, marcar no ejecutado con motivo.
- Revisar diff final, archivos tocados, ausencia de secretos, dependencias innecesarias, mocks productivos, regresiones y cambios fuera de alcance.

## Métricas recomendadas (solo si se autoriza instrumentación)
Tasa de búsqueda con resultado y sin resultado, tiempo hasta primer producto válido, éxito y tiempo de cotización, abandono por paso, recuperación de borrador, errores de formulario, accesibilidad y Web Vitals por dispositivo. Usar eventos existentes cuando sea posible. No enviar consultas, SKU privados, datos personales, precios ni contenidos BRAVO a servicios de analytics sin autorización y revisión de privacidad. No prometer aumento de conversión sin pruebas.

## Plantilla de informe final
1. Objetivo y alcance real.
2. Hallazgos iniciales (P0/P1/P2/P3) y cambios realizados, archivo por archivo.
3. Principios UX aplicados y beneficio esperado (no cuantificar sin datos).
4. Pruebas: comando/escenario, resultado aprobado/fallido/no ejecutado y motivo; errores previos vs regresiones.
5. Decisiones asumidas, limitaciones y mejoras pendientes; indicar si faltan activos, accesos o servicios.
6. Cómo ejecutar y revisar localmente; no desplegar automáticamente.
