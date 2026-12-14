<x-filament-panels::page>
    <style>
        .mt-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        .dark .mt-card {
            background: #0f172a !important;
            border-color: #1e293b !important;
        }

        /* Cabecera / Toolbar integrada (misma línea visual que Registro de Carga y Pasajeros) */
        .mt-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .dark .mt-toolbar {
            background: #1e293b !important;
            border-bottom-color: #334155 !important;
        }

        .mt-tabs {
            display: inline-flex;
            background: #e2e8f0;
            padding: 3px;
            border-radius: 8px;
            gap: 2px;
            flex-wrap: wrap;
        }
        .dark .mt-tabs {
            background: #0f172a !important;
        }
        .mt-tab {
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .dark .mt-tab {
            color: #94a3b8 !important;
        }
        .mt-tab:hover {
            color: #0f172a;
        }
        .dark .mt-tab:hover {
            color: #f8fafc !important;
        }
        .mt-tab.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        }
        .dark .mt-tab.active {
            background: #334155 !important;
            color: #f8fafc !important;
        }
        .mt-tab-count {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            font-variant-numeric: tabular-nums;
        }
        .dark .mt-tab-count {
            color: #94a3b8 !important;
        }
        .mt-tab.active .mt-tab-count {
            color: #2563eb;
        }
        .dark .mt-tab.active .mt-tab-count {
            color: #93c5fd !important;
        }

        .mt-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .mt-select {
            height: 34px;
            padding: 0 28px 0 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .dark .mt-select {
            background: #0f172a !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }
        .mt-btn-clear {
            height: 34px;
            padding: 0 11px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .mt-btn-clear:hover {
            border-color: #94a3b8;
            color: #0f172a;
        }
        .dark .mt-btn-clear {
            background: #0f172a !important;
            border-color: #334155 !important;
            color: #cbd5e1 !important;
        }
        .dark .mt-btn-clear:hover {
            border-color: #64748b !important;
            color: #ffffff !important;
        }

        /* Sub-barra discreta de ayuda */
        .mt-subbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
            font-size: 12px;
            color: #64748b;
        }
        .dark .mt-subbar {
            background: #0f172a !important;
            border-bottom-color: #1e293b !important;
            color: #94a3b8 !important;
        }
        .mt-subbar strong {
            color: #334155;
            font-weight: 700;
        }
        .dark .mt-subbar strong {
            color: #e2e8f0 !important;
        }

        /* Contenedor scrollable de la matriz */
        .mt-table-scroll {
            max-height: 75vh;
            overflow: auto;
            position: relative;
            isolation: isolate;
        }

        .mt-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #ffffff;
            color: #0f172a;
        }
        .dark .mt-table {
            background: #0f172a !important;
            color: #f1f5f9 !important;
        }

        .mt-table th,
        .mt-table td {
            border-right: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            padding: 6px 8px;
            text-align: center;
            box-sizing: border-box;
            white-space: nowrap;
        }
        .dark .mt-table th,
        .dark .mt-table td {
            border-right-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Separador vertical entre grupos tarifarios */
        .mt-grupo-start {
            border-left: 2px solid #94a3b8 !important;
        }
        .dark .mt-grupo-start {
            border-left-color: #334155 !important;
        }

        /* Columnas sticky izquierda con anchos exactos (56 + 56 + 112 = 224px) */
        .mt-col-de {
            position: sticky;
            left: 0;
            width: 56px;
            min-width: 56px;
            max-width: 56px;
            z-index: 10;
        }
        .mt-col-a {
            position: sticky;
            left: 56px;
            width: 56px;
            min-width: 56px;
            max-width: 56px;
            z-index: 10;
        }
        .mt-col-via {
            position: sticky;
            left: 112px;
            width: 112px;
            min-width: 112px;
            max-width: 112px;
            z-index: 10;
            border-right: 2px solid #cbd5e1 !important;
        }
        .dark .mt-col-via {
            border-right-color: #334155 !important;
        }
        .mt-sticky-span {
            position: sticky;
            left: 0;
            width: 224px;
            min-width: 224px;
            border-right: 2px solid #cbd5e1 !important;
        }
        .dark .mt-sticky-span {
            border-right-color: #334155 !important;
        }

        /* Cabeceras sticky con alturas exactas (36 + 32 + 28) */
        .mt-h1 th {
            position: sticky;
            top: 0;
            height: 36px;
            z-index: 25;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .mt-h2 th {
            position: sticky;
            top: 36px;
            height: 32px;
            z-index: 25;
            background: #f8fafc;
            color: #0f172a;
            font-size: 12.5px;
            font-weight: 700;
        }
        .dark .mt-h2 th {
            background: #1e293b !important;
            color: #f8fafc !important;
        }
        .mt-h3 th {
            position: sticky;
            top: 68px;
            height: 28px;
            z-index: 25;
            background: #f1f5f9;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .dark .mt-h3 th {
            background: #0f172a !important;
            color: #94a3b8 !important;
        }

        .mt-corner {
            z-index: 35 !important;
        }

        /* Cabecera izquierda y grupos tarifarios con paleta sobria */
        .mt-th-main   { background: #0f172a !important; color: #f8fafc !important; }
        .dark .mt-th-main { background: #020617 !important; color: #f8fafc !important; }

        .mt-g-gold   { background: #1e3a8a !important; color: #fef3c7 !important; }
        .mt-g-silver { background: #1e293b !important; color: #e2e8f0 !important; }
        .mt-g-copper { background: #312e81 !important; color: #fed7aa !important; }
        .mt-g-desc   { background: #14532d !important; color: #dcfce7 !important; }
        .mt-g-esp    { background: #4c1d95 !important; color: #ede9fe !important; }
        .mt-g-afec   { background: #7c2d12 !important; color: #ffedd5 !important; }

        /* Separación sutil de borde cuando cambia la ciudad de origen */
        .mt-origin-break td {
            border-top: 2px solid #cbd5e1 !important;
        }
        .dark .mt-origin-break td {
            border-top-color: #334155 !important;
        }

        /* Celdas de ruta */
        .mt-cell-de {
            background: #f8fafc;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
        }
        .dark .mt-cell-de {
            background: #0f172a !important;
            color: #cbd5e1 !important;
        }
        .mt-cell-a {
            background: #ffffff;
            color: #1d4ed8;
            font-size: 12.5px;
            font-weight: 800;
        }
        .dark .mt-cell-a {
            background: #0f172a !important;
            color: #60a5fa !important;
        }
        .mt-cell-via {
            background: #ffffff;
        }
        .dark .mt-cell-via {
            background: #0f172a !important;
        }
        .mt-th-a {
            color: #1d4ed8 !important;
        }
        .dark .mt-th-a {
            color: #60a5fa !important;
        }

        /* Etiquetas limpias y discretas de Directo / Vía */
        .mt-via-tag {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 5px;
            font-size: 10.5px;
            font-weight: 700;
            line-height: 1.25;
        }
        .mt-via-directo {
            background: rgba(16, 185, 129, 0.12);
            color: #047857;
        }
        .dark .mt-via-directo {
            background: rgba(16, 185, 129, 0.16) !important;
            color: #34d399 !important;
        }
        .mt-via-escala {
            background: rgba(245, 158, 11, 0.14);
            color: #b45309;
        }
        .dark .mt-via-escala {
            background: rgba(245, 158, 11, 0.16) !important;
            color: #fbbf24 !important;
        }

        /* Celdas de precio */
        .mt-price {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 12.5px;
            min-width: 50px;
            transition: background-color 0.12s ease;
        }
        .mt-price.editable {
            cursor: pointer;
        }
        .mt-price.editable:hover {
            background: #eff6ff !important;
            box-shadow: inset 0 0 0 1.5px #3b82f6;
        }
        .dark .mt-price.editable:hover {
            background: rgba(37, 99, 235, 0.28) !important;
            box-shadow: inset 0 0 0 1.5px #60a5fa;
        }
        .mt-price.has-val {
            background: #ffffff;
            color: #0f172a;
            font-weight: 600;
        }
        .dark .mt-price.has-val {
            background: rgba(15, 23, 42, 0.9) !important;
            color: #f1f5f9 !important;
        }
        .mt-price.empty-val {
            background: #fcfcfd;
            color: #cbd5e1;
        }
        .dark .mt-price.empty-val {
            background: #0f172a !important;
            color: #334155 !important;
        }

        /* Resaltado suave de fila al pasar el cursor */
        .mt-row:hover .mt-cell-de,
        .mt-row:hover .mt-cell-a,
        .mt-row:hover .mt-cell-via {
            background: #f8fafc !important;
        }
        .dark .mt-row:hover .mt-cell-de,
        .dark .mt-row:hover .mt-cell-a,
        .dark .mt-row:hover .mt-cell-via {
            background: #1e293b !important;
        }

        .mt-empty {
            padding: 36px 20px;
            text-align: center;
            font-size: 13px;
            color: #64748b;
        }
        .dark .mt-empty {
            color: #94a3b8 !important;
        }
    </style>

    <div class="mt-card">
        {{-- Barra de herramientas y filtros --}}
        <div class="mt-toolbar">
            <div class="mt-tabs" role="tablist" aria-label="Filtrar tipo de ruta">
                <button
                    type="button"
                    wire:click="setTipoRuta('all')"
                    class="mt-tab {{ $filterTipoRuta === 'all' ? 'active' : '' }}"
                >
                    Todas <span class="mt-tab-count">{{ $totalRutas }}</span>
                </button>
                <button
                    type="button"
                    wire:click="setTipoRuta('directo')"
                    class="mt-tab {{ $filterTipoRuta === 'directo' ? 'active' : '' }}"
                >
                    Directas <span class="mt-tab-count">{{ $totalDirectas }}</span>
                </button>
                <button
                    type="button"
                    wire:click="setTipoRuta('escala')"
                    class="mt-tab {{ $filterTipoRuta === 'escala' ? 'active' : '' }}"
                >
                    Con Escala <span class="mt-tab-count">{{ $totalConEscala }}</span>
                </button>
            </div>

            <div class="mt-filters">
                <select wire:model.live="filterOrigen" class="mt-select" aria-label="Filtrar por origen">
                    <option value="">Origen: Todos</option>
                    @foreach($origenOptions as $iata => $label)
                        <option value="{{ $iata }}">{{ $label }}</option>
                    @endforeach
                </select>

                <select wire:model.live="filterDestino" class="mt-select" aria-label="Filtrar por destino">
                    <option value="">Destino: Todos</option>
                    @foreach($destinoOptions as $iata => $label)
                        <option value="{{ $iata }}">{{ $label }}</option>
                    @endforeach
                </select>

                <select wire:model.live="filterGrupo" class="mt-select" aria-label="Filtrar por grupo tarifario">
                    <option value="">Grupo: Todos</option>
                    @foreach($gruposOptions as $gId => $gNombre)
                        <option value="{{ $gId }}">{{ $gNombre }}</option>
                    @endforeach
                </select>

                @if($hasActiveFilters)
                    <button type="button" wire:click="resetFilters" class="mt-btn-clear">
                        Limpiar
                    </button>
                @endif
            </div>
        </div>

        {{-- Nota contextual compacta --}}
        <div class="mt-subbar">
            <span>
                <strong>Tarifas netas sin DUA (Bs.)</strong> · Agrupadas por ciudad de origen (directas primero, luego con escala).
            </span>
            <span>
                @if($canEdit)
                    Clic en cualquier celda para editar
                @else
                    Solo lectura
                @endif
            </span>
        </div>

        {{-- Matriz --}}
        <div class="mt-table-scroll">
            @if($totalFiltradas === 0)
                <div class="mt-empty">
                    No se encontraron rutas con los filtros seleccionados.
                </div>
            @else
                <table class="mt-table">
                    <thead>
                        <tr class="mt-h1">
                            <th colspan="3" class="mt-th-main mt-sticky-span mt-corner">
                                Matriz sin DUAS
                            </th>
                            @foreach($grupos as $grupo)
                                @php
                                    $totalColsGrupo = 0;
                                    foreach ($grupo->clasesTarifarias as $clase) {
                                        $totalColsGrupo += max(1, ($clasesConfig[$clase->id] ?? collect())->count());
                                    }
                                    $nombreLower = strtolower($grupo->nombre);
                                    $grupoClass = match(true) {
                                        str_contains($nombreLower, 'gold')     => 'mt-g-gold',
                                        str_contains($nombreLower, 'silver')   => 'mt-g-silver',
                                        str_contains($nombreLower, 'copper')   => 'mt-g-copper',
                                        str_contains($nombreLower, 'desc')     => 'mt-g-desc',
                                        str_contains($nombreLower, 'especial') => 'mt-g-esp',
                                        default                                => 'mt-g-afec',
                                    };
                                @endphp
                                <th colspan="{{ max(1, $totalColsGrupo) }}" class="{{ $grupoClass }} mt-grupo-start">
                                    {{ $grupo->nombre }}
                                </th>
                            @endforeach
                        </tr>
                        <tr class="mt-h2">
                            <th colspan="3" class="mt-sticky-span mt-corner">Ruta</th>
                            @foreach($grupos as $grupo)
                                @foreach($grupo->clasesTarifarias as $claseIdx => $clase)
                                    @php $colsClase = max(1, ($clasesConfig[$clase->id] ?? collect())->count()); @endphp
                                    <th colspan="{{ $colsClase }}" class="{{ $claseIdx === 0 ? 'mt-grupo-start' : '' }}">
                                        {{ $clase->letra }}
                                    </th>
                                @endforeach
                            @endforeach
                        </tr>
                        <tr class="mt-h3">
                            <th class="mt-col-de mt-corner">DE</th>
                            <th class="mt-col-a mt-th-a mt-corner">A</th>
                            <th class="mt-col-via mt-corner">VÍA</th>
                            @foreach($grupos as $grupo)
                                @foreach($grupo->clasesTarifarias as $claseIdx => $clase)
                                    @php $tiposAgrupados = $clasesConfig[$clase->id] ?? collect(); @endphp
                                    @if($tiposAgrupados->count() > 0)
                                        @foreach($tiposAgrupados as $codigo => $grupoTipos)
                                            <th class="{{ $claseIdx === 0 && $loop->first ? 'mt-grupo-start' : '' }}">{{ $codigo }}</th>
                                        @endforeach
                                    @else
                                        <th class="{{ $claseIdx === 0 ? 'mt-grupo-start' : '' }}">-</th>
                                    @endif
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rutasPorOrigen as $grupoIdx => $grupoOrigen)
                            @foreach($grupoOrigen['rutas'] as $rutaIdx => $ruta)
                                @php
                                    $rutaModalidadTxt = $ruta->es_directa ? 'Directo' : "Vía {$ruta->via}";
                                    $isNewOrigin = $grupoIdx > 0 && $rutaIdx === 0;
                                @endphp
                                <tr class="mt-row {{ $isNewOrigin ? 'mt-origin-break' : '' }}">
                                    <td class="mt-col-de mt-cell-de">{{ $ruta->origen }}</td>
                                    <td class="mt-col-a mt-cell-a">{{ $ruta->destino }}</td>
                                    <td class="mt-col-via mt-cell-via">
                                        @if($ruta->es_directa)
                                            <span class="mt-via-tag mt-via-directo">Directo</span>
                                        @else
                                            <span class="mt-via-tag mt-via-escala">Vía {{ $ruta->via }}</span>
                                        @endif
                                    </td>

                                    @foreach($grupos as $grupo)
                                        @foreach($grupo->clasesTarifarias as $claseIdx => $clase)
                                            @php $tiposAgrupados = $clasesConfig[$clase->id] ?? collect(); @endphp
                                            @if($tiposAgrupados->count() > 0)
                                                @foreach($tiposAgrupados as $codigo => $grupoTipos)
                                                    @php
                                                        $tarifa = null;
                                                        $tipoIdClick = $grupoTipos->first()?->id;
                                                        foreach ($grupoTipos as $tBusqueda) {
                                                            $key = "{$ruta->id}-{$clase->id}-{$tBusqueda->id}";
                                                            if ($found = $tarifas->get($key)?->first()) {
                                                                $tarifa = $found;
                                                                $tipoIdClick = $tBusqueda->id;
                                                                break;
                                                            }
                                                        }
                                                        $isGroupStart = $claseIdx === 0 && $loop->first;
                                                        $cellTooltip = "{$ruta->origen} → {$ruta->destino} ({$rutaModalidadTxt}) · Clase {$clase->letra} · {$codigo}";
                                                    @endphp
                                                    @if($tarifa)
                                                        <td
                                                            class="mt-price has-val {{ $canEdit ? 'editable' : '' }} {{ $isGroupStart ? 'mt-grupo-start' : '' }}"
                                                            title="{{ $cellTooltip }}: Bs. {{ number_format($tarifa->precio_boleto, 0) }}"
                                                            @if($canEdit && $tipoIdClick)
                                                                wire:click="mountAction('editTarifa', { ruta_id: {{ $ruta->id }}, clase_tarifaria_id: {{ $clase->id }}, tipo_pasajero_id: {{ $tipoIdClick }} })"
                                                            @endif
                                                        >{{ number_format($tarifa->precio_boleto, 0) }}</td>
                                                    @else
                                                        <td
                                                            class="mt-price empty-val {{ $canEdit ? 'editable' : '' }} {{ $isGroupStart ? 'mt-grupo-start' : '' }}"
                                                            title="{{ $cellTooltip }}"
                                                            @if($canEdit && $tipoIdClick)
                                                                wire:click="mountAction('editTarifa', { ruta_id: {{ $ruta->id }}, clase_tarifaria_id: {{ $clase->id }}, tipo_pasajero_id: {{ $tipoIdClick }} })"
                                                            @endif
                                                        >-</td>
                                                    @endif
                                                @endforeach
                                            @else
                                                <td class="mt-price empty-val {{ $claseIdx === 0 ? 'mt-grupo-start' : '' }}">-</td>
                                            @endif
                                        @endforeach
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
