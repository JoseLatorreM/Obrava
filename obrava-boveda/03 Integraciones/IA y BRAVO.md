---
tags:
  - obrava
  - integraciones
  - ia
  - minimax
aliases:
  - IA
  - BRAVO
  - MiniMax
updated: 2026-12-02
---

# IA y BRAVO con MiniMax

La plataforma usa **MiniMax (API compatible con OpenAI)** para tres capacidades: interpretar requerimientos, conversar con BRAVO y traducir lenguaje natural a filtros de catálogo. La IA **nunca fija precios, stock ni disponibilidad**: solo extrae, interpreta y redacta sobre datos reales.

> [!info] Fuente
> `app/Services/Ai/**`, `app/Livewire/BravoChat.php`, `app/Livewire/AiCatalogSearch.php`, `app/Services/Rfq/RfqIntakeService.php`, `app/Services/Rfq/PdfTextExtractor.php`, `config/obrava.php`, `database/migrations/2026_12_02_000001_create_ai_tables.php`.

## Proveedor

| Dato | Valor |
|---|---|
| Base URL | `https://api.minimax.io/v1` |
| Modelo | `MiniMax-M3.1-Flash` |
| Protocolo | Chat Completions compatible OpenAI |
| Razonamiento | `reasoning_effort=low` (configurable) |
| Salida estructurada | `response_format: json_object` con reintento sin él si el modelo lo rechaza |
| Timeout | 45 s (configurable) |

La clave vive solo en `.env` (`MINIMAX_API_KEY`) y nunca se versiona.

## 1. Interpretación de RFQ

```mermaid
flowchart LR
    A[Texto o PDF] --> B[SpreadsheetAttachmentParser]
    B -->|PDF| C[pdftotext]
    B -->|XLSX/CSV| D[Líneas estructuradas]
    A --> E[MinimaxRfqLineInterpreter]
    C --> E
    E --> F[Validación de líneas]
    F --> G[RfqIntakeService]
    D --> G
    G --> H[OfferComparator + PricingEngine]
    H --> I[RFQ con estado y revisión]
```

- **Texto libre:** MiniMax lo convierte en líneas con `description`, `quantity`, `unit`, `sku`, `brand`, `model`, `specs` y `confidence`.
- **PDF:** `pdftotext` extrae el texto y MiniMax lo interpreta. Si no hay texto, el PDF queda para revisión.
- **XLSX/CSV:** se procesan de forma determinista; si además hay texto libre, la IA interpreta ese texto.
- **Fallback:** si MiniMax falla o no está activo, se usa el parser determinista actual.
- **Regla dura:** después de la IA, cada línea pasa por `evaluateExtractedItem()`, que busca el producto y la oferta vigente. La IA no puede saltarse catálogo, stock, TTL ni pricing.
- **Auditoría:** `rfq.ai_interpreted` o `rfq.ai_failed`; el resultado se guarda en `rfqs.metadata.ai` (estado, proveedor, modelo y líneas).

### Salida esperada del modelo

```json
{
  "lines": [
    {
      "description": "Casco de seguridad dieléctrico con arnés ratchet",
      "quantity": 20,
      "unit": "unidad",
      "sku": "EPP-001",
      "brand": "Serie Técnica Demo",
      "model": null,
      "specs": "NCh 461",
      "confidence": 94
    }
  ]
}
```

## 2. Chat BRAVO

- Ruta: `GET /mi-empresa/bravo` (`portal.bravo`).
- Componente Livewire: `BravoChat`.
- Conversación persistida por **usuario + empresa** en `ai_conversations` y `ai_messages`.
- **El proveedor y el modelo no se muestran en la UI del cliente**; solo aparecen en admin, logs y comandos internos.
- Historial máximo: 16 mensajes (configurable).
- Contexto enviado al modelo:
  - Empresa, RUT, región y estado.
  - Usuario, rol y si puede ver precios.
  - Conteos de RFQ, cotizaciones y órdenes.
  - Últimas 3 órdenes y hasta 5 órdenes pendientes (totales solo si puede ver precios).
  - Hasta 5 productos del catálogo que coinciden con el mensaje, con precio y stock solo si corresponde.
- El modelo **no recibe costos internos, márgenes ni datos de otras empresas**.
- Respuesta en texto plano, máximo ~120 palabras.
- Rate limit: **20 mensajes/minuto por usuario**.
- El usuario puede limpiar la conversación.

