<x-filament-panels::page>
    <style>
        /* ============================================= */
        /*  FILTROS ESTANDARIZADOS                       */
        /* ============================================= */
        .filter-panel {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            border: 1px solid #e2e8f0;
            margin-bottom: 1.5rem;
        }

        .dark .filter-panel {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border-color: #334155;
        }

        .filter-input {
            width: 100%;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            background-color: #ffffff;
            color: #1e293b;
            transition: border-color 0.15s ease;
        }

        .filter-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .dark .filter-input {
            background-color: #0f172a;
            border-color: #475569;
            color: #f1f5f9;
        }

        .filter-label {
            font-size: 0.6875rem;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 0.375rem;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.075em;
        }

        .dark .filter-label {
            color: #94a3b8;
        }

        .btn-clear {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            color: #64748b;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-clear:hover {
            background-color: #f1f5f9;
            border-color: #cbd5e1;
            color: #334155;
        }

        .dark .btn-clear {
            background-color: #1e293b;
            border-color: #475569;
            color: #94a3b8;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 0.5rem;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #ffffff;
            cursor: pointer;
            border: none;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.35);
            transition: all 0.15s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.4);
            transform: translateY(-1px);
        }

        .btn-primary svg {
            width: 1.125rem !important;
            height: 1.125rem !important;
            flex-shrink: 0;
            display: inline-block;
        }

        .btn-mode {
            padding: 0.5rem 1.25rem;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 9999px;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .dark .btn-mode {
            background-color: #1e293b;
            border-color: #475569;
            color: #94a3b8;
        }

        .btn-mode.active {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            border-color: transparent;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.35);
        }

        .btn-mode:hover:not(.active) {
            background-color: #f1f5f9;
            border-color: #cbd5e1;
            color: #334155;
        }

        .dark .btn-mode:hover:not(.active) {
            background-color: #334155;
            color: #e2e8f0;
        }

        .custom-kpi-filter-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            align-items: flex-end;
        }

        .custom-col-span-2-desktop {
            grid-column: span 1;
        }

        .custom-actions-container {
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            margin-top: 0.5rem;
            grid-column: span 1;
        }

        @media (min-width: 640px) {
            .custom-kpi-filter-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .custom-actions-container {
                grid-column: span 2;
            }
        }

        @media (min-width: 1024px) {
            .custom-kpi-filter-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .custom-col-span-2-desktop {
                grid-column: span 1;
            }

            .custom-actions-container {
                grid-column: span 3;
            }
        }

        .batch-filter-row {
            display: flex !important;
            flex-direction: row !important;
            align-items: flex-end !important;
            justify-content: space-between !important;
            gap: 1.25rem !important;
            width: 100% !important;
        }

        .batch-filter-item {
            flex: 1 1 0% !important;
            min-width: 0 !important;
        }

        .batch-filter-actions {
            flex: 0 0 auto !important;
            display: flex !important;
            align-items: center !important;
            gap: 0.75rem !important;
        }

        /* Tarjetas de KPI */
        .kpi-container {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        @media (min-width: 768px) {
            .kpi-container {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .kpi-card {
            background-color: white;
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .dark .kpi-card {
            background-color: #1e293b;
            border-color: #334155;
            box-shadow: none;
        }
        .kpi-card.blue { border-left: 4px solid #3b82f6; }
        .kpi-card.emerald { border-left: 4px solid #10b981; }
        .kpi-card.amber { border-left: 4px solid #f59e0b; }

        /* Contenedor de Tabla */
        .table-container {
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
            border: 1px solid #e5e7eb;
            background: white;
        }
        .dark .table-container {
            background: #0f172a;
            border-color: #334155;
            box-shadow: none;
        }
        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-family: sans-serif;
            font-size: 0.8125rem;
        }
        .report-table th {
            background-color: #1e293b;
            color: white;
            font-weight: bold;
            padding: 0.5rem 0.75rem;
            text-align: center;
            border-bottom: 2px solid #334155;
            white-space: nowrap;
        }
        .dark .report-table th {
            background-color: #020617;
            border-bottom-color: #1e293b;
        }
        .report-table td {
            padding: 0.5rem 0.75rem;
            text-align: center;
            border-bottom: 1px solid #e5e7eb;
            color: #374151;
            font-variant-numeric: tabular-nums;
        }
        .dark .report-table td {
            border-bottom-color: #334155;
            color: #cbd5e1;
        }
        .report-table tr:hover td {
            background-color: #f8fafc;
        }
        .dark .report-table tr:hover td {
            background-color: #1e293b;
        }
        .report-table tbody tr.totals-row td {
            background: #f1f5f9;
            font-weight: 800;
            border-top: 2px solid #e5e7eb;
            color: #1f2937;
        }
        .dark .report-table tbody tr.totals-row td {
            background: #1e293b;
            border-top-color: #334155;
            color: #f3f4f6;
        }
    </style>

    <!-- Panel de Filtros -->
    <div class="filter-panel">
        <div class="batch-filter-row">
            <!-- 1. Campo Año / Gestión -->
            <div class="batch-filter-item">
                <label class="filter-label">Gestión / Año</label>
                <select wire:model.live="selectedYear" class="filter-input select-premium" style="height: 2.375rem; font-size: 0.875rem;">
                    @foreach(range(2025, 2035) as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <!-- 2. Campo Mes -->
            <div class="batch-filter-item">
                <label class="filter-label">Mes</label>
                <select wire:model.live="selectedMonth" class="filter-input select-premium" style="height: 2.375rem; font-size: 0.875rem;">
                    <option value="all">Todos los Meses</option>
                    <option value="1">Enero</option>
                    <option value="2">Febrero</option>
                    <option value="3">Marzo</option>
                    <option value="4">Abril</option>
                    <option value="5">Mayo</option>
                    <option value="6">Junio</option>
                    <option value="7">Julio</option>
                    <option value="8">Agosto</option>
                    <option value="9">Septiembre</option>
                    <option value="10">Octubre</option>
                    <option value="11">Noviembre</option>
                    <option value="12">Diciembre</option>
                </select>
            </div>

            <!-- 3. Botones de Acción -->
            <div class="batch-filter-actions">
                <button type="button" onclick="window.location.reload()" class="btn-primary" style="height: 2.375rem;" title="Recargar página y actualizar todos los datos">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Actualizar
                </button>
                <button type="button" wire:click="resetFilters" class="btn-clear" style="height: 2.375rem;" title="Restablecer filtros">
                    Restablecer
                </button>
            </div>
        </div>

        <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
            Gestión analizada: <strong class="text-blue-600 dark:text-blue-400">{{ $selectedYear }}</strong>
            <span class="text-gray-300 dark:text-gray-600">|</span>
            Mes: <strong class="text-blue-600 dark:text-blue-400">{{ $selectedMonth === 'all' ? 'Todos los Meses' : (['1'=>'Enero','2'=>'Febrero','3'=>'Marzo','4'=>'Abril','5'=>'Mayo','6'=>'Junio','7'=>'Julio','8'=>'Agosto','9'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre'][$selectedMonth] ?? $selectedMonth) }}</strong>
            <span class="text-gray-300 dark:text-gray-600">|</span>
            Carga total: <strong class="text-gray-700 dark:text-gray-300">{{ number_format($grandTotal['peso'], 2, ',', '.') }} Kg</strong>
            <span class="text-gray-300 dark:text-gray-600">|</span>
            Ingresos acumulados: <strong class="text-emerald-600 dark:text-emerald-400">Bs. {{ number_format($grandTotal['ingresos'], 2, ',', '.') }}</strong>
        </div>
    </div>

    <!-- Panel de KPIs -->
    <div class="kpi-container">
        <!-- Tarjeta: Total Peso -->
        <div class="kpi-card blue">
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Carga Total Transportada</p>
                <h3 class="text-2xl font-bold text-gray-800 dark:text-white mt-1">
                    {{ number_format($grandTotal['peso'], 2, ',', '.') }} Kg
                </h3>
            </div>
            <div class="p-3 bg-blue-50 dark:bg-blue-900/30 rounded-full">
                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                </svg>
            </div>
        </div>

        <!-- Tarjeta: Total Ingresos -->
        <div class="kpi-card emerald">
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Ingresos Totales por Carga</p>
                <h3 class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                    Bs. {{ number_format($grandTotal['ingresos'], 2, ',', '.') }}
                </h3>
            </div>
            <div class="p-3 bg-emerald-50 dark:bg-emerald-900/30 rounded-full">
                <svg class="w-6 h-6 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <!-- Tarjeta: Ruta Líder -->
        <div class="kpi-card amber">
            <div>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Ruta Líder en Carga</p>
                <h3 class="text-xl font-bold text-gray-800 dark:text-white mt-1 truncate" style="max-width: 200px;">
                    {{ $bestRoute }}
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Bs. {{ number_format($bestRouteIncome, 2, ',', '.') }}</p>
            </div>
            <div class="p-3 bg-amber-50 dark:bg-amber-900/30 rounded-full">
                <svg class="w-6 h-6 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Tabla Matricial de Cargas -->
    <div class="table-container">
        <table class="report-table">
            <thead>
                <tr>
                    <th rowspan="2" style="text-align: left; padding-left: 1.25rem; vertical-align: middle; min-width: 130px;">Ruta</th>
                    @foreach($months as $num => $name)
                        <th colspan="2" style="border-bottom: 1px solid #475569;">{{ strtoupper($name) }}</th>
                    @endforeach
                    <th colspan="2" style="border-bottom: 1px solid #475569; background-color: #0f172a;">TOTALES</th>
                </tr>
                <tr>
                    @foreach($months as $num => $name)
                        <th style="font-size: 0.6875rem; font-weight: normal; background-color: #334155;">PESO [Kg]</th>
                        <th style="font-size: 0.6875rem; font-weight: normal; background-color: #334155;">INGRESOS [Bs]</th>
                    @endforeach
                    <th style="font-size: 0.6875rem; font-weight: bold; background-color: #0f172a;">PESO [Kg]</th>
                    <th style="font-size: 0.6875rem; font-weight: bold; background-color: #0f172a;">INGRESOS [Bs]</th>
                </tr>
            </thead>
            <tbody>
                @forelse($matrix as $row)
                    <tr>
                        <td style="text-align: left; padding-left: 1.25rem;" class="font-bold text-gray-900 dark:text-white">
                            {{ $row['ruta']->ruta_completa }}
                        </td>
                        @foreach($months as $num => $name)
                            <td class="font-mono text-gray-600 dark:text-gray-400">
                                {{ $row['months'][$num]['peso'] > 0 ? number_format($row['months'][$num]['peso'], 1, ',', '.') : '—' }}
                            </td>
                            <td class="font-mono text-emerald-600 dark:text-emerald-400">
                                {{ $row['months'][$num]['ingresos'] > 0 ? number_format($row['months'][$num]['ingresos'], 2, ',', '.') : '—' }}
                            </td>
                        @endforeach
                        <td class="font-mono font-bold text-gray-900 dark:text-white bg-slate-50 dark:bg-slate-900/10">
                            {{ $row['total_peso'] > 0 ? number_format($row['total_peso'], 1, ',', '.') : '—' }}
                        </td>
                        <td class="font-mono font-bold text-emerald-700 dark:text-emerald-400 bg-slate-50 dark:bg-slate-900/10">
                            {{ $row['total_ingresos'] > 0 ? 'Bs. ' . number_format($row['total_ingresos'], 2, ',', '.') : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($months) * 2 + 3 }}" class="text-center py-8 text-gray-500 dark:text-gray-400">
                            No se encontraron datos de carga registrados para la gestión seleccionada.
                        </td>
                    </tr>
                @endforelse

                @if(count($matrix) > 0)
                    <tr class="totals-row">
                        <td style="text-align: left; padding-left: 1.25rem;">TOTALES</td>
                        @foreach($months as $num => $name)
                            <td class="font-mono">
                                {{ $totalsByMonth[$num]['peso'] > 0 ? number_format($totalsByMonth[$num]['peso'], 1, ',', '.') : '—' }}
                            </td>
                            <td class="font-mono">
                                {{ $totalsByMonth[$num]['ingresos'] > 0 ? 'Bs. ' . number_format($totalsByMonth[$num]['ingresos'], 2, ',', '.') : '—' }}
                            </td>
                        @endforeach
                        <td class="font-mono font-extrabold">
                            {{ $grandTotal['peso'] > 0 ? number_format($grandTotal['peso'], 1, ',', '.') : '—' }}
                        </td>
                        <td class="font-mono font-extrabold text-emerald-700 dark:text-emerald-400">
                            {{ $grandTotal['ingresos'] > 0 ? 'Bs. ' . number_format($grandTotal['ingresos'], 2, ',', '.') : '—' }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
