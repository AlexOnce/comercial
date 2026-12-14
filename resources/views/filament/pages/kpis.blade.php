<x-filament-panels::page>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* ============================================= */
        /*  FILTROS                                      */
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

        .dark .btn-clear:hover {
            background-color: #334155;
            color: #e2e8f0;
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
        }

        /* ============================================= */
        /*  TARJETAS KPI                                 */
        /* ============================================= */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (min-width: 640px) {
            .kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .kpi-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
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

        .dark .kpi-card-v2:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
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

        .dark .kpi-card-v2 .kpi-label {
            color: #64748b;
        }

        .kpi-card-v2 .kpi-value {
            font-size: 1.5rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 0.25rem;
        }

        @media (max-width: 640px) {
            .kpi-card-v2 .kpi-value {
                font-size: 1.125rem;
            }
        }

        .kpi-card-v2 .kpi-desc {
            font-size: 0.6875rem;
            color: #94a3b8;
        }

        .dark .kpi-card-v2 .kpi-desc {
            color: #64748b;
        }

        /* Highlight cards row */
        .highlight-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (min-width: 768px) {
            .highlight-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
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

        /* ============================================= */
        /*  TABLA                                        */
        /* ============================================= */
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
            font-variant-numeric: tabular-nums;
        }

        .dark .report-table tbody td {
            border-bottom-color: #1e293b;
            color: #cbd5e1;
        }

        .report-table tbody tr {
            transition: background-color 0.15s ease;
        }

        .report-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .dark .report-table tbody tr:hover td {
            background-color: #1e293b;
        }

        .report-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Totals row */
        .report-table tbody tr.totals-row td {
            background: #f1f5f9;
            font-weight: 800;
            border-top: 2px solid #e2e8f0;
            border-bottom: none;
            color: #1e293b;
        }

        .dark .report-table tbody tr.totals-row td {
            background: #1e293b;
            border-top-color: #334155;
            color: #f1f5f9;
        }

        /* ============================================= */
        /*  GRÁFICO                                      */
        /* ============================================= */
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

        /* Barras de progreso */
        .progress-bar-container {
            width: 100%;
            height: 6px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
        }

        .dark .progress-bar-container {
            background: #334155;
        }

        .progress-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.5s ease;
        }

        /* Badge pill */
        .badge-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.125rem 0.5rem;
            border-radius: 999px;
            font-size: 0.6875rem;
            font-weight: 700;
        }

        /* SVG icons */
        .kpi-card-v2 svg,
        .btn-clear svg {
            width: 1.25rem !important;
            height: 1.25rem !important;
            flex-shrink: 0;
        }

        /* ============================================= */
        /*  GRID DE FILTROS PERSONALIZADO (NO TAILWIND) */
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
                grid-template-columns: repeat(5, 1fr);
            }
            .custom-col-span-2-desktop {
                grid-column: span 2;
            }
            .custom-actions-container {
                grid-column: span 5;
            }
        }
    </style>

    <!-- ========================================== -->
    <!--  PANEL DE FILTROS                          -->
    <!-- ========================================== -->
    <div class="filter-panel">
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <span
                class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider mr-2">Periodo:</span>
            <button wire:click="$set('filterMode', 'day')"
                class="btn-mode {{ $filterMode === 'day' ? 'active' : '' }}">Dia</button>
            <button wire:click="$set('filterMode', 'week')"
                class="btn-mode {{ $filterMode === 'week' ? 'active' : '' }}">Semana</button>
            <button wire:click="$set('filterMode', 'month')"
                class="btn-mode {{ $filterMode === 'month' ? 'active' : '' }}">Mes</button>
            <button wire:click="$set('filterMode', 'range')"
                class="btn-mode {{ $filterMode === 'range' ? 'active' : '' }}">Rango</button>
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
                    <select wire:model.live="selectedWeek" class="filter-input select-premium"
                        style="height: 2.375rem; font-size: 0.875rem;">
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

            <!-- Filtro por Ruta -->
            <div>
                <label class="filter-label">Ruta Comercial</label>
                <select wire:model.live="selectedRouteId" class="filter-input select-premium"
                    style="height: 2.375rem; font-size: 0.875rem;">
                    <option value="">Todas las rutas</option>
                    @foreach(\App\Models\Ruta::orderBy('sort_order')->get() as $ruta)
                        <option value="{{ $ruta->id }}">{{ $ruta->ruta_completa }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filtro por Horario (Hora Despegue) -->
            <div>
                <label class="filter-label">Horario Despegue</label>
                <select wire:model.live="selectedSchedule" class="filter-input select-premium"
                    style="height: 2.375rem; font-size: 0.875rem;">
                    <option value="">Todos los horarios</option>
                    <option value="morning">Mañana (06:00 - 11:59)</option>
                    <option value="afternoon">Tarde (12:00 - 17:59)</option>
                    <option value="evening">Noche (18:00 - 23:59)</option>
                    <option value="night">Madrugada (00:00 - 05:59)</option>
                </select>
            </div>

            <!-- Filtro por Tipo de Vuelo -->
            <div>
                <label class="filter-label">Tipo de Vuelo</label>
                <select wire:model.live="selectedFlightType" class="filter-input select-premium"
                    style="height: 2.375rem; font-size: 0.875rem;">
                    <option value="all">Comercial + Especiales</option>
                    <option value="comercial">Solo Comercial</option>
                    <option value="especial">Solo Especial</option>
                </select>
            </div>

            <!-- Botones de Acción -->
            <div class="custom-actions-container">
                <button type="button" onclick="window.location.reload()" class="btn-primary"
                    title="Recargar página y actualizar todos los datos">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                        </path>
                    </svg>
                    Actualizar
                </button>
                <button type="button" wire:click="resetFilters" class="btn-clear" title="Limpiar todos los filtros">
                    Restablecer
                </button>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
            Período: <strong
                class="text-blue-600 dark:text-blue-400">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong>
            al <strong
                class="text-blue-600 dark:text-blue-400">{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong>
            <span class="text-gray-300 dark:text-gray-600">|</span>
            <strong class="text-gray-700 dark:text-gray-300">{{ $totalFlights }} vuelos</strong> registrados
            @if(!empty($selectedRouteId))
                <span class="text-gray-300 dark:text-gray-600">|</span>
                Ruta: <strong
                    class="text-blue-600 dark:text-blue-400">{{ \App\Models\Ruta::find($selectedRouteId)?->ruta_completa }}</strong>
            @endif
            @if(!empty($selectedFlightType) && $selectedFlightType !== 'all')
                <span class="text-gray-300 dark:text-gray-600">|</span>
                Tipo: <strong class="text-blue-600 dark:text-blue-400">
                    {{ $selectedFlightType === 'comercial' ? 'Comercial' : 'Especial' }}
                </strong>
            @endif
            @if(!empty($selectedSchedule))
                <span class="text-gray-300 dark:text-gray-600">|</span>
                Horario: <strong class="text-blue-600 dark:text-blue-400">
                    @if($selectedSchedule === 'morning') Mañana (06:00-11:59)
                    @elseif($selectedSchedule === 'afternoon') Tarde (12:00-17:59)
                    @elseif($selectedSchedule === 'evening') Noche (18:00-23:59)
                    @elseif($selectedSchedule === 'night') Madrugada (00:00-05:59)
                    @endif
                </strong>
            @endif
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TARJETAS KPI PRINCIPALES                  -->
    <!-- ========================================== -->
    <div class="kpi-grid">
        <!-- Total Vuelos -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #6366f1;"></div>
            <div class="kpi-label">Total Vuelos</div>
            <div class="kpi-value text-indigo-600 dark:text-indigo-400">{{ number_format($totalFlights) }}</div>
            <div class="kpi-desc">Operaciones en el período</div>
        </div>

        <!-- PAX Transportados -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #f59e0b;"></div>
            <div class="kpi-label">Pasajeros (PAX)</div>
            <div class="kpi-value text-amber-600 dark:text-amber-400">{{ number_format($totalPax) }}</div>
            <div class="kpi-desc">Promedio: {{ $avgPaxPerFlight }} PAX/vuelo ({{ $totalOccupancy }}% Ocupación)</div>
        </div>

        <!-- Carga Facturada -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #3b82f6;"></div>
            <div class="kpi-label">Carga Facturada</div>
            <div class="kpi-value text-blue-600 dark:text-blue-400">Bs. {{ number_format($totalCargoIncome, 2) }}</div>
            <div class="kpi-desc">Peso Total: {{ number_format($totalCargoPeso, 2) }} Kg</div>
        </div>

        <!-- Ingresos -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #22c55e;"></div>
            <div class="kpi-label">Ingresos Totales</div>
            <div class="kpi-value text-emerald-600 dark:text-emerald-400">Bs. {{ number_format($totalIncome, 2) }}</div>
            <div class="kpi-desc">Pasajes: Bs. {{ number_format($totalPassengerIncome, 2) }}</div>
        </div>

        <!-- Gastos Totales -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #ef4444;"></div>
            <div class="kpi-label">Gastos Totales</div>
            <div class="kpi-value text-red-600 dark:text-red-400">Bs. {{ number_format($totalExpenses, 2) }}</div>
            <div class="kpi-desc">Costo total de combustible</div>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TARJETAS HIGHLIGHT                        -->
    <!-- ========================================== -->
    <div class="highlight-grid">
        <!-- Rentabilidad Neta -->
        <div class="highlight-card">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider" style="color: #94a3b8;">Rentabilidad
                    Neta</span>
                <span
                    class="badge-pill {{ $totalNetProfit >= 0 ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400' }}">
                    {{ $totalNetProfit >= 0 ? '▲' : '▼' }} {{ number_format(abs($globalMargin), 1) }}%
                </span>
            </div>
            <div class="text-2xl font-extrabold {{ $totalNetProfit >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
                Bs. {{ number_format($totalNetProfit, 2) }}
            </div>
            <div class="text-xs mt-1" style="color: #64748b;">Ingresos totales − Costo de combustible</div>
        </div>

        <!-- Mejor Ruta -->
        <div class="highlight-card">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider" style="color: #94a3b8;">Ruta Más
                    Rentable</span>
                <span class="badge-pill bg-blue-500/20 text-blue-400">🏆 Top</span>
            </div>
            <div class="text-lg font-extrabold text-white truncate">{{ $bestRoute }}</div>
            <div class="text-xs mt-1" style="color: #64748b;">
                Utilidad: <span class="{{ $bestRouteProfit >= 0 ? 'text-emerald-400' : 'text-red-400' }} font-bold">Bs.
                    {{ number_format($bestRouteProfit, 2) }}</span>
            </div>
        </div>

        <!-- Mayor Ingreso -->
        <div class="highlight-card">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider" style="color: #94a3b8;">Mayor Ingreso</span>
                <span class="badge-pill bg-amber-500/20 text-amber-400">💰 Top</span>
            </div>
            <div class="text-lg font-extrabold text-white truncate">{{ $topRevenueRoute }}</div>
            <div class="text-xs mt-1" style="color: #64748b;">
                Ingresos: <span class="text-emerald-400 font-bold">Bs. {{ number_format($topRevenueAmount, 2) }}</span>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TABLA DETALLADA POR RUTA                  -->
    <!-- ========================================== -->
    <div class="table-container-v2">
        <div class="table-header flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold">📋 Desglose Detallado por Ruta</h3>
                <p class="text-xs mt-0.5" style="color: #94a3b8;">Análisis completo de ingresos, gastos y rentabilidad
                </p>
            </div>
            <span class="badge-pill bg-white/10 text-white text-xs">{{ count($routesData) }} rutas</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="text-align: left; padding-left: 1.25rem;">Ruta</th>
                        <th>Vuelos</th>
                        <th>PAX</th>
                        <th>Ocupación (%)</th>
                        <th>Carga (Kg)</th>
                        <th>Ingresos PAX (Bs.)</th>
                        <th>Ingresos Carga (Bs.)</th>
                        <th>Ingresos Totales (Bs.)</th>
                        <th>Combustible (Bs.)</th>
                        <th>Total Gastos (Bs.)</th>
                        <th>Rentabilidad (Bs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($routesData as $r)
                        <tr>
                            <td style="text-align: left; padding-left: 1.25rem;">
                                <span class="font-bold text-gray-900 dark:text-white">{{ $r['ruta_label'] }}</span>
                            </td>
                            <td>
                                <span
                                    class="badge-pill bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400">{{ $r['flights_count'] }}</span>
                            </td>
                            <td class="font-semibold text-amber-600 dark:text-amber-400">
                                {{ number_format($r['total_pax']) }}
                            </td>
                            <td class="font-semibold text-sky-600 dark:text-sky-400">
                                {{ number_format($r['factor_ocupacion'], 1) }}%
                            </td>
                            <td class="font-semibold text-blue-600 dark:text-blue-400">
                                {{ number_format($r['cargo_peso'], 2) }}
                            </td>
                            <td class="font-mono text-emerald-600 dark:text-emerald-400">
                                {{ number_format($r['revenue'], 2) }}
                            </td>
                            <td class="font-mono text-blue-600 dark:text-blue-400">
                                {{ number_format($r['cargo_revenue'], 2) }}
                            </td>
                            <td class="font-mono font-semibold text-emerald-600 dark:text-emerald-400">
                                {{ number_format($r['total_revenue'], 2) }}
                            </td>
                            <td class="font-mono text-red-500 dark:text-red-400">{{ number_format($r['fuel_cost'], 2) }}
                            </td>
                            <td class="font-mono font-semibold text-red-600 dark:text-red-400">
                                {{ number_format($r['total_expense'], 2) }}
                            </td>
                            <td
                                class="font-mono font-bold {{ $r['net_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $r['net_profit'] >= 0 ? '+' : '' }}{{ number_format($r['net_profit'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-10 text-gray-400 dark:text-gray-500">
                                No se encontraron vuelos ni datos de carga para el período seleccionado.
                            </td>
                        </tr>
                    @endforelse

                    @if(count($routesData) > 0)
                        <tr class="totals-row">
                            <td style="text-align: left; padding-left: 1.25rem;">TOTALES</td>
                            <td>{{ $totalFlights }}</td>
                            <td>{{ number_format($totalPax) }}</td>
                            <td class="font-semibold text-sky-700 dark:text-sky-400">
                                {{ number_format($totalOccupancy, 1) }}%</td>
                            <td class="text-blue-600 dark:text-blue-400">{{ number_format($totalCargoPeso, 2) }}</td>
                            <td class="font-mono text-emerald-700 dark:text-emerald-400">
                                {{ number_format($totalPassengerIncome, 2) }}
                            </td>
                            <td class="font-mono text-blue-700 dark:text-blue-400">
                                {{ number_format($totalCargoIncome, 2) }}
                            </td>
                            <td class="font-mono text-emerald-700 dark:text-emerald-400">
                                {{ number_format($totalIncome, 2) }}
                            </td>
                            <td class="font-mono text-red-600 dark:text-red-400">{{ number_format($totalFuelCost, 2) }}</td>
                            <td class="font-mono text-red-700 dark:text-red-400">{{ number_format($totalExpenses, 2) }}</td>
                            <td
                                class="font-mono {{ $totalNetProfit >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400' }}">
                                {{ $totalNetProfit >= 0 ? '+' : '' }}{{ number_format($totalNetProfit, 2) }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  GRÁFICOS                                  -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 mt-6">
        <!-- Gráfico de Barras: Ingresos vs Gastos -->
        <div x-data="{
            init() {
                let chartInstance = null;
                const doInit = () => {
                    const canvas = document.getElementById('kpiBarChart');
                    if (!canvas) return;
                    const existingChart = Chart.getChart(canvas);
                    if (existingChart) {
                        existingChart.destroy();
                    }
                    const ctx = canvas.getContext('2d');
                    const isDark = document.documentElement.classList.contains('dark');
                    chartInstance = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: @js($chartLabels),
                            datasets: [
                                {
                                    label: 'Ingresos Totales (Bs.)',
                                    data: @js($chartRevenues),
                                    backgroundColor: '#22c55e',
                                    borderRadius: 6,
                                    yAxisID: 'y'
                                },
                                {
                                    label: 'Costo Combustible (Bs.)',
                                    data: @js($chartFuelCosts),
                                    backgroundColor: '#ef4444',
                                    borderRadius: 6,
                                    yAxisID: 'y'
                                },
                                {
                                    label: 'Carga Transportada (Kg)',
                                    data: @js($chartCargoWeights),
                                    backgroundColor: '#3b82f6',
                                    borderRadius: 6,
                                    yAxisID: 'y1'
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { intersect: false, mode: 'index' },
                            plugins: {
                                legend: { position: 'top', labels: { color: isDark ? '#cbd5e1' : '#475569', usePointStyle: true, pointStyle: 'rectRounded', padding: 16, font: { size: 11, weight: '600' } } },
                                tooltip: {
                                    backgroundColor: isDark ? '#1e293b' : '#ffffff',
                                    titleColor: isDark ? '#f1f5f9' : '#1e293b',
                                    bodyColor: isDark ? '#cbd5e1' : '#475569',
                                    borderColor: isDark ? '#334155' : '#e2e8f0',
                                    borderWidth: 1,
                                    cornerRadius: 8,
                                    padding: 12,
                                    callbacks: {
                                        label: function(ctx) {
                                            if (ctx.dataset.yAxisID === 'y1') {
                                                return ctx.dataset.label + ': ' + ctx.parsed.y.toLocaleString('es-BO', {minimumFractionDigits: 2}) + ' Kg';
                                            } else {
                                                return ctx.dataset.label + ': Bs. ' + ctx.parsed.y.toLocaleString('es-BO', {minimumFractionDigits: 2});
                                            }
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 } }, grid: { display: false } },
                                y: { 
                                    type: 'linear',
                                    display: true,
                                    position: 'left',
                                    ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => 'Bs. ' + v.toLocaleString(), font: { size: 10 } }, 
                                    grid: { color: isDark ? '#1e293b' : '#f1f5f9' } 
                                },
                                y1: {
                                    type: 'linear',
                                    display: true,
                                    position: 'right',
                                    ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => v.toLocaleString() + ' Kg', font: { size: 10 } },
                                    grid: { drawOnChartArea: false }
                                }
                            }
                        }
                    });
                };
                if (window.Chart) { doInit(); } else { const i = setInterval(() => { if (window.Chart) { clearInterval(i); doInit(); } }, 50); }

                window.addEventListener('update-kpi-charts', (e) => {
                    const data = e.detail;
                    if (chartInstance) {
                        chartInstance.data.labels = data.labels;
                        chartInstance.data.datasets[0].data = data.revenues;
                        chartInstance.data.datasets[1].data = data.fuelCosts;
                        if (chartInstance.data.datasets[2]) {
                            chartInstance.data.datasets[2].data = data.cargoWeights;
                        }
                        chartInstance.update();
                    }
                });
            }
        }" wire:ignore class="chart-container-v2">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                Ingresos vs Gastos por Ruta
            </h3>
            <div style="height: 320px;" wire:ignore>
                <canvas id="kpiBarChart"></canvas>
            </div>
        </div>

        <!-- Gráfico de Barras: Rentabilidad -->
        <div x-data="{
            init() {
                let chartInstance = null;
                const doInit = () => {
                    const canvas = document.getElementById('kpiProfitChart');
                    if (!canvas) return;
                    const existingChart = Chart.getChart(canvas);
                    if (existingChart) {
                        existingChart.destroy();
                    }
                    const ctx = canvas.getContext('2d');
                    const isDark = document.documentElement.classList.contains('dark');
                    const profits = @js($chartProfits);
                    const bgColors = profits.map(v => v >= 0 ? 'rgba(34, 197, 94, 0.75)' : 'rgba(239, 68, 68, 0.75)');
                    const borderColors = profits.map(v => v >= 0 ? '#16a34a' : '#dc2626');
                    chartInstance = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: @js($chartLabels),
                            datasets: [{
                                label: 'Rentabilidad Neta (Bs.)',
                                data: profits,
                                backgroundColor: bgColors,
                                borderColor: borderColors,
                                borderWidth: 1,
                                borderRadius: 6,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: isDark ? '#1e293b' : '#ffffff',
                                    titleColor: isDark ? '#f1f5f9' : '#1e293b',
                                    bodyColor: isDark ? '#cbd5e1' : '#475569',
                                    borderColor: isDark ? '#334155' : '#e2e8f0',
                                    borderWidth: 1,
                                    cornerRadius: 8,
                                    padding: 12,
                                    callbacks: {
                                        label: function(ctx) {
                                            return 'Rentabilidad: Bs. ' + ctx.parsed.x.toLocaleString('es-BO', {minimumFractionDigits: 2});
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10, weight: '600' } }, grid: { display: false } },
                                x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => 'Bs. ' + v.toLocaleString(), font: { size: 10 } }, grid: { color: isDark ? '#1e293b' : '#f1f5f9' } }
                            }
                        }
                    });
                };
                if (window.Chart) { doInit(); } else { const i = setInterval(() => { if (window.Chart) { clearInterval(i); doInit(); } }, 50); }

                window.addEventListener('update-kpi-charts', (e) => {
                    const data = e.detail;
                    if (chartInstance) {
                        chartInstance.data.labels = data.labels;
                        const profits = data.profits;
                        chartInstance.data.datasets[0].data = profits;
                        chartInstance.data.datasets[0].backgroundColor = profits.map(v => v >= 0 ? 'rgba(34, 197, 94, 0.75)' : 'rgba(239, 68, 68, 0.75)');
                        chartInstance.data.datasets[0].borderColor = profits.map(v => v >= 0 ? '#16a34a' : '#dc2626');
                        chartInstance.update();
                    }
                });
            }
        }" wire:ignore class="chart-container-v2">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                Rentabilidad Neta por Ruta
            </h3>
            <div style="height: 320px;" wire:ignore>
                <canvas id="kpiProfitChart"></canvas>
            </div>
        </div>

        <!-- Gráfico de Barras: Factor Ocupacional -->
        <div x-data="{
            init() {
                let chartInstance = null;
                const doInit = () => {
                    const canvas = document.getElementById('kpiOccupancyChart');
                    if (!canvas) return;
                    const existingChart = Chart.getChart(canvas);
                    if (existingChart) {
                        existingChart.destroy();
                    }
                    const ctx = canvas.getContext('2d');
                    const isDark = document.documentElement.classList.contains('dark');
                    const occupancies = @js($chartOccupancies);
                    const bgColors = occupancies.map(v => v >= 70 ? 'rgba(34, 197, 94, 0.75)' : (v >= 50 ? 'rgba(245, 158, 11, 0.75)' : 'rgba(239, 68, 68, 0.75)'));
                    const borderColors = occupancies.map(v => v >= 70 ? '#16a34a' : (v >= 50 ? '#d97706' : '#dc2626'));
                    chartInstance = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: @js($chartLabels),
                            datasets: [{
                                label: 'Factor Ocupación (%)',
                                data: occupancies,
                                backgroundColor: bgColors,
                                borderColor: borderColors,
                                borderWidth: 1,
                                borderRadius: 6,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: isDark ? '#1e293b' : '#ffffff',
                                    titleColor: isDark ? '#f1f5f9' : '#1e293b',
                                    bodyColor: isDark ? '#cbd5e1' : '#475569',
                                    borderColor: isDark ? '#334155' : '#e2e8f0',
                                    borderWidth: 1,
                                    cornerRadius: 8,
                                    padding: 12,
                                    callbacks: {
                                        label: function(ctx) {
                                            return 'Ocupación: ' + ctx.parsed.y.toLocaleString('es-BO', {minimumFractionDigits: 1}) + '%';
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 } }, grid: { display: false } },
                                y: { 
                                    min: 0,
                                    max: 100,
                                    ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => v + '%', font: { size: 10 } }, 
                                    grid: { color: isDark ? '#1e293b' : '#f1f5f9' } 
                                }
                            }
                        }
                    });
                };
                if (window.Chart) { doInit(); } else { const i = setInterval(() => { if (window.Chart) { clearInterval(i); doInit(); } }, 50); }

                window.addEventListener('update-kpi-charts', (e) => {
                    const data = e.detail;
                    if (chartInstance) {
                        chartInstance.data.labels = data.labels;
                        const occupancies = data.occupancies || [];
                        chartInstance.data.datasets[0].data = occupancies;
                        chartInstance.data.datasets[0].backgroundColor = occupancies.map(v => v >= 70 ? 'rgba(34, 197, 94, 0.75)' : (v >= 50 ? 'rgba(245, 158, 11, 0.75)' : 'rgba(239, 68, 68, 0.75)'));
                        chartInstance.data.datasets[0].borderColor = occupancies.map(v => v >= 70 ? '#16a34a' : (v >= 50 ? '#d97706' : '#dc2626'));
                        chartInstance.update();
                    }
                });
            }
        }" wire:ignore class="chart-container-v2">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                Factor Ocupacional por Ruta (%)
            </h3>
            <div style="height: 320px;" wire:ignore>
                <canvas id="kpiOccupancyChart"></canvas>
            </div>
        </div>
    </div>

</x-filament-panels::page>