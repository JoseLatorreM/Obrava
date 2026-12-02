---
tags:
  - obrava
  - referencia
  - datos
aliases:
  - Modelo de datos
  - Tablas
updated: 2026-12-01
---

# Modelo de datos

Detalle de tablas, columnas relevantes y restricciones. Complementa [[Capa de datos]].

> [!info] Fuente
> `database/migrations/*.php`, `app/Models/*.php`.

## Identidad

### `users`

`id`, `name`, `email` (único), `password`, `role` (`cliente`), `customer_type` (`persona`), `rut`, `business_name`, `business_activity`, `phone`, `active_company_id` → `companies`, `position`, `email_verified_at`, `two_factor_*`, timestamps.

### `memberships`

`company_id`, `user_id` (nullable hasta aceptar), `department_id`, `invited_email`, `role` (`solicitante`), `can_view_prices`, `approval_limit`, `status` (`pendiente`), `invitation_token` (único), `invitation_expires_at`, `accepted_at`, `revoked_at`, `invited_by`, timestamps.

Índice: `(company_id, user_id, status)`.

### `companies`

`rut_norm` (único), `rut_display`, `business_name`, `business_activity`, `status` (`pendiente_verificacion`), contacto, direcciones, `region` (`RM`), `commune`, `payment_condition`, crédito (`enabled`, `cash_approved`, `tax_file_reviewed`, `limit`, `days`), `assigned_executive_id`, `terms_accepted_at`, `verified_at/by`, timestamps.

### `departments`

`company_id`, `name`, `code`, `is_active`. Único: `(company_id, name)`.

## Catálogo

### `products`

`obrava_sku` (único), `api_source_id`, `external_id`, `category_id`, `brand_id`, `sku`, `mpn`, `gtin`, `name`, `slug` (único), descripciones, `price`, `compare_at_price`, `stock`, `unit`, `pack_factor`, `norm_standard`, logística (`weight_kg`, dimensiones, `volumetric_weight_kg`, flags), `origin_*`, `is_active`, `is_featured`, `has_authorized_image`, `content_hash`, `locked_fields` JSON, `synced_at`. Único: `(api_source_id, external_id)`.

### `supplier_offers`

`supplier_id`, `product_id` (nullable), `external_sku`, `location`, nombres, `brand_name`, `category_name`, `mpn`, `gtin`, `unit`, `pack_factor`, `norm_standard`, `short_description`, `net_cost`, `currency`, `stock_qty`, `stock_status`, `moq`, `lead_time_days`, `pickup_cost_net`, logística, `origin_*`, `fetched_at`, `expires_at`, `import_hash`, `is_active`, `needs_review`, `review_reason`. Único: `(supplier_id, external_sku, location)`.

### `suppliers`

`company_id` (único, nullable), `code` (único), `name`, `rut_norm`, `commercial_status`, `technical_status`, `connector_driver`, `base_url`, `auth_type`, `credentials` cifradas, `settings`, `ttl_minutes`, `stock_buffer`, `pickup_cost_net`, `is_authorized_for_publication`, `is_active`, `last_sync_at`.

### `price_rules`

`version`, `name`, `scope_type`, `company_id`, `product_id`, `category_id`, `supplier_id`, `priority`, `target_margin_percent`, `discount_percent`, `min_qty`, `min_contribution_amount`, `min_contribution_percent`, `valid_from`, `valid_until`, `is_active`, `approved_by`, `change_reason`.

## Documentos

### `rfqs`

`folio` (único), `company_id`, `user_id`, `department_id`, contacto, `title`, `raw_text`, `source_channel`, entrega (`region`, `commune`, `address`), `required_date`, `status`, `exception_reason`, `assigned_to`, `idempotency_key` (único), `metadata` JSON.

### `rfq_lines`

`rfq_id`, `source_row`, `original_text`, `quantity`, `unit`, `requested_brand`, `requested_model`, `technical_specs`, `matched_product_id`, `selected_offer_id`, `match_status`, `confidence`, `missing_fields` JSON, `validation_errors` JSON, `unit_net_price_preview`.

### `rfq_attachments`

`rfq_id`, `company_id`, `original_name`, `mime_type`, `size_bytes`, `sha256_hash`, `private_path`, `scan_status`, `extracted_rows_count`, `extraction_notes`.

### `quotes`

