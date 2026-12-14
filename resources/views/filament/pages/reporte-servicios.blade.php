<x-filament-panels::page>
    <style>
        .filter-panel {
            background-color: white;
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid #f3f4f6;
            margin-bottom: 1.5rem;
        }
        .dark .filter-panel {
            background-color: #1e293b;
            border-color: #334155;
            box-shadow: none;
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (min-width: 768px) {
            .filter-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .filter-input {
            width: 100%;
            border-radius: 0.375rem;
            border: 1px solid #d1d5db;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            background-color: #ffffff;
            color: #1f2937;
            font-weight: 600;
        }
        .dark .filter-input {
            background-color: #0f172a;
            border-color: #4b5563;
            color: #f3f4f6;
        }
        .filter-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: 0.25rem;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .dark .filter-label {
            color: #9ca3af;
        }

        .btn-clear {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: 0.375rem;
            border: 1px solid #d1d5db;
            background-color: #ffffff;
            color: #374151;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            white-space: nowrap;
            gap: 0.5rem;
            height: 2.25rem;
        }
        .btn-clear svg {
            width: 1rem !important;
            height: 1rem !important;
            flex-shrink: 0;
            display: inline-block;
        }
        .btn-clear:hover {
            background-color: #f9fafb;
            border-color: #9ca3af;
        }
        .dark .btn-clear {
            background-color: #1e293b;
            border-color: #4b5563;
            color: #e5e7eb;
        }
        .dark .btn-clear:hover {
            background-color: #334155;
            border-color: #6b7280;
        }

        /* Estilos de Pestañas (Tabs) */
        .tabs-container {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 4px;
        }
        .dark .tabs-container {
            border-color: #334155;
        }
        .tab-btn {
            padding: 0.5rem 1.25rem;
            font-size: 0.875rem;
            font-weight: 700;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            background: transparent;
            color: #64748b;
            border: 1px solid transparent;
            outline: none;
        }
        .tab-btn:hover {
            color: #1e3a8a;
            background-color: #f1f5f9;
        }
        .dark .tab-btn:hover {
            color: #f8fafc;
            background-color: #1e293b;
        }
        .tab-btn.active {
            background-color: #1d4ed8;
            color: white;
            box-shadow: 0 4px 6px -1px rgba(29, 78, 216, 0.2);
        }
        .dark .tab-btn.active {
            background-color: #3b82f6;
            color: white;
        }

        /* Contenedor de la Tabla Matriz */
        .table-container {
            max-height: 78vh;
            overflow: auto;
            position: relative;
            isolation: isolate;
            z-index: 1;
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            background: white;
        }
        .dark .table-container {
            background: #0f172a;
            border-color: #1e293b;
            box-shadow: none;
        }
        .matriz-servicios {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-family: 'Inter', sans-serif;
            font-size: 12px;
        }
        .matriz-servicios th, .matriz-servicios td {
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            text-align: center;
        }
        .dark .matriz-servicios th, .dark .matriz-servicios td {
            border-color: #334155;
        }

        /* Cabeceras de Tabla */
        .header-main {
            background-color: #1e3a8a;
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.06em;
        }
        .dark .header-main {
            background-color: #030712;
            color: #f3f4f6;
        }
        .sticky-header {
            position: sticky;
            top: 0;
            z-index: 15;
        }
        .sticky-col {
            position: sticky;
            left: 0;
            background: #f8fafc;
            z-index: 10;
            text-align: left !important;
            font-weight: 600;
            color: #1e293b;
            border-right: 3px solid #cbd5e1 !important;
        }
        .dark .sticky-col {
            background: #1e293b;
            color: #cbd5e1;
            border-right-color: #475569 !important;
        }
        
        .header-main.sticky-col {
            z-index: 20;
            background-color: #1e3a8a !important;
            color: white !important;
            border-right: 3px solid #172554 !important;
        }
        .dark .header-main.sticky-col {
            background-color: #030712 !important;
            border-right-color: #1e293b !important;
        }

        /* Cabecera de Categorías */
        .categoria-row {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 800;
            text-transform: uppercase;
            text-align: left;
            font-size: 12px;
            letter-spacing: 0.05em;
        }
        .dark .categoria-row {
            background-color: #1e293b;
            color: #f8fafc;
        }

        /* Formatos de Celdas */
        .pax-cell {
            font-family: 'JetBrains Mono', 'Courier New', monospace;
            font-size: 13px;
        }
        .has-pax {
            color: #1d4ed8;
            font-weight: 700;
            background-color: #eff6ff;
        }
        .dark .has-pax {
            color: #60a5fa;
            background-color: rgba(30, 58, 138, 0.3);
        }
        .no-pax {
            color: #94a3b8;
            font-weight: 400;
        }
        
        /* Fila de Totales */
        .total-row {
            background-color: #f8fafc;
            font-weight: bold;
            border-top: 2px solid #cbd5e1 !important;
        }
        .dark .total-row {
            background-color: #030712;
            border-top-color: #475569 !important;
        }
        .total-row td {
            border-top: 2px solid #cbd5e1 !important;
        }
        .dark .total-row td {
            border-top: 2px solid #475569 !important;
        }
        
        .total-cant-col {
            font-weight: 700;
            background-color: #dbeafe !important;
            color: #1e4ed8 !important;
            border-left: 2px solid #cbd5e1 !important;
            border-right: 2px solid #cbd5e1 !important;
        }
        .dark .total-cant-col {
            background-color: rgba(30, 58, 138, 0.4) !important;
            color: #60a5fa !important;
            border-left-color: #475569 !important;
            border-right-color: #475569 !important;
        }
        
        .money-col {
            font-family: 'JetBrains Mono', 'Courier New', monospace;
            font-weight: 700;
            text-align: right !important;
        }
        .currency-symbol {
            color: #94a3b8;
            font-weight: 400;
            margin-right: 2px;
        }

        .total-final-header {
            background-color: #d9e1f2 !important;
            color: #1e293b !important;
            font-weight: 800 !important;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.06em;
            border-left: 3px solid #cbd5e1 !important;
        }
        .dark .total-final-header {
            background-color: #1e293b !important;
            color: #f8fafc !important;
            border-left-color: #475569 !important;
        }

        .total-final-cell {
            font-family: 'JetBrains Mono', 'Courier New', monospace;
            font-weight: 800;
            color: #1e3a8a;
            background-color: #f1f5f9;
            vertical-align: middle !important;
            text-align: right !important;
            font-size: 13px;
            border-left: 3px solid #cbd5e1 !important;
        }
        .dark .total-final-cell {
            color: #60a5fa;
            background-color: rgba(30, 58, 138, 0.2);
            border-left-color: #475569 !important;
        }
    </style>

    <!-- Panel de Filtros -->
    <div class="filter-panel">
        <div class="filter-grid">
            <!-- Filtro de Año -->
            <div>
                <label class="filter-label">Año</label>
                <select wire:model.live="year" class="filter-input">
                    @foreach($yearsList as $yr)
                        <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filtro de Mes -->
            <div>
                <label class="filter-label">Mes</label>
                <select wire:model.live="month" class="filter-input">
                    <option value="01">Enero</option>
                    <option value="02">Febrero</option>
                    <option value="03">Marzo</option>
                    <option value="04">Abril</option>
                    <option value="05">Mayo</option>
                    <option value="06">Junio</option>
                    <option value="07">Julio</option>
                    <option value="08">Agosto</option>
                    <option value="09">Septiembre</option>
                    <option value="10">Octubre</option>
                    <option value="11">Noviembre</option>
                    <option value="12">Diciembre</option>
                </select>
            </div>

            <!-- Filtro de Regional -->
            <div>
                <label class="filter-label">Regional</label>
                <select wire:model.live="regionalId" class="filter-input">
                    <option value="">Seleccione una Regional...</option>
                    @foreach($regionals as $reg)
                        <option value="{{ $reg->id }}">{{ $reg->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
            <div class="flex flex-wrap items-center gap-3">
                <span>Periodo: <strong class="text-blue-600 dark:text-blue-400">{{ ['01'=>'Enero','02'=>'Febrero','03'=>'Marzo','04'=>'Abril','05'=>'Mayo','06'=>'Junio','07'=>'Julio','08'=>'Agosto','09'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre'][$month] ?? $month }} {{ $year }}</strong></span>
                <span class="text-gray-300 dark:text-gray-600">|</span>
                <span>T.C. Base (hasta 28/Jun): <strong class="text-emerald-600 dark:text-emerald-400">6.96 Bs.</strong></span>
                <span class="text-gray-300 dark:text-gray-600">|</span>
                <span>T.C. Ajustado (desde 29/Jun): <strong class="text-amber-600 dark:text-amber-400">{{ \App\Models\Configuracion::getVal('tipo_cambio_dolar', '9.7300') }} Bs.</strong></span>
            </div>
            <button wire:click="resetFilters" class="btn-clear">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                <span>Restablecer Filtros</span>
            </button>
        </div>
    </div>

    <!-- CONTENIDO: REPORTE MATRIZ DETALLADO -->
    <div class="table-container">
        @php
            $colspanTotal = 6 + count($diasConDatos);
            $totalesDia = array_fill_keys($diasConDatos, 0);
            $granTotalCant = 0;
            $granTotalUSD = 0;
            $granTotalBOB = 0;
        @endphp
        <table class="matriz-servicios">
            <thead>
                <tr class="header-main sticky-header">
                    <th class="sticky-col header-main sticky-col" style="min-width: 280px; width: 280px;">
                        SERVICIO DE ASISTENCIA EN TIERRA NAABOL (SAT)
                    </th>
                    <th style="min-width: 130px;">IMPORTE CONTRATO</th>
                    @foreach($diasConDatos as $dia)
                        @php
                            $tcDelDia = $tcDiarioPorDia[$dia] ?? 6.96;
                        @endphp
                        <th style="min-width: 45px; width: 45px;" title="Día {{ $dia }} | T.C.: {{ number_format($tcDelDia, 2) }} Bs.">
                            <span>{{ $dia }}</span>
                            @if($tcDelDia != 6.96)
                                <span class="block text-[8px] text-amber-300 font-mono font-normal">TC {{ number_format($tcDelDia, 2) }}</span>
                            @endif
                        </th>
                    @endforeach
                    <th style="min-width: 95px;" class="total-cant-col">TOTAL CANT.</th>
                    <th style="min-width: 120px;">IMPORTE USD ($)</th>
                    <th style="min-width: 140px;">IMPORTE BOB (Bs.)</th>
                    <th style="min-width: 145px;" class="total-final-header">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categorias as $cat)
                    <!-- Sub-cabecera de Categoría -->
                    <tr class="categoria-row">
                        <td colspan="{{ $colspanTotal }}" style="text-align: left; font-weight: bold; padding: 10px 12px;">
                            {{ $cat->name }}
                        </td>
                    </tr>

                    @php
                        $totalCategoriaBOB = 0;
                        foreach ($cat->services as $serv) {
                            $totalServicioCant = 0;
                            $importeUSD = 0;
                            $importeBOB = 0;
                            foreach ($diasConDatos as $dia) {
                                $totalServicioCant += ($matrizConsumosDiarios[$serv->id][$dia] ?? 0);
                                $importeUSD += ($matrizUSDDiarios[$serv->id][$dia] ?? 0);
                                $importeBOB += ($matrizBOBDiarios[$serv->id][$dia] ?? 0);
                            }
                            $totalCategoriaBOB += $importeBOB;
                        }
                    @endphp

                    @foreach($cat->services as $index => $serv)
                        @php
                            $totalServicioCant = 0;
                            $importeUSD = 0;
                            $importeBOB = 0;
                            foreach ($diasConDatos as $dia) {
                                $totalServicioCant += ($matrizConsumosDiarios[$serv->id][$dia] ?? 0);
                                $importeUSD += ($matrizUSDDiarios[$serv->id][$dia] ?? 0);
                                $importeBOB += ($matrizBOBDiarios[$serv->id][$dia] ?? 0);
                            }
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="sticky-col" style="min-width: 280px; width: 280px;">
                                {{ $serv->name }}
                            </td>
                            
                            <td class="money-col">
                                @if($cat->currency === 'USD')
                                    <span class="currency-symbol">$</span>{{ number_format($serv->unit_value, 2) }}
                                @else
                                    <span class="currency-symbol">Bs.</span>{{ number_format($serv->unit_value, 2) }}
                                @endif
                            </td>

                            @foreach($diasConDatos as $dia)
                                @php
                                    $qty = $matrizConsumosDiarios[$serv->id][$dia] ?? 0;
                                    $totalServicioCant += $qty;
                                    $totalesDia[$dia] += $qty;
                                @endphp
                                <td class="pax-cell {{ $qty > 0 ? 'has-pax' : 'no-pax' }}">
                                    {{ $qty > 0 ? ($qty == (int)$qty ? number_format($qty, 0) : number_format($qty, 2, ',', '.')) : '-' }}
                                </td>
                            @endforeach

                            @php
                                $granTotalCant += $totalServicioCant;
                                $granTotalUSD += $importeUSD;
                                $granTotalBOB += $importeBOB;
                            @endphp
                            <td class="pax-cell total-cant-col">
                                {{ $totalServicioCant > 0 ? ($totalServicioCant == (int)$totalServicioCant ? number_format($totalServicioCant, 0) : number_format($totalServicioCant, 2, ',', '.')) : '-' }}
                            </td>

                            <td class="money-col text-emerald-600 dark:text-emerald-400">
                                <span class="currency-symbol">$</span>{{ number_format($importeUSD, 2) }}
                            </td>

                            <td class="money-col text-blue-600 dark:text-blue-400">
                                <span class="currency-symbol">Bs.</span>{{ number_format($importeBOB, 2) }}
                            </td>

                            @if($index === 0)
                                <td rowspan="{{ count($cat->services) }}" class="total-final-cell">
                                    <span class="currency-symbol">Bs.</span>{{ number_format($totalCategoriaBOB, 2) }}
                                </td>
                            @endif
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="{{ $colspanTotal }}" class="text-center py-12 text-gray-400 dark:text-gray-500 font-medium">
                            No se encontraron registros de servicios detallados para el periodo y regional seleccionados.
                        </td>
                    </tr>
                @endforelse

                @if(!empty($diasConDatos))
                    <tr class="total-row">
                        <td class="sticky-col bg-slate-100 dark:bg-slate-900" style="min-width: 280px; width: 280px; font-weight: 800; text-align: left;">
                            TOTAL GENERAL
                        </td>
                        <td>—</td>
                        @foreach($diasConDatos as $dia)
                            <td class="pax-cell font-bold text-slate-800 dark:text-slate-200">
                                {{ $totalesDia[$dia] > 0 ? ($totalesDia[$dia] == (int)$totalesDia[$dia] ? number_format($totalesDia[$dia], 0) : number_format($totalesDia[$dia], 2, ',', '.')) : '-' }}
                            </td>
                        @endforeach
                        <td class="pax-cell total-cant-col" style="font-size: 14px;">
                            {{ number_format($granTotalCant, 0) }}
                        </td>
                        <td class="money-col text-emerald-600 dark:text-emerald-400" style="font-size: 13px;">
                            <span class="currency-symbol">$</span>{{ number_format($granTotalUSD, 2) }}
                        </td>
                        <td class="money-col text-blue-600 dark:text-blue-400" style="font-size: 13px;">
                            <span class="currency-symbol">Bs.</span>{{ number_format($granTotalBOB, 2) }}
                        </td>
                        <td class="money-col text-blue-800 dark:text-blue-300 font-bold bg-slate-100 dark:bg-slate-900/60" style="font-size: 13px; border-left: 3px solid #cbd5e1 !important;">
                            <span class="currency-symbol">Bs.</span>{{ number_format($granTotalBOB, 2) }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
