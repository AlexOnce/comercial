<x-filament-panels::page>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* Estilos Premium para Filtros */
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

        /* Estilo para los botones de sub-tipo (Chárter/Especial) */
        .btn-subtipo {
            padding: 0.5rem 1.25rem;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .dark .btn-subtipo {
            background-color: #1e293b;
            border-color: #475569;
            color: #94a3b8;
        }

        .btn-subtipo.active {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border-color: transparent;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
        }

        .btn-subtipo:hover:not(.active) {
            background-color: #f1f5f9;
            color: #334155;
        }

        .dark .btn-subtipo:hover:not(.active) {
            background-color: #334155;
            color: #e2e8f0;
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

        /* ============================================= */
        /*  GRID DE FILTROS PERSONALIZADO (ESTILO KPIS)  */
        /* ============================================= */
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
                grid-template-columns: repeat(4, 1fr);
            }
            .custom-col-span-2-desktop {
                grid-column: span 2;
            }
            .custom-actions-container {
                grid-column: span 4;
            }
        }

        /* KPIs grid */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (min-width: 768px) {
            .kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .kpi-card-v2 {
            position: relative;
            background: #ffffff;
            border-radius: 1rem;
            padding: 1.25rem;
            overflow: hidden;
            border: 1px solid #f1f5f9;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .kpi-card-v2:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        }

        .dark .kpi-card-v2 {
            background: #1e293b;
            border-color: #334155;
        }

        .kpi-card-v2 .kpi-icon-bg {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            opacity: 0.1;
        }

        .kpi-card-v2 .kpi-label {
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.075em;
            color: #94a3b8;
            margin-bottom: 0.5rem;
        }

        .kpi-card-v2 .kpi-value {
            font-size: 1.35rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 0.25rem;
        }

        .kpi-card-v2 .kpi-desc {
            font-size: 0.6875rem;
            color: #94a3b8;
        }

        /* Highlight Row */
        .highlight-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (min-width: 768px) {
            .highlight-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .highlight-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border-radius: 1rem;
            padding: 1.25rem 1.5rem;
            border: 1px solid #334155;
            color: white;
        }

        .dark .highlight-card {
            background: linear-gradient(135deg, #0f172a 0%, #020617 100%);
            border-color: #1e293b;
        }

        /* Tabla Estilos */
        .table-container-v2 {
            border-radius: 1rem;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            background: white;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .dark .table-container-v2 {
            background: #0f172a;
            border-color: #1e293b;
        }

        .table-header {
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
        }

        .dark .table-header {
            background: linear-gradient(135deg, #020617 0%, #0f172a 100%);
        }

        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.8125rem;
        }

        .report-table thead th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            font-size: 0.6875rem;
            text-transform: uppercase;
            letter-spacing: 0.075em;
            padding: 0.75rem 1rem;
            text-align: center;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }

        .dark .report-table thead th {
            background: #1e293b;
            color: #94a3b8;
            border-bottom-color: #334155;
        }

        .report-table tbody td {
            padding: 0.75rem 1rem;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        .dark .report-table tbody td {
            border-bottom-color: #1e293b;
            color: #cbd5e1;
        }

        .report-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .dark .report-table tbody tr:hover td {
            background-color: #1e293b;
        }

        .report-table tbody tr.totals-row td {
            background: #f1f5f9;
            font-weight: 800;
            border-top: 2px solid #e2e8f0;
            color: #1e293b;
        }

        .dark .report-table tbody tr.totals-row td {
            background: #1e293b;
            border-top-color: #334155;
            color: #f1f5f9;
        }

        .badge-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.125rem 0.5rem;
            border-radius: 999px;
            font-size: 0.6875rem;
            font-weight: 700;
        }

        .chart-container-v2 {
            background: #ffffff;
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            margin-top: 1.5rem;
        }

        .dark .chart-container-v2 {
            background: #1e293b;
            border-color: #334155;
        }
    </style>

    <!-- Filtros Panel -->
    <div class="filter-panel">
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <span class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider mr-2">Periodo:</span>
            <button wire:click="$set('filterMode', 'day')" class="btn-mode {{ $filterMode === 'day' ? 'active' : '' }}">Día</button>
            <button wire:click="$set('filterMode', 'week')" class="btn-mode {{ $filterMode === 'week' ? 'active' : '' }}">Semana</button>
            <button wire:click="$set('filterMode', 'month')" class="btn-mode {{ $filterMode === 'month' ? 'active' : '' }}">Mes</button>
            <button wire:click="$set('filterMode', 'range')" class="btn-mode {{ $filterMode === 'range' ? 'active' : '' }}">Rango</button>
        </div>

        <div class="custom-kpi-filter-grid">
            @if($filterMode === 'day')
                <div class="custom-col-span-2-desktop">
                    <label class="filter-label">Seleccione Día</label>
                    <input type="date" wire:model.live="selectedDay" class="filter-input" />
                </div>
            @elseif($filterMode === 'week')
                <div class="custom-col-span-2-desktop">
                    <label class="filter-label">Seleccione Semana</label>
                    <select wire:model.live="selectedWeek" class="filter-input select-premium" style="height: 2.375rem; font-size: 0.875rem;">
                        @foreach($this->getWeeksList() as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($filterMode === 'month')
                <div class="custom-col-span-2-desktop">
                    <label class="filter-label">Seleccione Mes</label>
                    <input type="month" wire:model.live="selectedMonth" class="filter-input" />
                </div>
            @elseif($filterMode === 'range')
                <div>
                    <label class="filter-label">Fecha Desde</label>
                    <input type="date" wire:model.live="dateFrom" class="filter-input" />
                </div>
                <div>
                    <label class="filter-label">Fecha Hasta</label>
                    <input type="date" wire:model.live="dateTo" class="filter-input" />
                </div>
            @endif

            <div class="custom-actions-container">
                <button type="button" onclick="window.location.reload()" class="btn-primary" title="Recargar página y actualizar todos los datos">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Actualizar
                </button>
                <button type="button" wire:click="resetFilters" class="btn-clear" title="Restablecer filtros">
                    Restablecer
                </button>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
            Período: <strong class="text-blue-600 dark:text-blue-400">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong> al <strong class="text-blue-600 dark:text-blue-400">{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong>
            <span class="text-gray-300 dark:text-gray-600">|</span>
            <strong class="text-gray-700 dark:text-gray-300">{{ $totalContracts }} contratos chárter</strong> registrados
        </div>
    </div>

    <!-- KPIs grid -->
    <div class="kpi-grid">
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #f59e0b;"></div>
            <div class="kpi-label">Contratos Chárter</div>
            <div class="kpi-value text-amber-600 dark:text-amber-400">{{ number_format($totalContracts) }}</div>
            <div class="kpi-desc">Total contratos registrados</div>
        </div>

        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #22c55e;"></div>
            <div class="kpi-label">Ingresos Totales</div>
            <div class="kpi-value text-emerald-600 dark:text-emerald-400">Bs. {{ number_format($totalIncome, 2) }}</div>
            <div class="kpi-desc">Monto total de contratos</div>
        </div>

        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #ef4444;"></div>
            <div class="kpi-label">Gastos de Operación</div>
            <div class="kpi-value text-red-600 dark:text-red-400">Bs. {{ number_format($totalExpenses, 2) }}</div>
            <div class="kpi-desc">Combustible y Tasas/Servicios</div>
        </div>

        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #10b981;"></div>
            <div class="kpi-label">Rentabilidad Chárter</div>
            <div class="kpi-value {{ $totalNetProfit >= 0 ? 'text-emerald-600' : 'text-red-600' }}">Bs. {{ number_format($totalNetProfit, 2) }}</div>
            <div class="kpi-desc">Margen: {{ number_format($globalMargin, 1) }}%</div>
        </div>
    </div>

    <!-- Highlight Cards -->
    <div class="highlight-grid">
        <div class="highlight-card">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Rentabilidad Neta</span>
                <span
                    class="badge-pill {{ $totalNetProfit >= 0 ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400' }}">
                    {{ $totalNetProfit >= 0 ? '▲' : '▼' }} {{ number_format(abs($globalMargin), 1) }}% margen
                </span>
            </div>
            <div class="text-2xl font-extrabold {{ $totalNetProfit >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
                Bs. {{ number_format($totalNetProfit, 2) }}
            </div>
            <div class="text-xs mt-1 text-gray-500">Ingresos de contratos − Gastos operativos</div>
        </div>

        <div class="highlight-card">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Distribución de Gastos</span>
                <span class="badge-pill bg-gray-500/20 text-gray-300">Costos</span>
            </div>
            <div class="text-base font-semibold text-white">
                Combustible: <span class="text-red-400 font-mono">Bs. {{ number_format($totalFuelCost, 2) }}</span>
            </div>
            <div class="text-xs mt-1 text-gray-400">
                Servicios/Tasas: <span class="text-amber-400 font-mono">Bs.
                    {{ number_format($totalServiceCost, 2) }}</span>
            </div>
        </div>
    </div>

    <!-- Detalle de Contratos (Ingresos) -->
    <div class="table-container-v2 mb-6">
        <div class="table-header flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold">📋 Contratos Registrados (Ingresos)</h3>
                <p class="text-xs mt-0.5 text-gray-400">Ingresos registrados por Tesorería</p>
            </div>
            <span class="badge-pill bg-white/10 text-white text-xs">{{ count($contractsData) }} contratos</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>N° Contrato</th>
                        <th>Fecha Contrato</th>
                        <th>Cliente / Empresa</th>
                        <th>Monto Contrato (Bs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contractsData as $c)
                        <tr>
                            <td>
                                <a href="{{ url('/admin/contratos-charter/contrato-charters/' . $c['id'] . '/edit') }}"
                                    class="font-bold text-amber-600 hover:underline">
                                    {{ $c['numero_contrato'] }}
                                </a>
                            </td>
                            <td>{{ $c['fecha_contrato'] }}</td>
                            <td>{{ $c['cliente'] }}</td>
                            <td class="font-mono font-semibold text-emerald-600">{{ number_format($c['monto_total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-10 text-gray-400">
                                No se encontraron contratos chárter para el período seleccionado.
                            </td>
                        </tr>
                    @endforelse

                    @if(count($contractsData) > 0)
                        <tr class="totals-row">
                            <td>TOTALES</td>
                            <td>—</td>
                            <td>—</td>
                            <td class="font-mono text-emerald-700">{{ number_format($totalIncome, 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- Detalle de Vuelos Chárter (Egresos) -->
    <div class="table-container-v2">
        <div class="table-header flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold">✈️ Detalle de Vuelos Operados (Egresos)</h3>
                <p class="text-xs mt-0.5 text-gray-400">Consumo de combustible y tasas/servicios por vuelo</p>
            </div>
            <span class="badge-pill bg-white/10 text-white text-xs">{{ count($flightsData) }} vuelos</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>N° Vuelo</th>
                        <th>Fecha</th>
                        <th>Ruta Comercial</th>
                        <th>Combustible (Bs.)</th>
                        <th>Servicios (Bs.)</th>
                        <th>Total Gastos (Bs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($flightsData as $f)
                        <tr>
                            <td>
                                <a href="{{ url('/admin/vuelos/' . $f['id'] . '/edit') }}"
                                    class="font-bold text-amber-600 hover:underline">
                                    {{ $f['numero_vuelo'] }}
                                </a>
                            </td>
                            <td>{{ $f['fecha_operacion'] }}</td>
                            <td>{{ $f['ruta_label'] }}</td>
                            <td class="font-mono text-red-500">{{ number_format($f['fuel_cost'], 2) }}</td>
                            <td class="font-mono text-amber-500">{{ number_format($f['service_cost'], 2) }}</td>
                            <td class="font-mono font-semibold text-red-600">{{ number_format($f['total_expense'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-gray-400">
                                No se encontraron vuelos chárter para el período seleccionado.
                            </td>
                        </tr>
                    @endforelse

                    @if(count($flightsData) > 0)
                        <tr class="totals-row">
                            <td>TOTALES</td>
                            <td>—</td>
                            <td>—</td>
                            <td class="font-mono text-red-600">{{ number_format($totalFuelCost, 2) }}</td>
                            <td class="font-mono text-amber-600">{{ number_format($totalServiceCost, 2) }}</td>
                            <td class="font-mono text-red-700">{{ number_format($totalExpenses, 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

</x-filament-panels::page>
