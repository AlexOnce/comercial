<x-filament-panels::page>
    <style>
        /* Scoped styles to prevent unconstrained SVG explosion */
        .tc-container svg {
            width: 14px !important;
            height: 14px !important;
            min-width: 14px !important;
            min-height: 14px !important;
            max-width: 14px !important;
            max-height: 14px !important;
            display: inline-block;
            vertical-align: middle;
        }

        .tc-top-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .tc-search-input {
            width: 280px;
            height: 36px;
            padding: 4px 10px 4px 32px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            font-size: 13px;
            outline: none;
            color: #0f172a;
        }
        .dark .tc-search-input {
            background: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }
        .tc-search-input:focus {
            border-color: #2563eb;
        }

        .tc-search-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .tc-search-wrapper svg {
            position: absolute;
            left: 10px;
            color: #94a3b8;
            pointer-events: none;
        }

        /* Compact Route Matrix Table */
        .tc-table-wrapper {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }
        .dark .tc-table-wrapper {
            background: #0f172a;
            border-color: #1e293b;
        }

        .tc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }

        .tc-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 10px 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        .dark .tc-table th {
            background: #1e293b !important;
            color: #cbd5e1 !important;
            border-bottom-color: #334155 !important;
        }

        .tc-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
        }
        .dark .tc-table td {
            border-bottom-color: #1e293b !important;
            color: #e2e8f0 !important;
        }

        .tc-table tr:hover {
            background: #f8fafc;
        }
        .dark .tc-table tr:hover {
            background: rgba(30, 41, 59, 0.6) !important;
        }

        /* Route Text that adapts automatically to theme */
        .tc-route-title-text {
            font-weight: 700;
            font-size: 13.5px;
            color: #0f172a;
        }
        .dark .tc-route-title-text {
            color: #f8fafc !important;
        }

        .tc-tramo-title {
            font-weight: 700;
            font-family: monospace;
            font-size: 12px;
            color: #0f172a;
        }
        .dark .tc-tramo-title {
            color: #f1f5f9 !important;
        }

        .tc-tramo-subtitle {
            font-size: 11px;
            color: #64748b;
        }
        .dark .tc-tramo-subtitle {
            color: #94a3b8 !important;
        }

        .tc-price-box {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 1px 6px;
            height: 28px;
        }
        .dark .tc-price-box {
            background: #1e293b;
            border-color: #334155;
        }
        .tc-price-box:focus-within {
            border-color: #2563eb;
        }

        .tc-price-inp {
            width: 65px;
            border: none;
            outline: none;
            background: transparent;
            font-size: 13px;
            font-weight: 700;
            text-align: right;
            color: #0f172a;
            font-family: monospace;
            padding: 0;
        }
        .dark .tc-price-inp {
            color: #ffffff !important;
        }

        .tc-price-prefix {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            margin-right: 3px;
        }
        .dark .tc-price-prefix {
            color: #94a3b8 !important;
        }

        .tc-badge-code {
            display: inline-block;
            font-family: monospace;
            font-weight: 700;
            font-size: 11px;
            padding: 1px 6px;
            border-radius: 4px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .dark .tc-badge-code {
            background: rgba(37, 99, 235, 0.2);
            color: #93c5fd;
            border-color: rgba(37, 99, 235, 0.4);
        }

        .tc-btn-sync {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            height: 28px;
            border-radius: 4px;
            border: 1px solid #f59e0b;
            background: #fef3c7;
            color: #b45309;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .tc-btn-sync {
            background: rgba(245, 158, 11, 0.15);
            border-color: rgba(245, 158, 11, 0.4);
            color: #fcd34d;
        }
        .tc-btn-sync:hover {
            background: #fde68a;
        }

        .tc-btn-add {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            color: #64748b;
            cursor: pointer;
        }
        .dark .tc-btn-add {
            background: #1e293b;
            border-color: #475569;
            color: #94a3b8;
        }
        .tc-btn-add:hover {
            border-color: #2563eb;
            color: #2563eb;
        }

        .tc-summary-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #334155;
            background: #f1f5f9;
            padding: 5px 12px;
            border-radius: 6px;
        }
        .dark .tc-summary-pill {
            background: #1e293b;
            color: #cbd5e1 !important;
        }
    </style>

    <div class="tc-container">
        @php
            $stats = $this->getStats();
            $rutas = $this->getRutasComercialesData();
        @endphp

        <!-- Barra Superior: Buscador y Resumen -->
        <div class="tc-top-bar">
            <div class="tc-search-wrapper">
                <x-heroicon-m-magnifying-glass style="width:14px;height:14px;" />
                <input 
                    type="text" 
                    placeholder="Buscar ciudad o aeropuerto..." 
                    class="tc-search-input" 
                    wire:model.live.debounce.300ms="searchRuta" />
            </div>

            <div class="tc-summary-pill">
                <span><strong>{{ $stats['rutas_count'] }}</strong> Rutas comerciales</span>
                <span>•</span>
                <span><strong>{{ $stats['tramos_count'] }}</strong> Tramos registrados</span>
            </div>
        </div>

        <!-- Matriz de Rutas Comerciales (Ida y Vuelta) -->
        <div class="tc-table-wrapper">
            <table class="tc-table">
                <thead>
                    <tr>
                        <th style="width: 34%;">Ruta Comercial</th>
                        <th style="width: 33%;">Tramo Ida</th>
                        <th style="width: 33%;">Tramo Retorno</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rutas as $item)
                        @php
                            $ida = $item['ida'];
                            $vuelta = $item['vuelta'];
                            $esSimetrica = $ida && $vuelta && (floatval($ida->precio_por_litro) === floatval($vuelta->precio_por_litro));
                        @endphp
                        <tr>
                            <!-- Columna 1: Ruta Comercial -->
                            <td>
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <x-heroicon-m-paper-airplane style="width:13px;height:13px;color:#2563eb;transform:rotate(-45deg);" />
                                    <span class="tc-route-title-text">{{ $item['ruta'] }}</span>
                                </div>
                                <div style="display:flex; align-items:center; gap:6px; margin-top:3px;">
                                    <span class="tc-badge-code">{{ $item['iata'] }}</span>
                                    @if ($item['es_nacional'])
                                        <span style="font-size:10.5px; font-weight:700; color:#059669;" class="dark:text-emerald-400">Nacional</span>
                                    @else
                                        <span style="font-size:10.5px; font-weight:700; color:#d97706;" class="dark:text-amber-400">Internacional</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Columna 2: Tramo Ida -->
                            <td>
                                @if ($ida)
                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                        <div>
                                            <div class="tc-tramo-title">{{ $ida->origen }} ➔ {{ $ida->destino }}</div>
                                            <div class="tc-tramo-subtitle">{{ $ida->origen_info['city'] }} a {{ $ida->destino_info['city'] }}</div>
                                        </div>
                                        <div class="tc-price-box">
                                            <span class="tc-price-prefix">Bs.</span>
                                            <input 
                                                type="number" 
                                                step="0.01" 
                                                min="0" 
                                                class="tc-price-inp" 
                                                value="{{ $ida->precio_por_litro }}" 
                                                wire:change="updatePrecioLitro({{ $ida->id }}, $event.target.value)" />
                                        </div>
                                    </div>
                                @else
                                    <span class="tc-tramo-subtitle">No registrado</span>
                                @endif
                            </td>

                            <!-- Columna 3: Tramo Retorno -->
                            <td>
                                @if ($vuelta)
                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                        <div>
                                            <div class="tc-tramo-title">{{ $vuelta->origen }} ➔ {{ $vuelta->destino }}</div>
                                            <div class="tc-tramo-subtitle">{{ $vuelta->origen_info['city'] }} a {{ $vuelta->destino_info['city'] }}</div>
                                        </div>
                                        <div style="display:flex; align-items:center; gap:6px;">
                                            <div class="tc-price-box">
                                                <span class="tc-price-prefix">Bs.</span>
                                                <input 
                                                    type="number" 
                                                    step="0.01" 
                                                    min="0" 
                                                    class="tc-price-inp" 
                                                    value="{{ $vuelta->precio_por_litro }}" 
                                                    wire:change="updatePrecioLitro({{ $vuelta->id }}, $event.target.value)" />
                                            </div>
                                            @if ($ida && !$esSimetrica)
                                                <button 
                                                    type="button" 
                                                    class="tc-btn-sync" 
                                                    wire:click="igualarPrecios({{ $ida->id }})"
                                                    title="Igualar precio al tramo de ida (Bs. {{ number_format($ida->precio_por_litro, 2) }})">
                                                    <x-heroicon-m-arrows-right-left style="width:12px;height:12px;" />
                                                    <span>Igualar</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @elseif ($ida)
                                    <button 
                                        type="button" 
                                        class="tc-btn-add" 
                                        wire:click="crearTramoRetorno('{{ $ida->destino }}', '{{ $ida->origen }}', {{ $ida->precio_por_litro }})">
                                        + Crear retorno (Bs. {{ number_format($ida->precio_por_litro, 2) }})
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align:center; padding:24px;" class="text-gray-500 dark:text-gray-400">
                                No se encontraron rutas con el filtro ingresado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Renderiza los modales de Filament Actions en la página --}}
    <x-filament-actions::modals />
</x-filament-panels::page>
