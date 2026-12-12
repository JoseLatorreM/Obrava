# Protocolo de ingeniería de diseño v2.0

## Dirección artística y prevención de AI Design Slop
Antes de editar, identifica público, tarea principal, sector, tono, contenido real, restricciones y activos. Define una dirección artística en 3 frases y documenta tokens y decisiones en DESIGN.md si el proyecto no tiene una fuente equivalente. No sustituyas documentación existente sin permiso. En proyectos nuevos, propone identidad coherente; en existentes, conserva la marca. El usuario y las convenciones del repositorio prevalecen sobre valores orientativos.
- No uses degradados, glassmorphism, halos, sombras, píldoras, badges, iconos en cajas, tarjetas anidadas o grids de tres columnas por defecto. Cada recurso necesita una función. No prohíbas recursos legítimos por moda.
- Evita hero centrado automático, textos vacíos, cifras inventadas, iconos decorativos repetidos, tipografías elegidas por inercia y componentes de librería sin adaptar. No confundas originalidad con navegación extraña.
- Usa una retícula coherente, contraste, ritmo, alineación, jerarquía y espacio negativo. Alterna composición según contenido; tablas para comparar, listas para explorar, formularios para actuar. Reserva un gesto visual memorable para la marca.
- Prueba de identidad: si al quitar logo y colores el sitio podría pertenecer a cualquier rubro, revisa contenido, fotografía, composición y lenguaje. No fuerces originalidad en controles convencionales.
- Utiliza activos autorizados y datos reales; no inventes testimonios, clientes, certificaciones, precios ni capacidades. Evita imágenes genéricas si existen activos propios.

## Psicología UX: reglas y evidencia de aceptación
| Principio | Implementación | Comprobación |
|---|---|---|
| Prägnanz | Simplifica formas y jerarquía | Acción principal reconocible |
| Hick | Agrupa opciones y revela detalles bajo demanda | Menos decisiones simultáneas sin ocultar funciones |
| Tesler | Automatiza complejidad evitable con controles revisables | No exigir cálculos o datos repetidos |
| Proximidad | Agrupa etiquetas, datos y acciones relacionadas | Asociación visual inequívoca |
| Posición serial | Prioriza elementos al inicio y final de secuencias | Orden responde a tareas reales |
| Fitts | Objetivos accesibles, cercanos y suficientemente grandes | Controles táctiles preferentemente 44 px; WCAG 2.2 AA 24 px o excepciones |
| Parkinson | Elimina pasos y esperas | Sin temporizadores ni urgencia artificial |
| Von Restorff | Acento reservado para acciones prioritarias | No compiten múltiples CTA |
| Pareto | Prioriza flujos según evidencia | Sin afirmar 80/20 sin datos |
| Zeigarnik | Recupera tareas pendientes cuando sea apropiado | Borradores recuperables y descartables; sin presión |
| Miller | Agrupa información significativa | No imponer siete elementos como límite |
| Jakob | Patrones familiares y consistentes | Navegación predecible |
Estas son heurísticas contextuales, no garantías científicas de conversión.

## Sistema visual y motion
Centraliza tokens semánticos de color, tipografía, espaciado, radios, bordes, elevación y movimiento. Escala orientativa 4/8/12/16/24/32/48/64/96 px; adapta a la densidad. Usa clamp para titulares fluidos, contraste AA, foco visible y texto legible. Define variantes y estados loading, empty, error, success, disabled, hover, focus y selected. No uses color como único indicador. Usa HTML semántico, labels, teclado, gestión de foco en diálogos y anuncios accesibles cuando corresponda.
Motion: hover 120–180 ms, menús 180–250, paneles 250–350, contenido 250–400, hero 600–1000 como referencia, no obligación. Prioriza transform/opacity, IntersectionObserver o mecanismos nativos del stack; evita scroll hijacking, loops decorativos, layout thrashing y ocultar contenido hasta que JS cargue. Respeta prefers-reduced-motion. Hero fullscreen solo si corresponde al objetivo; nunca bloquear tareas críticas. No añadas dependencias sin justificación y permiso cuando cambien el proyecto.

## Auditoría y aceptación
1. Revisa AGENTS.md, README, manifiestos, lockfiles, git status, rutas, componentes, tokens, contratos y scripts. No leas secretos innecesarios. Identifica alcance y riesgos. Si solo piden auditoría, no edites.
2. Captura estado inicial local si hay navegador disponible. Define tareas críticas y criterios verificables. Plan breve; implementa incrementalmente sin sobrescribir cambios ajenos.
3. Conserva API, autenticación, permisos, base de datos, lógica de negocio, SEO, rutas y datos. No despliegues, hagas push, migres ni ejecutes acciones destructivas sin autorización. No uses producción para pruebas transaccionales.
4. Ejecuta scripts existentes de lint, tipos, tests y build con gestor detectado. Usa Playwright/axe/Lighthouse si están disponibles y autorizados; no instales automáticamente. Comprueba 360, 390, 768, 1024 y 1440 px, teclado, zoom, reduced motion, errores de consola, overflow y estados. Revisa capturas reales antes/después, no solo código. Si no hay navegador, declara revisión visual pendiente.
5. Objetivos Core Web Vitals: LCP ≤2.5 s, INP ≤200 ms, CLS ≤0.1 al percentil 75 de datos de campo; laboratorio no equivale a campo. WCAG 2.2 AA es objetivo, no certificación automática.
6. Rúbrica interna: identidad 20, composición 15, UX 20, tipografía 10, consistencia 10, accesibilidad 10, responsive 5, motion 5, rendimiento 5. Puntúa cada dimensión 0–10 con evidencia; total ponderado /100. Sin evidencia marca no evaluado y no declares aprobación global. Meta 85, aspiración 90; no es estándar externo. P0/P1 funcional o accesibilidad crítica bloquea aprobación aunque el total sea alto. Clasifica P0 bloqueo, P1 fricción grave, P2 consistencia, P3 refinamiento.
7. Entrega resumen, archivos, decisiones, leyes aplicadas, resultados reales de comandos, capturas si existen, limitaciones, riesgos y pendientes. Nunca inventes pruebas ni mediciones.

## Referencias para consulta (no requisitos de instalación)
- https://lawsofux.com/
- https://github.com/anthropics/skills/tree/main/skills/frontend-design
- https://impeccable.style/
- https://www.nngroup.com/articles/principles-visual-design/
- https://www.w3.org/TR/WCAG22/
- https://web.dev/articles/vitals
- https://carbondesignsystem.com/
- https://opencode.ai/docs/skills/

## Referencia B2B
https://baymard.com/research/business-to-business
