<x-filament-panels::page>
    @php
        $gtColors = ['#3b82f6', '#10b981', '#f59e0b', '#6366f1', '#f43f5e', '#a855f7', '#14b8a6', '#ec4899'];
        $paxColors = ['#14b8a6', '#f43f5e', '#3b82f6', '#f59e0b', '#7c3aed', '#0d9488', '#ea580c', '#e11d48', '#0891b2', '#65a30d', '#c026d3', '#4f46e5'];
    @endphp
    <!-- Cargar librería de gráficos al inicio -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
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

        /* KPI mini cards */
        .mini-kpi-container {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        @media (min-width: 640px) {
            .mini-kpi-container {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .mini-kpi-container {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .mini-card {
            background-color: white;
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .dark .mini-card {
            background-color: #1e293b;
            border-color: #334155;
            box-shadow: none;
        }
        .mini-card.amber { border-left: 4px solid #f59e0b; }
        .mini-card.blue { border-left: 4px solid #3b82f6; }
        .mini-card.green { border-left: 4px solid #10b981; }
        .mini-card svg {
            width: 2rem !important;
            height: 2rem !important;
            flex-shrink: 0;
        }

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
            font-size: 0.875rem;
        }
        .report-table th {
            background-color: #1e293b;
            color: white;
            font-weight: bold;
            padding: 0.75rem 1rem;
            text-align: center;
            border-bottom: 2px solid #334155;
        }
        .dark .report-table th {
            background-color: #020617;
            border-bottom-color: #1e293b;
        }
        .report-table td {
            padding: 0.75rem 1rem;
            text-align: center;
            border-bottom: 1px solid #e5e7eb;
            color: #374151;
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
                grid-template-columns: repeat(3, 1fr);
            }

            .custom-col-span-2-desktop {
                grid-column: span 1;
            }

            .custom-actions-container {
                grid-column: span 3;
            }
        }
    </style>

    <!-- Panel de Filtros -->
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

            <div>
                <label class="filter-label">Tipo de Vuelo</label>
                <select wire:model.live="selectedFlightType" class="filter-input select-premium" style="height: 2.375rem; font-size: 0.875rem;">
                    <option value="all">Comercial + Especiales</option>
                    <option value="comercial">Solo Comercial</option>
                    <option value="especial">Solo Especial</option>
                </select>
            </div>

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
            @if($selectedFlightType !== 'all')
                <span class="text-gray-300 dark:text-gray-600">|</span>
                Filtro tipo: <strong class="text-blue-600 dark:text-blue-400">{{ $selectedFlightType === 'comercial' ? 'Solo Comercial' : 'Solo Especial' }}</strong>
            @endif
        </div>
    </div>

    <!-- Mini KPIs -->
    <div class="mini-kpi-container">
        <div class="mini-card amber">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Pasajeros Totales</span>
                <span class="text-3xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalPax) }} pax</span>
            </div>
            <span class="text-amber-500">
                <svg fill="currentColor" viewBox="0 0 24 24">
                    <path fill-rule="evenodd" d="M8.25 6.75a3.75 3.75 0 117.5 0 3.75 3.75 0 01-7.5 0zM15.75 9.75a3 3 0 116 0 3 3 0 01-6 0zM2.25 20.25a8.25 8.25 0 0116.5 0H2.25zM19.5 20.25c0-2.46-1.07-4.66-2.76-6.17a6.74 6.74 0 015.01 6.17h-2.25z" clip-rule="evenodd" />
                </svg>
            </span>
        </div>

        <div class="mini-card blue">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Operaciones Realizadas</span>
                <span class="text-3xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalVuelos) }} vuelos</span>
            </div>
            <span class="text-blue-500">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
            </span>
        </div>

        <div class="mini-card green">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Factor Ocupacional Promedio</span>
                <span class="text-3xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalOccupancy, 1) }}%</span>
            </div>
            <span class="text-emerald-500">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>
    </div>

    <!-- Gráficos Estadísticos -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
        <!-- Gráfico Afluencia -->
        <div x-data="{
            init() {
                let chartInstance = null;
                const initChart = () => {
                    const canvas = document.getElementById('chartAfluencia');
                    if (!canvas) return;
                    const existingChart = Chart.getChart(canvas);
                    if (existingChart) {
                        existingChart.destroy();
                    }
                    const ctx = canvas.getContext('2d');
                    chartInstance = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: @js($chartLabels),
                            datasets: [
                                {
                                    label: 'PAX Totales',
                                    data: @js($chartTotalPax),
                                    backgroundColor: '#f59e0b',
                                    borderRadius: 4,
                                    yAxisID: 'y'
                                },
                                {
                                    label: 'Factor Ocupacional (%)',
                                    data: @js($chartFactorOcupacion),
                                    backgroundColor: '#3b82f6',
                                    borderRadius: 4,
                                    yAxisID: 'y1'
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                intersect: false,
                                mode: 'index'
                            },
                            plugins: {
                                legend: {
                                    position: 'top',
                                    labels: { color: document.documentElement.classList.contains('dark') ? '#cbd5e1' : '#4b5563' }
                                },
                                tooltip: {
                                    enabled: true,
                                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                    titleColor: '#ffffff',
                                    bodyColor: '#cbd5e1',
                                    borderColor: '#4b5563',
                                    borderWidth: 1,
                                    padding: 12,
                                    cornerRadius: 8,
                                    callbacks: {
                                        label: function(context) {
                                            let label = context.dataset.label || '';
                                            if (label) {
                                                label += ': ';
                                            }
                                            if (context.parsed.y !== null) {
                                                if (context.datasetIndex === 1) {
                                                    label += context.parsed.y + '%';
                                                } else {
                                                    label += context.parsed.y + ' pax';
                                                }
                                            }
                                            return label;
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: { ticks: { color: document.documentElement.classList.contains('dark') ? '#9ca3af' : '#4b5563' }, grid: { color: document.documentElement.classList.contains('dark') ? '#334155' : '#e5e7eb' } },
                                y: {
                                    type: 'linear',
                                    display: true,
                                    position: 'left',
                                    title: { display: true, text: 'PAX Totales', color: '#f59e0b' },
                                    ticks: { color: document.documentElement.classList.contains('dark') ? '#9ca3af' : '#4b5563' },
                                    grid: { color: document.documentElement.classList.contains('dark') ? '#334155' : '#e5e7eb' }
                                },
                                y1: {
                                    type: 'linear',
                                    display: true,
                                    position: 'right',
                                    title: { display: true, text: 'Factor Ocupacional (%)', color: '#3b82f6' },
                                    grid: { drawOnChartArea: false },
                                    ticks: { 
                                        color: document.documentElement.classList.contains('dark') ? '#9ca3af' : '#4b5563',
                                        callback: function(value) { return value + '%'; }
                                    }
                                }
                            }
                        }
                    });
                };

                if (window.Chart) { initChart(); } else { const i = setInterval(() => { if (window.Chart) { clearInterval(i); initChart(); } }, 50); }

                window.addEventListener('update-trafico-charts', (e) => {
                    const data = e.detail;
                    if (chartInstance) {
                        chartInstance.data.labels = data.labels;
                        chartInstance.data.datasets[0].data = data.totalPax;
                        chartInstance.data.datasets[1].data = data.factorOcupacion;
                        chartInstance.update();
                    }
                });
            }
        }" wire:ignore class="lg:col-span-2 bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Índice de Afluencia de Pasajeros por Ruta</h3>
            <div class="relative" style="height: 320px;" wire:ignore>
                <canvas id="chartAfluencia"></canvas>
            </div>
        </div>

        <!-- Gráfico Grupo Tarifario -->
        <div x-data="{
            init() {
                let chartInstance = null;
                const initChart = () => {
                    const canvas = document.getElementById('chartTarifas');
                    if (!canvas) return;
                    const existingChart = Chart.getChart(canvas);
                    if (existingChart) {
                        existingChart.destroy();
                    }
                    const ctx = canvas.getContext('2d');
                    chartInstance = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: @js($chartGtLabels),
                            datasets: [
                                {
                                    label: 'Pasajes Vendidos',
                                    data: @js($chartGtQuantities),
                                    backgroundColor: @js($gtColors),
                                    borderWidth: 1,
                                    hoverOffset: 4
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                animateRotate: true,
                                animateScale: true
                            },
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { color: document.documentElement.classList.contains('dark') ? '#cbd5e1' : '#4b5563' }
                                },
                                tooltip: {
                                    enabled: true,
                                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                    titleColor: '#ffffff',
                                    bodyColor: '#cbd5e1',
                                    borderColor: '#4b5563',
                                    borderWidth: 1,
                                    padding: 12,
                                    cornerRadius: 8
                                }
                            }
                        }
                    });
                };

                if (window.Chart) { initChart(); } else { const i = setInterval(() => { if (window.Chart) { clearInterval(i); initChart(); } }, 50); }

                window.addEventListener('update-trafico-charts', (e) => {
                    const data = e.detail;
                    if (chartInstance) {
                        chartInstance.data.labels = data.gtLabels;
                        chartInstance.data.datasets[0].data = data.gtQuantities;
                        chartInstance.update();
                    }
                });
            }
        }" wire:ignore class="lg:col-span-1 bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Ventas por Grupo Tarifario</h3>
            <div class="relative" style="height: 320px;" wire:ignore>
                <canvas id="chartTarifas"></canvas>
            </div>
        </div>

        <!-- Gráfico Categorías de Pasajero -->
        <div x-data="{
            init() {
                let chartInstance = null;
                const initChart = () => {
                    const canvas = document.getElementById('chartPasajerosCat');
                    if (!canvas) return;
                    const existingChart = Chart.getChart(canvas);
                    if (existingChart) {
                        existingChart.destroy();
                    }
                    const ctx = canvas.getContext('2d');
                    chartInstance = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: @js($chartPaxCatLabels),
                            datasets: [
                                {
                                    label: 'Pasajeros por Categoría',
                                    data: @js($chartPaxCatQuantities),
                                    backgroundColor: @js($paxColors),
                                    borderWidth: 1,
                                    hoverOffset: 4
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                animateRotate: true,
                                animateScale: true
                            },
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { color: document.documentElement.classList.contains('dark') ? '#cbd5e1' : '#4b5563' }
                                },
                                tooltip: {
                                    enabled: true,
                                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                    titleColor: '#ffffff',
                                    bodyColor: '#cbd5e1',
                                    borderColor: '#4b5563',
                                    borderWidth: 1,
                                    padding: 12,
                                    cornerRadius: 8
                                }
                            }
                        }
                    });
                };

                if (window.Chart) { initChart(); } else { const i = setInterval(() => { if (window.Chart) { clearInterval(i); initChart(); } }, 50); }

                window.addEventListener('update-trafico-charts', (e) => {
                    const data = e.detail;
                    if (chartInstance) {
                        chartInstance.data.labels = data.paxCatLabels;
                        chartInstance.data.datasets[0].data = data.paxCatQuantities;
                        chartInstance.update();
                    }
                });
            }
        }" wire:ignore class="lg:col-span-1 bg-white dark:bg-gray-800 p-6 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Tráfico por Categoría de Pasajero</h3>
            <div class="relative" style="height: 320px;" wire:ignore>
                <canvas id="chartPasajerosCat"></canvas>
            </div>
        </div>
    </div>

    <!-- Tablas de Desglose de Datos -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Tabla Tráfico por Ruta -->
        <div class="table-container lg:col-span-2">
            <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Desglose de Tráfico por Ruta</h3>
            </div>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Ruta</th>
                        <th>Vuelos</th>
                        <th>PAX Totales</th>
                        <th>Factor Ocupacional</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($routesData as $r)
                        <tr>
                            <td class="font-bold text-gray-900 dark:text-white">{{ $r['ruta_label'] }}</td>
                            <td class="font-semibold">{{ $r['flights_count'] }}</td>
                            <td class="font-semibold text-amber-600 dark:text-amber-400">{{ number_format($r['total_pax']) }} pax</td>
                            <td class="font-semibold text-blue-600 dark:text-blue-400">{{ number_format($r['factor_ocupacion'], 1) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-6 text-gray-500 dark:text-gray-400">No se encontraron vuelos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tabla Grupo Tarifario -->
        <div class="table-container lg:col-span-1">
            <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Detalle de Ventas por Grupo Tarifario</h3>
            </div>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Grupo Tarifario</th>
                        <th>Pasajes Vendidos</th>
                        <th>Participación %</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($grupoTarifarioDistribucion as $gt)
                        <tr>
                            <td class="font-bold text-gray-900 dark:text-white">
                                <div class="flex items-center justify-center gap-2">
                                    <span class="w-3 h-3 rounded-full shrink-0 shadow-sm border border-white dark:border-gray-800" style="background-color: {{ $gtColors[$loop->index % count($gtColors)] }}"></span>
                                    <span>{{ $gt['nombre'] }}</span>
                                </div>
                            </td>
                            <td class="font-semibold text-blue-600 dark:text-blue-400">{{ number_format($gt['cantidad']) }} pasajes</td>
                            <td>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ $gt['porcentaje'] }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-6 text-gray-500 dark:text-gray-400">No se encontraron ventas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tabla Categorías de Pasajero -->
        <div class="table-container lg:col-span-1">
            <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Tráfico por Categoría</h3>
            </div>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th>Pasajeros</th>
                        <th>Participación %</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tipoPasajeroDistribucion as $tp)
                        <tr>
                            <td class="font-bold text-gray-900 dark:text-white">
                                <div class="flex items-center justify-center gap-2">
                                    <span class="w-3.5 h-3.5 rounded-full shrink-0 shadow-sm border border-white dark:border-gray-800" style="background-color: {{ $paxColors[$loop->index % count($paxColors)] }}"></span>
                                    <span>{{ $tp['nombre'] }}</span>
                                </div>
                            </td>
                            <td class="font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($tp['cantidad']) }} pax</td>
                            <td>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400">
                                    {{ $tp['porcentaje'] }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-6 text-gray-500 dark:text-gray-400">No se encontraron datos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</x-filament-panels::page>
