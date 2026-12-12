# OBRAVA — Sistema visual y criterios UX

## 1. Tokens y estilo
Primero extrae los tokens oficiales del repositorio. Si no hay una fuente comprobable, utiliza los valores de la maqueta como referencia provisional y documenta la decisión; no declares que son códigos oficiales.

| Token semántico | Referencia | Uso |
|---|---|---|
| brand-primary | #123B75 | Azul corporativo, header, enlaces y énfasis |
| brand-accent | #FFC400 | Amarillo, CTA principal y señalización |
| brand-deep / text | #102B50 | Azul profundo, texto sobre fondos claros y amarillo |
| surface-subtle | #F3F6FA | Fondo de página |
| surface | #FFFFFF | Tarjetas y formularios |
| text-muted | #53657A | Texto secundario, verificar contraste |
| border | #DCE4EE | Líneas decorativas; no garantiza contraste de controles |

Azul sobre amarillo para texto de CTA, blanco sobre azul oscuro; no usar amarillo claro como texto sobre blanco. Contraste mínimo AA: 4.5:1 para texto normal y 3:1 para texto grande; 3:1 en información visual de controles y gráficos cuando aplique. Valida pares reales, incluidos estados hover, focus y error. Usa texto o iconos además de color para estados. El color de error/éxito funcional no sustituye la marca.

Tipografía: respeta fuentes oficiales; si no están definidas, considera Barlow Condensed 600–800 para títulos industriales y una sans legible (Inter o Barlow) para UI. Fuente monoespaciada opcional para SKU. Usa recursos existentes y evita cargar fuentes innecesarias. H1 fluido 42–96 px de referencia, H2 26–48, texto principal 15–18 px, metadatos legibles, unidades rem/clamp, interlineado apropiado. No cortes palabras técnicas por decoración. Jerarquía semántica h1/h2/h3; una sola h1 principal por vista como convención.

Retícula: escritorio hasta 1280–1440 px de ancho de contenido, 12 columnas cuando aporte valor; móviles 4 columnas o layout fluido. Espaciado base 4/8/12/16/24/32/48/64/96 px; radios 4–8 px (referencia, no mandato si marca usa otros). Evita sombras pesadas y exceso de contenedores. Controles principales con área táctil objetivo 44×44 CSS px o mayor (regla de diseño más exigente que el mínimo WCAG 2.2 AA de 24×24 con excepciones). Usa iconografía de una misma familia.

## 2. Las 12 leyes aplicadas de forma operativa
| Ley/principio | Decisión de interfaz | Evidencia / criterio de aceptación |
|---|---|---|
| Prägnanz | Orden visual, retícula, un foco dominante, menos adornos. | Se reconoce el propósito de la vista y su acción principal sin depender de animación. |
| Hick | Menú conciso, categorías agrupadas, filtros avanzados bajo demanda, opciones contextualizadas. | Las acciones comunes no se pierden entre opciones; filtros esenciales siguen disponibles. No esconder alternativas importantes. |
| Tesler | El sistema conserva filtros y selecciones, valida unidades/cantidades y calcula con lógica existente. | No hay que copiar SKU o cantidades manualmente; no se cambian cálculos ni reglas de negocio. |
| Proximidad | Cantidad, unidad y CTA juntas; título, marca, SKU y atributos relacionados; separar bloques con espacio. | No hay ambigüedad sobre qué producto se agrega o edita. |
| Posición serial | Ordenar navegación y secciones por intención; catálogo y cotización accesibles en posiciones memorables. | Las acciones prioritarias tienen orden consistente y accesos claros. No aplica como fórmula universal. |
| Fitts | Ampliar objetivos, separación táctil y ubicar CTA cerca de su contexto. | Áreas táctiles cómodas, foco visible, sin controles diminutos ni superposición. |
| Parkinson | Quitar pasos, campos y esperas evitables, ofrecer ruta directa de cotización. | Menos esfuerzo sin omitir validación, consentimiento o revisión; no usar presión ni cuenta regresiva falsa. |
| Von Restorff | Amarillo y contraste reservados al CTA prioritario; acciones secundarias discretas. | Un foco visual por contexto, botones primario/secundario distinguibles. |
| Pareto | Priorizar búsqueda, navegación, cantidad y cotización como hipótesis inicial. | Medir tareas y datos reales para validar prioridades; nunca afirmar que son exactamente el 80%. |
| Zeigarnik | Mostrar borradores reales y pasos pendientes; reanudar o descartar con claridad. | Recuperación voluntaria del flujo, sin mensajes coercitivos ni almacenamiento inseguro. |
| Miller | Agrupar características, categorías y formularios en unidades significativas. | El usuario reconoce bloques y no necesita memorizar datos. No imponer un máximo rígido de siete elementos. |
| Jakob | Patrones familiares: buscador, breadcrumb, filtros, selección, tablas, drawer y cuenta. | Controles se comportan como se espera, iconos no ambiguos y navegación consistente. |

## 3. Hero fullscreen y motion
Hero a ancho completo. Header y hero deben ocupar aproximadamente la primera pantalla juntos cuando quepa el contenido, sin doble scroll. Usar `min-height` y no `height` fija; considerar `100vh` como fallback y `100svh` o layout flex con `min-height: 100svh` para estabilidad móvil. Header en flujo o descontar su altura efectiva (no un número fijo si cambia). Permitir que el contenido crezca con zoom, orientación, pantallas bajas y traducciones. Mantener foco/anchors visibles debajo de header sticky.

