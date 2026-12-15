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
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (min-width: 640px) {
            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .kpi-card-v3 {
            position: relative;
            background: #ffffff;
            border-radius: 1rem;
            padding: 1.5rem;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .kpi-card-v3:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        }

        .dark .kpi-card-v3 {
            background: #1e293b;
            border-color: #334155;
        }

        .dark .kpi-card-v3:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .kpi-card-v3 .kpi-icon-bg {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            opacity: 0.1;
        }

        .kpi-card-v3 .kpi-label {
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.075em;
            color: #94a3b8;
            margin-bottom: 0.5rem;
        }

        .dark .kpi-card-v3 .kpi-label {
            color: #64748b;
        }

        .kpi-card-v3 .kpi-value {
            font-size: 1.875rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 0.25rem;
        }

        .kpi-card-v3 .kpi-desc {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
        }

        .dark .kpi-card-v3 .kpi-desc {
            color: #94a3b8;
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
            margin-bottom: 1.5rem;
        }

        .dark .table-container-v2 {
            background: #0f172a;
            border-color: #1e293b;
        }

        .table-header {
            padding: 1.25rem 1.5rem;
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
        /*  GRÁFICOS                                     */
        /* ============================================= */
        .chart-container-v3 {
            background: #ffffff;
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            margin-bottom: 1.5rem;
        }

        .dark .chart-container-v3 {
            background: #1e293b;
            border-color: #334155;
        }

        /* Barras de progreso */
        .progress-bar-container {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            display: inline-block;
        }

        .dark .progress-bar-container {
            background: #334155;
        }

        .progress-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.5s ease;
        }

        .progress-bar-fill.bg-emerald {
            background-color: #10b981 !important;
        }

        .progress-bar-fill.bg-amber {
            background-color: #f59e0b !important;
        }

        .progress-bar-fill.bg-red {
            background-color: #ef4444 !important;
        }

        .badge-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.125rem 0.5rem;
            border-radius: 999px;
            font-size: 0.6875rem;
            font-weight: 700;
        }

        .kpi-card-v3 svg,
        .btn-clear svg {
            width: 1.25rem !important;
            height: 1.25rem !important;
            flex-shrink: 0;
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
    </style>

    <!-- ========================================== -->
    <!--  PANEL DE FILTROS                          -->
    <!-- ========================================== -->
    <div class="filter-panel">
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <span
                class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider mr-2">Periodo:</span>
            <button wire:click="$set('filterMode', 'day')"
                class="btn-mode {{ $filterMode === 'day' ? 'active' : '' }}">Día</button>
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

            <!-- Botones de Acción -->
            <div class="custom-actions-container">
                <button type="button" onclick="window.location.reload()" class="btn-primary"
                    title="Recargar página y actualizar todos los datos">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                        </path>
                    </svg>
                    <span>Actualizar</span>
                </button>
                <button type="button" wire:click="resetFilters" class="btn-clear" title="Restablecer filtros">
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
            Vuelos en rango: <strong class="text-gray-700 dark:text-gray-300">{{ $totalFlights }} vuelos
                comerciales</strong>
            @if(!empty($selectedRouteId))
                <span class="text-gray-300 dark:text-gray-600">|</span>
                Ruta seleccionada: <strong
                    class="text-blue-600 dark:text-blue-400">{{ \App\Models\Ruta::find($selectedRouteId)?->ruta_completa }}</strong>
            @endif
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TARJETAS KPI PRINCIPALES                  -->
    <!-- ========================================== -->
    @php
        $occupancyColorClass = 'text-red-600 dark:text-red-400';
        $occupancyBadgeClass = 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400';
        $occupancyText = 'Bajo';
        if ($globalOccupancy >= 70) {
            $occupancyColorClass = 'text-emerald-600 dark:text-emerald-400';
            $occupancyBadgeClass = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400';
            $occupancyText = 'Óptimo';
        } elseif ($globalOccupancy >= 50) {
            $occupancyColorClass = 'text-amber-600 dark:text-amber-400';
            $occupancyBadgeClass = 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400';
            $occupancyText = 'Aceptable';
        }
    @endphp

    <div class="kpi-grid">
        <!-- Factor Ocupacional -->
        <div class="kpi-card-v3">
            <div class="kpi-icon-bg" style="background: #3b82f6;"></div>
            <div class="kpi-label">Factor Ocupacional Global</div>
            <div class="kpi-value {{ $occupancyColorClass }}">{{ $globalOccupancy }}%</div>
            <div class="flex items-center gap-2 mt-1">
                <span class="badge-pill {{ $occupancyBadgeClass }}">{{ $occupancyText }}</span>
                <span class="kpi-desc">Promedio comercial global</span>
            </div>
        </div>

        <!-- Total PAX a Bordo -->
        <div class="kpi-card-v3">
            <div class="kpi-icon-bg" style="background: #f59e0b;"></div>
            <div class="kpi-label">Pasajeros a Bordo</div>
            <div class="kpi-value text-amber-600 dark:text-amber-400">{{ number_format($totalPax) }} PAX</div>
            <div class="kpi-desc mt-1">
                @if(($totalTransito ?? 0) > 0)
                    Propios: {{ number_format($totalPropios) }} · Tránsito: {{ number_format($totalTransito) }}
                @else
                    Pasajeros en vuelos físicos
                @endif
            </div>
        </div>

        <!-- Capacidad Ocupada -->
        <div class="kpi-card-v3">
            <div class="kpi-icon-bg" style="background: #10b981;"></div>
            <div class="kpi-label">Capacidad Ofrecida</div>
            <div class="kpi-value text-emerald-600 dark:text-emerald-400">{{ number_format($totalCapacity) }} Asientos
            </div>
            <div class="kpi-desc mt-1">Basado en 70 asientos por vuelo</div>
        </div>

        <!-- Vuelos Operados -->
        <div class="kpi-card-v3">
            <div class="kpi-icon-bg" style="background: #6366f1;"></div>
            <div class="kpi-label">Vuelos Comerciales</div>
            <div class="kpi-value text-indigo-600 dark:text-indigo-400">{{ number_format($totalFlights) }} Vuelos</div>
            <div class="kpi-desc mt-1">Vuelos comerciales operados</div>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  GRÁFICOS DE ANÁLISIS                      -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Gráfico de Ocupación en el tiempo -->
        <div x-data="{
            init() {
                let chart = null;
                const render = () => {
                    const canvas = document.getElementById('occupancyTrendChart');
                    if (!canvas) return;
                    const exists = Chart.getChart(canvas);
                    if (exists) exists.destroy();
                    const isDark = document.documentElement.classList.contains('dark');
                    chart = new Chart(canvas.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: @js($chartTrendLabels),
                            datasets: [{
                                label: 'Factor Ocupación (%)',
                                data: @js($chartTrendValues),
                                borderColor: '#3b82f6',
                                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                tension: 0.3,
                                fill: true,
                                borderWidth: 3,
                                pointBackgroundColor: '#3b82f6',
                                pointBorderColor: '#ffffff',
                                pointHoverRadius: 6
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
                                    callbacks: { label: ctx => `Ocupación: ${ctx.parsed.y}%` }
                                }
                            },
                            scales: {
                                x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 } }, grid: { display: false } },
                                y: { min: 0, max: 100, ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => v + '%' }, grid: { color: isDark ? '#1e293b' : '#f1f5f9' } }
                            }
                        }
                    });
                };
                render();
                window.addEventListener('update-occupancy-charts', (e) => {
                    if (chart) {
                        chart.data.labels = e.detail.trendLabels;
                        chart.data.datasets[0].data = e.detail.trendValues;
                        chart.update();
                    }
                });
            }
        }" wire:ignore class="chart-container-v3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">📈 Tendencia del Factor Ocupacional (%)
            </h3>
            <div style="height: 280px;">
                <canvas id="occupancyTrendChart"></canvas>
            </div>
        </div>

        <!-- Gráfico de Ocupación por Ruta -->
        <div x-data="{
            init() {
                let chart = null;
                const render = () => {
                    const canvas = document.getElementById('occupancyRouteChart');
                    if (!canvas) return;
                    const exists = Chart.getChart(canvas);
                    if (exists) exists.destroy();
                    const isDark = document.documentElement.classList.contains('dark');
                    const values = @js($chartRouteValues);
                    const bgColors = values.map(v => v >= 70 ? 'rgba(34, 197, 94, 0.75)' : (v >= 50 ? 'rgba(245, 158, 11, 0.75)' : 'rgba(239, 68, 68, 0.75)'));
                    const borderColors = values.map(v => v >= 70 ? '#16a34a' : (v >= 50 ? '#d97706' : '#dc2626'));
                    chart = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: @js($chartRouteLabels),
                            datasets: [{
                                label: 'Ocupación (%)',
                                data: values,
                                backgroundColor: bgColors,
                                borderColor: borderColors,
                                borderWidth: 1,
                                borderRadius: 6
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
                                    callbacks: { label: ctx => `Ocupación: ${ctx.parsed.y}%` }
                                }
                            },
                            scales: {
                                x: { ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 } }, grid: { display: false } },
                                y: { min: 0, max: 100, ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => v + '%' }, grid: { color: isDark ? '#1e293b' : '#f1f5f9' } }
                            }
                        }
                    });
                };
                render();
                window.addEventListener('update-occupancy-charts', (e) => {
                    if (chart) {
                        chart.data.labels = e.detail.routeLabels;
                        const vals = e.detail.routeValues || [];
                        chart.data.datasets[0].data = vals;
                        chart.data.datasets[0].backgroundColor = vals.map(v => v >= 70 ? 'rgba(34, 197, 94, 0.75)' : (v >= 50 ? 'rgba(245, 158, 11, 0.75)' : 'rgba(239, 68, 68, 0.75)'));
                        chart.data.datasets[0].borderColor = vals.map(v => v >= 70 ? '#16a34a' : (v >= 50 ? '#d97706' : '#dc2626'));
                        chart.update();
                    }
                });
            }
        }" wire:ignore class="chart-container-v3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">📊 Factor Ocupacional por Ruta Comercial
                (%)</h3>
            <div style="height: 280px;">
                <canvas id="occupancyRouteChart"></canvas>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TABLAS DE ANÁLISIS POR HORARIOS           -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Tabla: Horarios con Mayor Ocupación -->
        <div class="table-container-v2">
            <div class="table-header" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
                <h3 class="text-base font-bold">🕒 Horarios con Mayor Ocupación (Vuelos Más Llenos)</h3>
                <p class="text-xs mt-0.5 text-blue-100">Horas de despegue con mayor porcentaje de ocupación promedio</p>
            </div>
            <div style="overflow-x: auto;">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Hora Despegue</th>
                            <th>Vuelos Operados</th>
                            <th>Pasajeros (PAX)</th>
                            <th style="width: 120px;">Progreso Ocupación</th>
                            <th>Factor Ocupación (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($hourlyLlenos as $h)
                            @php
                                $hColor = 'bg-red';
                                if ($h['factor_ocupacion'] >= 70) {
                                    $hColor = 'bg-emerald';
                                } elseif ($h['factor_ocupacion'] >= 50) {
                                    $hColor = 'bg-amber';
                                }
                            @endphp
                            <tr>
                                <td class="font-bold text-gray-900 dark:text-white">{{ $h['hora'] }}</td>
                                <td>
                                    <span
                                        class="badge-pill bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 font-semibold">{{ $h['flights_count'] }}</span>
                                </td>
                                <td class="font-semibold">{{ number_format($h['total_pax']) }}</td>
                                <td>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar-fill {{ $hColor }}"
                                            style="width: {{ min(100, $h['factor_ocupacion']) }}%"></div>
                                    </div>
                                </td>
                                <td class="font-bold text-emerald-600 dark:text-emerald-400">{{ $h['factor_ocupacion'] }}%
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-8 text-gray-400 dark:text-gray-500">
                                    No hay datos registrados en este período.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabla: Horarios con Menor Ocupación -->
        <div class="table-container-v2">
            <div class="table-header" style="background: linear-gradient(135deg, #7f1d1d 0%, #ef4444 100%);">
                <h3 class="text-base font-bold">🕒 Horarios con Menor Ocupación (Vuelos Más Vacíos)</h3>
                <p class="text-xs mt-0.5 text-red-100">Horas de despegue con menor porcentaje de ocupación promedio</p>
            </div>
            <div style="overflow-x: auto;">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Hora Despegue</th>
                            <th>Vuelos Operados</th>
                            <th>Pasajeros (PAX)</th>
                            <th style="width: 120px;">Progreso Ocupación</th>
                            <th>Factor Ocupación (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($hourlyVacios as $h)
                            @php
                                $hColor = 'bg-red';
                                if ($h['factor_ocupacion'] >= 70) {
                                    $hColor = 'bg-emerald';
                                } elseif ($h['factor_ocupacion'] >= 50) {
                                    $hColor = 'bg-amber';
                                }
                            @endphp
                            <tr>
                                <td class="font-bold text-gray-900 dark:text-white">{{ $h['hora'] }}</td>
                                <td>
                                    <span
                                        class="badge-pill bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 font-semibold">{{ $h['flights_count'] }}</span>
                                </td>
                                <td class="font-semibold">{{ number_format($h['total_pax']) }}</td>
                                <td>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar-fill {{ $hColor }}"
                                            style="width: {{ min(100, $h['factor_ocupacion']) }}%"></div>
                                    </div>
                                </td>
                                <td class="font-bold text-red-600 dark:text-red-400">{{ $h['factor_ocupacion'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-8 text-gray-400 dark:text-gray-500">
                                    No hay datos registrados en este período.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TABLAS DE DESGLOSE                        -->
    <!-- ========================================== -->
    <div class="table-container-v2">
        <div class="table-header">
            <h3 class="text-base font-bold">📋 Resumen de Ocupación por Ruta Comercial</h3>
            <p class="text-xs mt-0.5 text-slate-300">Desglose de pasajeros y factor de ocupación agrupados por ruta</p>
        </div>
        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="text-align: left; padding-left: 1.25rem;">Ruta</th>
                        <th>Vuelos Comerciales</th>
                        <th>Pasajeros (PAX)</th>
                        <th>Asientos Ofrecidos</th>
                        <th style="width: 200px;">Progreso de Ocupación</th>
                        <th>Factor Ocupación (%)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($routesData as $r)
                        @php
                            $progColor = 'bg-red';
                            if ($r['factor_ocupacion'] >= 70) {
                                $progColor = 'bg-emerald';
                            } elseif ($r['factor_ocupacion'] >= 50) {
                                $progColor = 'bg-amber';
                            }
                        @endphp
                        <tr>
                            <td style="text-align: left; padding-left: 1.25rem;">
                                <span class="font-bold text-gray-900 dark:text-white">{{ $r['ruta_label'] }}</span>
                            </td>
                            <td>
                                <span
                                    class="badge-pill bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400 font-semibold">{{ $r['flights_count'] }}</span>
                            </td>
                            <td class="font-semibold">{{ number_format($r['total_pax']) }}</td>
                            <td class="text-gray-500 dark:text-gray-400 font-semibold">{{ number_format($r['capacity']) }}
                            </td>
                            <td>
                                <div class="progress-bar-container">
                                    <div class="progress-bar-fill {{ $progColor }}"
                                        style="width: {{ min(100, $r['factor_ocupacion']) }}%"></div>
                                </div>
                            </td>
                            <td class="font-bold text-blue-600 dark:text-blue-400">{{ $r['factor_ocupacion'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-gray-400 dark:text-gray-500">
                                No se encontraron datos de ocupación para el período y ruta seleccionados.
                            </td>
                        </tr>
                    @endforelse

                    @if(count($routesData) > 0)
                        @php
                            $totalProgColor = 'bg-red';
                            if ($globalOccupancy >= 70) {
                                $totalProgColor = 'bg-emerald';
                            } elseif ($globalOccupancy >= 50) {
                                $totalProgColor = 'bg-amber';
                            }
                        @endphp
                        <tr class="totals-row">
                            <td style="text-align: left; padding-left: 1.25rem;">TOTALES</td>
                            <td>{{ $totalFlights }}</td>
                            <td>{{ number_format($totalPax) }}</td>
                            <td>{{ number_format($totalCapacity) }}</td>
                            <td>
                                <div class="progress-bar-container">
                                    <div class="progress-bar-fill {{ $totalProgColor }}"
                                        style="width: {{ min(100, $globalOccupancy) }}%"></div>
                                </div>
                            </td>
                            <td class="font-extrabold text-blue-600 dark:text-blue-400">{{ $globalOccupancy }}%</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="table-container-v2">
        <div class="table-header">
            <h3 class="text-base font-bold">✈️ Detalle Cronológico de Vuelos Comerciales</h3>
            <p class="text-xs mt-0.5 text-slate-300">Listado e indicadores de ocupación para cada vuelo operado en el
                rango seleccionado</p>
        </div>
        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>N° Vuelo</th>
                        <th>Fecha Operación</th>
                        <th>Hora Despegue</th>
                        <th style="text-align: left; padding-left: 1.25rem;">Tramo Físico</th>
                        <th style="text-align: left;">Pasajeros Propios</th>
                        <th>En Tránsito</th>
                        <th>Asientos Ocupados</th>
                        <th>Factor Ocupación (%)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vuelosDetalle as $vuelo)
                        @php
                            $rowOccColor = 'text-red-600 dark:text-red-400';
                            if ($vuelo['factor_ocupacion'] >= 70) {
                                $rowOccColor = 'text-emerald-600 dark:text-emerald-400';
                            } elseif ($vuelo['factor_ocupacion'] >= 50) {
                                $rowOccColor = 'text-amber-600 dark:text-amber-400';
                            }
                        @endphp
                        <tr>
                            <td class="font-bold text-gray-900 dark:text-white">{{ $vuelo['numero_vuelo'] }}</td>
                            <td class="font-medium">{{ $vuelo['fecha_operacion'] }}</td>
                            <td class="font-medium text-gray-500 dark:text-gray-400">{{ $vuelo['hora_despegue'] }}</td>
                            <td style="text-align: left; padding-left: 1.25rem;"
                                class="font-semibold text-blue-600 dark:text-blue-400">{{ $vuelo['ruta_label'] }}</td>
                            <td style="text-align: left;">
                                <span class="font-bold text-gray-900 dark:text-white">{{ $vuelo['propios'] }}</span>
                                @if(!empty($vuelo['desglose_txt']))
                                    <span
                                        class="block text-[11px] text-gray-500 dark:text-gray-400">({{ $vuelo['desglose_txt'] }})</span>
                                @endif
                            </td>
                            <td>
                                @if(($vuelo['transito'] ?? 0) > 0)
                                    <span class="font-bold text-amber-600 dark:text-amber-400">{{ $vuelo['transito'] }}</span>
                                    @if(!empty($vuelo['detalle_transito']))
                                        <span
                                            class="block text-[11px] text-gray-500 dark:text-gray-400">({{ $vuelo['detalle_transito'] }})</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="font-bold">
                                {{ $vuelo['total_pax'] }} / 70
                                @if(($vuelo['infantes'] ?? 0) > 0)
                                    <span class="block text-[11px] font-normal text-gray-500 dark:text-gray-400">+{{ $vuelo['infantes'] }} INF</span>
                                @endif
                            </td>
                            <td class="font-bold {{ $rowOccColor }}">{{ $vuelo['factor_ocupacion'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-gray-400 dark:text-gray-500">
                                No se registraron vuelos en este período.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>