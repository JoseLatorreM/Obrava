<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $catalog['title'] }} · OBRAVA.CL</title>
    <style>
        @page { margin: 26px 22px 42px 22px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, Helvetica, Arial, sans-serif; color: #0B1F3B; font-size: 10px; }
        .cover { page-break-after: always; padding: 24px 8px; }
        .cover-bar { background: #0B1F3B; color: #FFFFFF; padding: 26px 28px; border-bottom: 6px solid #F4C542; }
        .cover-bar .brand { font-size: 24px; font-weight: bold; letter-spacing: 3px; }
        .cover-bar .tagline { margin-top: 4px; font-size: 8px; letter-spacing: 2px; color: #F4C542; text-transform: uppercase; }
        .cover h1 { margin: 40px 8px 10px; font-size: 30px; line-height: 1.15; color: #0B1F3B; }
        .cover .subtitle { margin: 0 8px; font-size: 13px; line-height: 1.5; color: #475569; }
        .cover .intro { margin: 26px 8px 0; font-size: 11px; line-height: 1.6; color: #334155; }
        .cover .meta { margin: 32px 8px 0; padding-top: 14px; border-top: 1px solid #CBD5E1; font-size: 9px; color: #64748B; }
        .cover .roots { margin: 18px 8px 0; font-size: 10px; color: #334155; }
        .cover .roots span { display: inline-block; margin: 0 6px 6px 0; padding: 4px 8px; border: 1px solid #CBD5E1; border-radius: 4px; }
        .notice { margin: 24px 8px 0; padding: 12px 14px; border-left: 4px solid #F4C542; background: #F8FAFC; font-size: 9px; line-height: 1.6; color: #475569; }
        .page-title { margin: 0 0 4px; font-size: 16px; }
        .page-sub { margin: 0 0 12px; font-size: 9px; color: #64748B; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th { background: #0B1F3B; color: #FFFFFF; padding: 6px 5px; text-align: left; font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.4px; }
        td { padding: 5px; border-bottom: 1px solid #E2E8F0; font-size: 8px; line-height: 1.35; vertical-align: top; }
        tbody tr:nth-child(even) td { background: #F8FAFC; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 7.5px; color: #475569; white-space: nowrap; }
        .footer { position: fixed; left: 0; right: 0; bottom: -24px; text-align: center; font-size: 7px; color: #94A3B8; }
    </style>
</head>
<body>
    <div class="footer">OBRAVA.CL · Catálogo de referencia · Sin precios · Cotización formal en obrava.cl</div>

    <section class="cover">
        <div class="cover-bar">
            <div class="brand">OBRAVA.CL</div>
            <div class="tagline">Abastecimiento industrial B2B</div>
        </div>

        <h1>{{ $catalog['title'] }}</h1>
        <p class="subtitle">{{ $catalog['subtitle'] }}</p>
        <p class="intro">{{ $catalog['description'] }}</p>

        <div class="roots">
            @foreach (\App\Support\LeadCatalogs::rootLabels($catalog) as $rootLabel)
                <span>{{ $rootLabel }}</span>
            @endforeach
        </div>

        <p class="meta">
            Selección de referencia generada el {{ $generatedAt->format('d/m/Y') }} · {{ $products->count() }} productos · Formato A4
        </p>

        <div class="notice">
            <strong>Este catálogo no incluye precios.</strong> Los valores, el stock y los plazos se confirman en una
            cotización formal. Si un producto no aparece, envíanos tu listado y lo buscamos con proveedores homologados.
        </div>
    </section>

    <section>
        <h2 class="page-title">{{ $catalog['title'] }}</h2>
        <p class="page-sub">Código, producto, marca, categoría, unidad de venta, empaque y disponibilidad.</p>

        <table>
            <thead>
                <tr>
                    <th style="width: 14%;">Código</th>
                    <th style="width: 38%;">Producto</th>
                    <th style="width: 16%;">Marca</th>
                    <th style="width: 14%;">Categoría</th>
                    <th style="width: 7%;">Unidad</th>
                    <th style="width: 5%;">Pack</th>
                    <th style="width: 6%;">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $availability = $product->availability ?? \App\Enums\ProductAvailability::OnRequest;
                        $pack = max(1, (int) $product->pack_factor);
                    @endphp
                    <tr>
                        <td class="code">{{ $product->obrava_sku ?: $product->sku }}</td>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->brand?->name ?? '—' }}</td>
                        <td>{{ $product->category?->name ?? '—' }}</td>
                        <td>{{ $product->unit }}</td>
                        <td>{{ $pack }}</td>
                        <td>{{ $availability->label() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 18px; text-align: center; color: #64748B;">
                            No hay productos vigentes en esta selección. Consulta el catálogo web.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
</body>
</html>