`company_id`, `rfq_id`, `folio`, `version`, `number`, `user_id`, `order_id`, `status`, datos de cliente, `delivery_method`, `delivery_region`, `shipping_address` JSON, `subtotal`, `discounts_net`, `tax`, `shipping_cost`, `free_shipping_applied`, `total`, `valid_until`, `payment_terms`, `sent_at`, internos (`cost`, `variable_costs`, `contribution_net`, `contribution_percent`), `price_rule_snapshot`, `issued_at/by`, `accepted_at/by`, `override_by/reason`.

Único: `(folio, version)`.

### `quote_items`

`quote_id`, `rfq_line_id`, `product_id`, `supplier_offer_id`, `sku`, `name`, `brand_name`, `unit`, `unit_net_price`, `discount_percent`, `unit_price`, `quantity`, `line_net_total`, `line_total`, `lead_time_days`, `internal_unit_cost`, `internal_margin_percent`, `price_rule_id`.

### `orders`

`company_id`, `number` (único), `user_id`, `department_id`, `quote_id` (único), `client_po_number`, `status`, `payment_status`, `invoice_status`, datos de cliente, `delivery_method`, `shipping_address`, totales, `paid_at`, internos, `coordinator_id`. Único: `(company_id, client_po_number)`.

### `quote_approvals`

`quote_id`, `company_id`, `user_id`, `membership_id`, `action`, `client_po_number`, `reason`, `revalidation_passed`, `revalidation_details` JSON.

### `payments`

`order_id`, `gateway`, `status`, `amount`, `token` (índice), `buy_order`, `authorization_code`, `response` JSON.

### `shipments`

`order_id`, `company_id`, `code` (único), `status`, `carrier`, `tracking_code`, `eta_confirmed_date`, `pod_private_path`, `notes`.

### `invoice_refs`

`order_id`, `company_id`, `environment`, `caf_id`, `dte_type`, `folio`, RUTs y datos del receptor, `net_amount`, `exempt_amount`, `tax_amount`, `total_amount`, `status`, `sii_track_id`, `sii_status`, `sii_glosa`, `issued_date`, `sent_to_sii_at`, `sii_checked_at`, rutas privadas, `ted_xml`, `referenced_invoice_id`, `reference_code`, `reference_reason`.

## SII

### `sii_emitters`

`environment`, `rut_emisor`, `razon_social`, `giro`, `acteco`, direcciones, `resolucion_fecha/numero`, `cert_private_path`, `cert_password_encrypted`, `cert_rut_titular`, `cert_subject_name`, `cert_expires_at`, `auto_issue_on_payment`, `auto_send_to_sii`, `is_active`.

### `sii_cafs`

`environment`, `dte_type`, `rut_emisor`, `folio_desde`, `folio_hasta`, `next_folio`, `authorized_date`, `expires_date`, `xml_encrypted`, `is_active`, `uploaded_by`. Único: `(environment, dte_type, rut_emisor, folio_desde)`.

## Operación

### `audit_events`

`company_id`, `actor_id`, `event_type`, `auditable_type/id`, `before_state`, `after_state`, `reason`, `correlation_id`, `ip_address`, `created_at`. Sin `updated_at`. Append-only.

### `webhook_events`

`provider`, `event_id`, `signature_valid`, `payload_hash`, `status`, `processed_at`, `error_message`. Único: `(provider, event_id)`.

### `catalog_imports`

`company_id`, `supplier_id`, `user_id`, `filename`, `status`, `total_rows`, `valid_rows`, `invalid_rows`, `published_count`, `updated_count`, `review_count`, `preview_rows` JSON, `summary` JSON, `imported_at`.

### `ai_conversations` / `ai_messages`

- `ai_conversations`: `user_id`, `company_id`, `title`, `last_message_at`, `metadata` JSON. Índice `(user_id, company_id)`.
- `ai_messages`: `ai_conversation_id`, `role` (`user`/`assistant`), `content`, `metadata` JSON. Índice `(ai_conversation_id, id)`.

## Otras

- `addresses`, `carts`, `cart_items`, `pages`, `contact_messages`, `api_sources`, `categories`, `brands`, `product_images`, `product_attributes`, `sync_runs`, `product_equivalences`, `settings`, `passkeys`.

## Relacionado

- [[Capa de datos]]
- [[Enums y estados]]
- [[Glosario]]