> [!warning] Persistencia
> Los mensajes quedan en base de datos. No hay política de retención ni anonimización automática. Definirla antes de producción.

## 3. Búsqueda de catálogo con lenguaje natural

- Componente Livewire `AiCatalogSearch` embebido en `/mi-empresa/catalogo`.
- Flujo:
  1. MiniMax convierte la consulta en `keywords`, `category`, `unit`, `brand` y `summary`.
  2. `AiCatalogSearchService` consulta **solo productos activos**.
  3. Se aplican variantes singular/plural (`cascos` → `casco`).
  4. Se devuelven hasta 8 productos con la tarjeta de catálogo existente.
- Si la IA no está disponible, el intérprete cae a palabras clave deterministas.
- Rate limit: **30 búsquedas/minuto por usuario**.
- No hay embeddings ni búsqueda semántica vectorial: es interpretación de intención + SQL.

## 4. Enviar al Cotizador

- En el chat aparece **“Preparar cotización →”** cuando hay mensajes y el rol puede crear requerimientos.
- BRAVO toma los últimos 10 mensajes (usuario + respuestas), los interpreta con el mismo `RfqLineInterpreter` y genera un listado editable:
  ```
  {cantidad} {unidad} {SKU} {descripción} {marca} {modelo} {norma}
  ```
- El listado se guarda en sesión por empresa (`bravo_quote_text_{company_id}`) y redirige a `/mi-empresa/cotizador`.
- El Cotizador lo carga en el textarea, muestra un aviso de revisión y **no envía nada automáticamente**.
- Si el rol no puede crear RFQ, el botón no aparece y la acción responde con error.
- Rate limit: 10 preparaciones/min por usuario.
- La IA no inventa precios ni stock: el texto solo describe cantidades y productos; el Cotizador y el backend validan todo.

> [!warning] Revisión humana
> El texto generado es un borrador. El usuario debe confirmar cantidades, unidades, medidas y códigos antes de enviar el requerimiento.

## 5. BRAVO público en la landing

BRAVO también atiende visitantes anónimos en `/` mediante un panel flotante. No usa empresa, usuario ni sesión autenticada.

- **Componente:** `PublicBravoChat` (Livewire) + `PublicBravoChatService`.
- **Tres guías:** `PublicGuides` es la única fuente de verdad. El chat las muestra como accesos rápidos y el prompt de la IA las recibe como contexto.
  1. Cómo comprar y cotizar.
  2. Registro empresa y descuentos B2B.
  3. Despacho, pagos y facturación.
- **Contexto permitido:** guías públicas, `CommercialParameters::publicContext()` y productos activos del catálogo con precio neto de referencia. Nunca costos, márgenes, stock exacto ni datos de empresas.
- **Precios:** BRAVO muestra el **precio neto de referencia (+ IVA)** del catálogo y aclara que al registrar y verificar la empresa se accede a descuentos y condiciones especiales.
- **Fallback:** si la IA no está habilitada o falla, responde en modo determinístico con las mismas guías. El flujo comercial nunca se bloquea.
- **Privacidad:** la conversación pública vive solo en sesión (`public_bravo_chat_messages`); no se guarda en base de datos.
- **Rate limits:** 20 mensajes/min y 6 cotizaciones/min por sesión + IP.
- **Flag:** `OBRAVA_PUBLIC_CHAT_ENABLED` controla el panel y el botón del hero.

### Cotización referencial desde el chat

1. El visitante escribe productos y cantidades.
2. BRAVO interpreta la conversación con `RfqLineInterpreter`; si no está disponible, usa un parser determinístico.
3. `PublicQuoteService` resuelve cada línea contra el catálogo activo y arma un borrador con producto, SKU, unidad, cantidad, disponibilidad y **precio neto unitario**. El total referencial suma IVA y **no aplica descuentos por empresa**.
4. El borrador se guarda en sesión con token y vencimiento de 60 minutos (`PublicQuoteDraftStore`).
5. El visitante ve `/cotizacion-publica/{token}`, descarga el PDF o envía el listado al formulario público de requerimiento.
6. La cotización se marca como referencial: no es cotización formal, no es DTE, no reserva inventario y no compromete plazos.

> [!warning] Alcance
> La cotización pública no reemplaza el flujo B2B: los precios son netos de referencia, sin descuentos por empresa; stock, descuentos, despacho y validez formal se confirman con la empresa registrada y el equipo comercial.

## Configuración

