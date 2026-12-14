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

        .kpi-card-v2 .kpi-desc {
            font-size: 0.6875rem;
            color: #94a3b8;
        }

        .dark .kpi-card-v2 .kpi-desc {
            color: #64748b;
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
            margin-top: 1.5rem;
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

        .badge-icao {
            display: inline-flex;
            align-items: center;
            padding: 0.125rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 700;
            border-radius: 9999px;
        }

        .badge-icao.origin {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .dark .badge-icao.origin {
            background-color: #1e3a8a;
            color: #eff6ff;
        }

        .badge-icao.dest {
            background-color: #dcfce7;
            color: #166534;
        }

        .dark .badge-icao.dest {
            background-color: #064e3b;
            color: #ecfdf5;
        }

        /* ============================================= */
        /*  GRÁFICOS                                      */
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

        /* Icons scale */
        .kpi-card-v2 svg,
        .btn-clear svg {
            width: 1.25rem !important;
            height: 1.25rem !important;
            flex-shrink: 0;
        }

        /* ============================================= */
        /*  GRID DE FILTROS PERSONALIZADO (NO TAILWIND) */
        /* ============================================= */
        .custom-filter-grid {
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
            .custom-filter-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .custom-actions-container {
                grid-column: span 2;
            }
        }

        @media (min-width: 1024px) {
            .custom-filter-grid {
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
            <span class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider mr-2">Periodo:</span>
            <button wire:click="$set('filterMode', 'day')"
                class="btn-mode {{ $filterMode === 'day' ? 'active' : '' }}">Dia</button>
            <button wire:click="$set('filterMode', 'week')"
                class="btn-mode {{ $filterMode === 'week' ? 'active' : '' }}">Semana</button>
            <button wire:click="$set('filterMode', 'month')"
                class="btn-mode {{ $filterMode === 'month' ? 'active' : '' }}">Mes</button>
            <button wire:click="$set('filterMode', 'range')"
                class="btn-mode {{ $filterMode === 'range' ? 'active' : '' }}">Rango</button>
        </div>

        <div class="custom-filter-grid">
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

            <!-- Filtro por N° Vuelo -->
            <div>
                <label class="filter-label">N° Vuelo</label>
                <input 
                    type="text" 
                    wire:model.live.debounce.300ms="flightNumber" 
                    placeholder="Buscar N° Vuelo..." 
                    class="filter-input"
                />
            </div>

            <!-- Filtro por Ruta -->
            <div>
                <label class="filter-label">Ruta Comercial</label>
                <select wire:model.live="rutaId" class="filter-input select-premium"
                    style="height: 2.375rem; font-size: 0.875rem;">
                    <option value="">Todas las rutas</option>
                    @foreach($rutas as $ruta)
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
            <strong class="text-gray-700 dark:text-gray-300">{{ $totalVuelos }} vuelos</strong> con recarga registrada
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TARJETAS KPI PRINCIPALES                  -->
    <!-- ========================================== -->
    <div class="kpi-grid">
        <!-- Vuelos Suministrados -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #6366f1;"></div>
            <div class="kpi-label">Vuelos Suministrados</div>
            <div class="kpi-value text-indigo-600 dark:text-indigo-400">{{ number_format($totalVuelos) }}</div>
            <div class="kpi-desc">Operaciones con recarga</div>
        </div>

        <!-- Total Litros -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #3b82f6;"></div>
            <div class="kpi-label">Total Litros Suministrados</div>
            <div class="kpi-value text-blue-600 dark:text-blue-400">{{ number_format($totalLitros, 2) }} Lts</div>
            <div class="kpi-desc">Volumen cargado en lts</div>
        </div>

        <!-- Promedio por Vuelo -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #0ea5e9;"></div>
            <div class="kpi-label">Promedio Consumo / Vuelo</div>
            <div class="kpi-value text-sky-600 dark:text-sky-400">{{ number_format($promedioLitrosVuelo, 2) }} Lts</div>
            <div class="kpi-desc">Consumo medio por operación</div>
        </div>

        <!-- Costo Total -->
        <div class="kpi-card-v2">
            <div class="kpi-icon-bg" style="background: #10b981;"></div>
            <div class="kpi-label">Costo Inversión Combustible</div>
            <div class="kpi-value text-emerald-600 dark:text-emerald-400">Bs. {{ number_format($totalCosto, 2) }}</div>
            <div class="kpi-desc">Total invertido en Bs.</div>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  GRÁFICOS                                  -->
    <!-- ========================================== -->
    <div x-data="{
        init() {
            let chartInstance = null;
            const doInit = () => {
                const canvas = document.getElementById('fuelChart');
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
                                label: 'Consumo (Litros)',
                                data: @js($chartLitros),
                                backgroundColor: '#3b82f6',
                                borderRadius: 6,
                                yAxisID: 'y'
                            },
                            {
                                label: 'Costo Inversión (Bs.)',
                                data: @js($chartCostos),
                                backgroundColor: '#10b981',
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
                            legend: { position: 'top', labels: { color: isDark ? '#cbd5e1' : '#475569', usePointStyle: true, padding: 16, font: { size: 11, weight: '600' } } },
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
                                        if (ctx.dataset.yAxisID === 'y') {
                                            return ctx.dataset.label + ': ' + ctx.parsed.y.toLocaleString('es-BO', {minimumFractionDigits: 2}) + ' Lts';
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
                                ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => v.toLocaleString() + ' Lts', font: { size: 10 } }, 
                                grid: { color: isDark ? '#1e293b' : '#f1f5f9' } 
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                ticks: { color: isDark ? '#94a3b8' : '#64748b', callback: v => 'Bs. ' + v.toLocaleString(), font: { size: 10 } },
                                grid: { drawOnChartArea: false }
                            }
                        }
                    }
                });
            };
            if (window.Chart) { doInit(); } else { const i = setInterval(() => { if (window.Chart) { clearInterval(i); doInit(); } }, 50); }

            window.addEventListener('update-combustible-charts', (e) => {
                const data = e.detail;
                if (chartInstance) {
                    chartInstance.data.labels = data.labels;
                    chartInstance.data.datasets[0].data = data.litros;
                    chartInstance.data.datasets[1].data = data.costos;
                    chartInstance.update();
                }
            });
        }
    }" wire:ignore class="chart-container-v2">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
            Consumo y Costo de Combustible por Ruta
        </h3>
        <div style="height: 320px;" wire:ignore>
            <canvas id="fuelChart"></canvas>
        </div>
    </div>

    <!-- ========================================== -->
    <!--  TABLA DETALLADA DE REGISTROS              -->
    <!-- ========================================== -->
    <div class="table-container-v2">
        <div class="table-header flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold">📋 Listado Detallado de Consumos</h3>
                <p class="text-xs mt-0.5" style="color: #94a3b8;">Desglose de cargas individuales y costos asociados</p>
            </div>
            <span class="badge-pill bg-white/10 text-white text-xs">{{ number_format($registros->total()) }} registros en total</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="min-width: 90px;">N° Vuelo</th>
                        <th style="min-width: 100px;">Fecha Operación</th>
                        <th style="min-width: 130px;">Ruta Comercial</th>
                        <th style="min-width: 110px;">Origen Recarga</th>
                        <th style="min-width: 110px;">Destino Recarga</th>
                        <th style="min-width: 120px;">Cantidad (Lts)</th>
                        <th style="min-width: 100px;">Precio / Lt</th>
                        <th style="min-width: 130px;">Costo Combustible</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registros as $reg)
                        <tr>
                            <td class="font-bold text-gray-900 dark:text-white">{{ $reg->vuelo?->numero_vuelo ?? '—' }}</td>
                            <td class="font-medium">{{ $reg->vuelo?->fecha_operacion?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-blue-600 dark:text-blue-400 font-semibold">
                                @if($reg->vuelo && $reg->vuelo->ruta)
                                    {{ $reg->vuelo->ruta->origen }} → {{ $reg->vuelo->ruta->destino }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="badge-icao origin">{{ $reg->combustible_origen }}</span>
                            </td>
                            <td>
                                <span class="badge-icao dest">{{ $reg->combustible_destino }}</span>
                            </td>
                            <td class="font-mono font-semibold">{{ number_format($reg->cantidad_suministrada_gls, 2) }} Lts</td>
                            <td class="font-mono">Bs. {{ number_format($reg->precio_por_litro, 2) }}</td>
                            <td class="font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                Bs. {{ number_format($reg->total_combustible, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-gray-400 dark:text-gray-500">
                                No se encontraron registros de combustible con los filtros aplicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Enlaces de Paginación -->
    <div>
        {{ $registros->links('filament.parts.pagination') }}
    </div>
</x-filament-panels::page>