Composición de referencia: izquierda etiqueta de abastecimiento B2B, titular de dos líneas con una en amarillo, descripción breve, CTA primario «Explorar catálogo», secundario «Solicitar cotización» con destino real. Derecha: imagen o ilustración industrial autorizada, sin texto ilegible. Indicador de scroll discreto. No inventar afirmaciones de operación, cifras, cobertura o plazos. La maqueta propone «Tu operación no se detiene. Nosotros tampoco.»; confirmar que copy comercial sea aceptable antes de introducirlo.

- Entrada: 150–500 ms para UI, hasta ~750 ms para transición del hero; animar ornamento o contenedor visual sin retrasar acceso al contenido/CTA.
- Scroll parallax: movimiento moderado (por ejemplo 30–70 px escritorio y menos en móvil), escala suave 1–1.05 y profundidad de capas; evita grandes desplazamientos del texto interactivo.
- Reveal: IntersectionObserver o primitive ya existente, una vez por sección, contenido visible por defecto sin JS; no ocultar foco, enlaces o resultados de búsqueda.
- Usa transform y opacity preferentemente, requestAnimationFrame para sincronizar cálculos si se requiere, listeners pasivos y limpieza; evita reflow por evento y uso permanente de will-change.
- Motion/Framer Motion o GSAP solo si ya se usa o se autoriza y aporta valor; CSS nativo primero. No añadir Three.js, WebGL o autoplay video pesado para decoración.
- `prefers-reduced-motion: reduce`: anular parallax, desplazamientos, animaciones de entrada, bucles y smooth scroll no esenciales; respetar cambios de preferencia en runtime cuando se use JS.
- No scroll-jacking, pinning obligatorio, bloqueo de rueda/teclado, autoplay interminable ni flashes. Si movimiento automático supera 5 s y está sujeto a WCAG, permitir pausarlo o eliminarlo; preferir indicador estático o animación breve.
- El recurso LCP del hero no debe lazy-load; dimensiones reservadas, formatos adecuados y estrategia responsive del stack. No uses hero con texto renderizado únicamente como imagen.

## 4. Patrones de componentes
**Header:** logo oficial, buscador amplio, categorías, catálogo, empresa/cuenta según disponibilidad, cotización con contador real. Sticky compacto sin ocupar toda la pantalla móvil; menús con teclado, Escape y foco. Búsqueda con label, autocompletado accesible si está soportado, cancelación de respuestas obsoletas, estado vacío y acción limpiar. No consultar datos privados sin permiso.

**Categorías:** imágenes o iconos uniformes, nombre real y conteo dinámico únicamente si hay fuente confiable. Sin duplicar taxonomías. Evitar carruseles como único acceso.

**Catálogo:** conservar búsqueda y filtros al volver si la arquitectura lo permite; chips activos, limpiar filtros, resultados/paginación, sort real, vista lista/cuadrícula si mejora tarea y no requiere cambios de API no autorizados. En móvil, panel de filtros accesible y tabla con scroll contenido o alternativa equivalente. No ocultar datos técnicos críticos. Imágenes contain para producto, tamaños reservados y fallback real. SKU, marca, unidad, especificaciones, precio/IVA solo según datos y permisos. Agrupar selector y CTA. No usar un corazón/favoritos sin persistencia o indicación de alcance real.

**Ficha:** breadcrumb, foto y zoom accesible si disponible, tabla semántica de especificaciones, documentos reales, cantidades válidas, disponibilidad conocida/desconocida, CTA claro. No inventar compatibilidad técnica ni certificaciones.

**Cotización:** usar fuente de estado existente. Borrador persistente solo cuando esté autorizado y sea seguro; no guardar tokens, RUT, datos personales/comerciales sensibles o precios confidenciales en localStorage. Separar por cuenta si se usa persistencia local y limpiar al salir cuando corresponda. Preferir borrador de servidor existente; para demo solo productos ficticios. Permitir revisar, modificar, borrar y reanudar; evitar duplicados y envíos múltiples. Enviar solo cuando el usuario confirme y haya respuesta real; errores recuperables sin pérdida indebida. No atribuir éxito al mero clic ni generar archivos comerciales falsos.

**BRAVO:** describe capacidades verificadas; textarea/entrada con label, ejemplos, carga de archivo solo si hay soporte, validación de formato/tamaño en cliente y servidor existentes, progreso, error, cancelación si disponible. Respuestas generadas deben distinguir sugerencias de datos comprobados y solicitar validación humana para equivalencias técnicas. No exponer proveedores, credenciales ni datos privados.

**Portal:** menú lateral, breadcrumb, tablas con encabezados y estados por texto/icono, métricas verificadas, permisos en servidor intactos, rutas y acciones por rol existentes. Prioriza densidad y lectura sobre efectos de home.

## 5. Microcopy y estados
Español de Chile, directo y profesional. «Agregar a cotización», «Ver ficha técnica», «Disponibilidad por confirmar», «Continuar cotización». Define estados loading (skeleton estable), empty (motivo y siguiente acción), error (qué pasó y cómo recuperar), success (resultado real), disabled (motivo), offline cuando proceda. No confundir cotizar, comprar, enviar y descargar. Formatos CLP, cantidades, IVA neto/bruto, unidades y fechas según datos y reglas existentes.