```dotenv
OBRAVA_AI_ENABLED=true
OBRAVA_AI_PROVIDER=minimax
OBRAVA_AI_FALLBACK=true
OBRAVA_AI_TIMEOUT=45
OBRAVA_AI_MAX_LINES=120
OBRAVA_AI_CHAT_HISTORY=16
OBRAVA_PUBLIC_CHAT_ENABLED=true
OBRAVA_PUBLIC_CHAT_HISTORY=12
OBRAVA_PUBLIC_CHAT_RATE=20
OBRAVA_PUBLIC_QUOTE_RATE=6
OBRAVA_PUBLIC_QUOTE_TTL=60
MINIMAX_BASE_URL=https://api.minimax.io/v1
MINIMAX_API_KEY=
MINIMAX_MODEL=MiniMax-M3.1-Flash
MINIMAX_REASONING_EFFORT=low
MINIMAX_MAX_TOKENS=8192
PDFTOTEXT_BINARY=pdftotext
```

Además, el flag de negocio `site.ai_assistant_enabled` debe estar activo (Admin → Configuración → Políticas y datos). Sin flag o sin clave, todo opera en modo determinístico.

## Archivos

| Archivo | Rol |
|---|---|
| `Services/Ai/Contracts/ChatCompletion.php` | Contrato del cliente. |
| `Services/Ai/MinimaxChatCompletion.php` | Cliente HTTP MiniMax. |
| `Services/Ai/Data/AiCompletion.php` | DTO de respuesta. |
| `Services/Ai/Rfq/MinimaxRfqLineInterpreter.php` | Extracción de líneas de RFQ. |
| `Services/Ai/Catalog/MinimaxCatalogIntentInterpreter.php` | Consulta → filtros. |
| `Services/Ai/Catalog/AiCatalogSearchService.php` | Búsqueda SQL. |
| `Services/Ai/Chat/BravoChatService.php` | Contexto y conversación. |
| `Services/Rfq/PdfTextExtractor.php` | PDF → texto con `pdftotext`. |
| `Livewire/BravoChat.php` | Chat del portal. |
| `Livewire/PublicBravoChat.php` | Chat de la landing. |
| `Services/Ai/Chat/PublicBravoChatService.php` | Prompt público, contexto y fallback. |
| `Services/PublicQuote/**` | Cotización referencial, catálogo y borrador en sesión. |
| `Support/PublicGuides.php` | Las tres guías públicas. |
| `Http/Controllers/PublicQuoteController.php` | Ver, descargar y enviar a requerimiento. |
| `Livewire/AiCatalogSearch.php` | Buscador IA. |
| `Models/AiConversation.php`, `AiMessage.php` | Persistencia del chat. |
| `Support/AiStatus.php` | Estado de IA para vistas y lógica. |
| `Support/AiJson.php` | Parseo robusto de JSON. |
| `Support/SearchTerms.php` | Variantes singular/plural. |

## Prueba de conexión

```bash
php artisan obrava:test-ai
```

Muestra proveedor, modelo, si la configuración está completa, el flag de negocio, la existencia de las tablas de IA, el estado de `pdftotext`, y finalmente la latencia y uso de tokens. Si falla, revisar `MINIMAX_API_KEY`, saldo/cuota y conectividad.

## Límites y pendientes

- **Sin streaming:** la respuesta llega completa.
- **Sin tool calling:** no crea RFQ ni órdenes desde el chat.
- **Sin embeddings:** la búsqueda es SQL, no vectorial.
- **Sin cola para IA:** la interpretación de RFQ es síncrona; un PDF grande puede tardar.
- **Sin panel de costos:** no hay agregación de tokens por empresa/mes.
- **Sin tests ejecutados:** la suite no se corrió en este equipo (no hay PHP/Composer operativos).
- **Dependencia de sistema:** `pdftotext` (poppler-utils) debe existir en el servidor; si falta, el PDF va a revisión.
- **Privacidad:** el chat del portal persiste mensajes; la conversación pública vive solo en sesión y no tiene analítica ni retención.
- **Cotización pública:** es referencial, con precios netos de referencia (+ IVA) y sin descuentos ni validez formal; depende de la sesión del navegador y se pierde al limpiarla.
- **Prompt injection:** hay instrucciones defensivas y validación posterior, pero no es una garantía absoluta.

## Relacionado

- [[Ciclo RFQ → Cotización → Orden]]
- [[Cotizador omnicanal BRAVO AI]]
- [[Catálogo y sincronización]]
- [[Portal empresarial]]
- [[Variables de entorno]]
- [[QA y pruebas]]
