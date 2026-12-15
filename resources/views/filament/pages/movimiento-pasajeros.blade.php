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
        .btn-mode {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: 0.5rem;
            border: 1px solid #d1d5db;
            background-color: #ffffff;
            color: #374151;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
        }
        .dark .btn-mode {
            background-color: #0f172a;
            border-color: #4b5563;
            color: #d1d5db;
        }
        .btn-mode.active {
            background-color: #3b82f6;
            border-color: #3b82f6;
            color: #ffffff;
        }
        .dark .btn-mode.active {
            background-color: #3b82f6;
            border-color: #3b82f6;
            color: #ffffff;
        }
        .btn-mode:hover:not(.active) {
            background-color: #f9fafb;
        }
        .dark .btn-mode:hover:not(.active) {
            background-color: #1e293b;
        }

        .filter-input {
            width: 100%;
            border-radius: 0.375rem;
            border: 1px solid #d1d5db;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            background-color: #ffffff;
            color: #1f2937;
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
                grid-template-columns: repeat(4, minmax(0, 1fr));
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
        .mini-card.blue { border-left: 4px solid #3b82f6; }
        .mini-card.green { border-left: 4px solid #10b981; }
        .mini-card.amber { border-left: 4px solid #f59e0b; }
        .mini-card.violet { border-left: 4px solid #8b5cf6; }
        .mini-card svg {
            width: 2rem !important;
            height: 2rem !important;
            flex-shrink: 0;
        }

        /* Tabla de Movimiento */
        .table-container {
            max-height: 75vh;
            overflow: auto;
            position: relative;
            isolation: isolate;
            z-index: 1;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            border: 1px solid #e5e7eb;
        }
        .dark .table-container {
            border-color: #334155;
            box-shadow: none;
        }

        .matriz-tarifaria {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-family: sans-serif;
            background: white;
            font-size: 0.8125rem;
        }
        .matriz-tarifaria th, .matriz-tarifaria td {
            border: 1px solid #e5e7eb;
            padding: 6px 10px;
            text-align: center;
        }
        /* Separadores de grupos */
        .grupo-separator-left {
            border-left: 3px solid #4b5563 !important;
        }
        .dark .grupo-separator-left {
            border-left-color: #6b7280 !important;
        }

        .sticky-col {
            position: sticky;
            background: white;
            z-index: 10;
            border-right: 2px solid #e5e7eb !important;
        }
        .sticky-header {
            position: sticky;
            top: 0;
            z-index: 25;
        }
        .sticky-header-2 {
            position: sticky;
            top: 40px;
            z-index: 25;
        }
        .sticky-header-3 {
            position: sticky;
            top: 75px;
            z-index: 25;
        }

        /* Alturas estables para que no colapse el sticky */
        .matriz-tarifaria tr.sticky-header { height: 40px; }
        .matriz-tarifaria tr.sticky-header-2 { height: 35px; }
        .matriz-tarifaria tr.sticky-header-3 { height: 35px; }

        /* Cabeceras principales */
        .header-main {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            font-size: 0.875rem;
        }
        .dark .header-main {
            background-color: #020617;
        }

        /* Temas suaves para los grupos tarifarios */
        .grupo-gold {
            background-color: #92400e;
            color: #fef3c7;
            font-weight: bold;
            text-transform: uppercase;
        }
        .grupo-silver {
            background-color: #334155;
            color: #f1f5f9;
            font-weight: bold;
            text-transform: uppercase;
        }
        .grupo-copper {
            background-color: #7c2d12;
            color: #ffedd5;
            font-weight: bold;
            text-transform: uppercase;
        }
        .grupo-desc {
            background-color: #065f46;
            color: #d1fae5;
            font-weight: bold;
            text-transform: uppercase;
        }

        .dark .grupo-gold { background-color: #78350f; }
        .dark .grupo-silver { background-color: #1e293b; }
        .dark .grupo-copper { background-color: #6c220e; }
        .dark .grupo-desc { background-color: #064e3b; }

        /* Cabeceras secundarias y terciarias */
        .header-clase {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 800;
        }
        .dark .header-clase {
            background-color: #1e293b;
            color: #f1f5f9;
        }

        .header-tipo {
            background-color: #f1f5f9;
            color: #475569;
            font-size: 0.6875rem;
            font-weight: 700;
        }
        .dark .header-tipo {
            background-color: #0f172a;
            color: #94a3b8;
        }

        /* Columnas de datos */
        .col-vuelo {
            font-weight: bold;
            background-color: #f8fafc;
        }
        .dark .col-vuelo {
            background-color: #1e293b;
        }

        .pax-cell {
            font-family: monospace;
            font-size: 0.875rem;
        }

        .has-pax {
            color: #047857;
            font-weight: 700;
            background-color: #ecfdf5;
        }
        .dark .has-pax {
            color: #6ee7b7;
            background-color: rgba(6, 78, 59, 0.4);
        }

        .no-pax {
            color: #94a3b8;
        }
        .dark .no-pax {
            color: #475569;
        }

        .total-pax-cell {
            font-weight: bold;
            font-family: monospace;
            font-size: 0.8125rem;
            background-color: #f8fafc;
            color: #0f172a;
        }
        .dark .total-pax-cell {
            background-color: #1e293b;
            color: #ffffff;
        }

        .total-con-dua-cell {
            font-weight: bold;
            font-family: monospace;
            font-size: 0.8125rem;
            color: #0f766e;
            background-color: #f0fdfa;
            text-align: right !important;
        }
        .dark .total-con-dua-cell {
            color: #2dd4bf;
            background-color: rgba(13, 148, 136, 0.1);
        }

        .total-sin-dua-cell {
            font-weight: bold;
            font-family: monospace;
            font-size: 0.8125rem;
            color: #0891b2;
            background-color: #ecfeff;
            text-align: right !important;
        }
        .dark .total-sin-dua-cell {
            color: #22d3ee;
            background-color: rgba(6, 182, 212, 0.1);
        }

        .dark .matriz-tarifaria {
            background: #0f172a;
            color: #cbd5e1;
        }
        .dark .matriz-tarifaria th, .dark .matriz-tarifaria td {
            border-color: #334155;
        }
        .dark .sticky-col {
            background: #0f172a;
            border-right-color: #334155 !important;
        }
    </style>

    <!-- Panel de Filtros -->
    <div class="filter-panel">
        <div class="flex flex-wrap gap-2 mb-4">
            <button wire:click="$set('filterMode', 'day')" class="btn-mode {{ $filterMode === 'day' ? 'active' : '' }}">Por Día</button>
            <button wire:click="$set('filterMode', 'week')" class="btn-mode {{ $filterMode === 'week' ? 'active' : '' }}">Por Semana</button>
            <button wire:click="$set('filterMode', 'month')" class="btn-mode {{ $filterMode === 'month' ? 'active' : '' }}">Por Mes</button>
            <button wire:click="$set('filterMode', 'range')" class="btn-mode {{ $filterMode === 'range' ? 'active' : '' }}">Rango Personalizado</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            @if($filterMode === 'day')
                <div class="md:col-span-2">
                    <label class="filter-label">Seleccione Día</label>
                    <input type="date" wire:model.live="selectedDay" class="filter-input"/>
                </div>
            @elseif($filterMode === 'week')
                <div class="md:col-span-2">
                    <label class="filter-label">Seleccione Semana</label>
                    <select wire:model.live="selectedWeek" class="filter-input select-premium" style="height: 2.375rem; font-size: 0.875rem;">
                        @foreach($this->getWeeksList() as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($filterMode === 'month')
                <div class="md:col-span-2">
                    <label class="filter-label">Seleccione Mes</label>
                    <input type="month" wire:model.live="selectedMonth" class="filter-input"/>
                </div>
            @elseif($filterMode === 'range')
                <div>
                    <label class="filter-label">Fecha Desde</label>
                    <input type="date" wire:model.live="dateFrom" class="filter-input"/>
                </div>
                <div>
                    <label class="filter-label">Fecha Hasta</label>
                    <input type="date" wire:model.live="dateTo" class="filter-input"/>
                </div>
            @endif

            <div class="flex {{ $filterMode === 'range' ? 'md:col-span-2' : 'md:col-span-2' }} justify-end gap-3">
                <button type="button" onclick="window.location.reload()" class="btn-primary" title="Recargar página y actualizar todos los datos">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Actualizar
                </button>
                <button type="button" wire:click="resetFilters" class="btn-clear" title="Limpiar todos los filtros">
                    Restablecer
                </button>
            </div>
        </div>

        <div class="mt-3 text-xs text-gray-500 dark:text-gray-400 italic">
            Período analizado: <strong class="text-blue-600 dark:text-blue-400">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong> al <strong class="text-blue-600 dark:text-blue-400">{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong>
        </div>
    </div>
    <!-- Tabla de Matriz de Movimiento -->
    <div class="table-container">
        <table class="matriz-tarifaria">
            <thead>
                <tr class="header-main sticky-header">
                    <th colspan="3" class="sticky-col" style="top: 0; z-index: 30; min-width: 290px; width: 290px;">MOVIMIENTO DE PASAJEROS</th>
                    @foreach($grupos as $grupo)
                        @php 
                            $totalColsGrupo = 0;
                            foreach($grupo->clasesTarifarias as $clase) {
                                $totalColsGrupo += max(1, $clasesConfig[$clase->id]->count());
                            }
                            $grupoClass = match(true) {
                                str_contains(strtolower($grupo->nombre), 'gold')   => 'grupo-gold',
                                str_contains(strtolower($grupo->nombre), 'silver') => 'grupo-silver',
                                str_contains(strtolower($grupo->nombre), 'copper') => 'grupo-copper',
                                default => 'grupo-desc',
                            };
                        @endphp
                        <th colspan="{{ max(1, $totalColsGrupo) }}" 
                            class="{{ $grupoClass }} grupo-separator-left">{{ $grupo->nombre }}</th>
                    @endforeach
                    <th colspan="3" class="header-main grupo-separator-left" style="z-index: 20;">RESUMEN VUELO</th>
                </tr>
                <tr class="header-clase sticky-header-2">
                    <th colspan="3" class="sticky-col" style="top: 40px; z-index: 30; border-right: 2px solid #e5e7eb !important; min-width: 290px; width: 290px;">DATOS VUELO</th>
                    @foreach($grupos as $grupo)
                        @foreach($grupo->clasesTarifarias as $indexClase => $clase)
                            @php $colsClase = max(1, $clasesConfig[$clase->id]->count()); @endphp
                            <th colspan="{{ $colsClase }}" class="{{ $indexClase === 0 ? 'grupo-separator-left' : '' }}">{{ $clase->letra }}</th>
                        @endforeach
                    @endforeach
                    <th colspan="3" class="grupo-separator-left">VALORES TOTALES</th>
                </tr>
                <tr class="header-tipo sticky-header-3">
                    <th class="sticky-col" style="top: 75px; z-index: 30; left: 0; min-width: 80px; width: 80px;">NRO</th>
                    <th class="sticky-col" style="top: 75px; z-index: 30; left: 80px; min-width: 110px; width: 110px;">FECHA</th>
                    <th class="sticky-col" style="top: 75px; z-index: 30; left: 190px; color: #3b82f6; min-width: 100px; width: 100px;">RUTA</th>
                    @foreach($grupos as $grupo)
                        @foreach($grupo->clasesTarifarias as $indexClase => $clase)
                            @php $tiposAgrupados = $clasesConfig[$clase->id]; @endphp
                            @if($tiposAgrupados->count() > 0)
                                @foreach($tiposAgrupados as $codigo => $grupoTipos)
                                    <th class="{{ ($indexClase === 0 && $loop->first) ? 'grupo-separator-left' : '' }}">{{ $codigo }}</th>
                                @endforeach
                            @else
                                <th class="{{ $indexClase === 0 ? 'grupo-separator-left' : '' }}">-</th>
                            @endif
                        @endforeach
                    @endforeach
                    <th class="total-pax-cell grupo-separator-left" style="font-size: 10px;">TOTAL PAX</th>
                    <th style="font-size: 10px;" class="total-con-dua-cell">TOTAL CON DUA</th>
                    <th style="font-size: 10px;" class="total-sin-dua-cell">TOTAL SIN DUA</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vuelos as $vuelo)
                <tr>
                    <td class="col-vuelo sticky-col" style="left: 0; min-width: 80px; width: 80px;">{{ $vuelo->numero_vuelo }}</td>
                    <td class="sticky-col" style="left: 80px; font-size: 11px; min-width: 110px; width: 110px;">{{ $vuelo->fecha_operacion->format('d/m/Y') }}</td>
                    <td class="sticky-col font-semibold" style="left: 190px; font-size: 11px; color: #3b82f6; text-align: center; min-width: 100px; width: 100px;">
                        {{ $vuelo->ruta->origen }} - {{ $vuelo->ruta->destino }}
                    </td>
                    
                    @foreach($grupos as $grupo)
                        @foreach($grupo->clasesTarifarias as $indexClase => $clase)
                            @php $tiposAgrupados = $clasesConfig[$clase->id]; @endphp
                            @if($tiposAgrupados->count() > 0)
                                @foreach($tiposAgrupados as $codigo => $grupoTipos)
                                    @php 
                                        $paxCount = 0;
                                        foreach($grupoTipos as $tBusqueda) {
                                            $key = "{$vuelo->id}-{$clase->id}-{$tBusqueda->id}";
                                            if ($grupoDets = $detalles->get($key)) {
                                                $paxCount += $grupoDets->sum('cantidad');
                                            }
                                        }
                                    @endphp
                                    <td class="pax-cell {{ $paxCount > 0 ? 'has-pax' : 'no-pax' }} {{ ($indexClase === 0 && $loop->first) ? 'grupo-separator-left' : '' }}">
                                        {{ $paxCount > 0 ? $paxCount : '-' }}
                                    </td>
                                @endforeach
                            @else
                                <td class="no-pax {{ $indexClase === 0 ? 'grupo-separator-left' : '' }}">-</td>
                            @endif
                        @endforeach
                    @endforeach
                    
                    @php
                        $totalPax = 0;
                        $totalConDua = 0;
                        $totalSinDua = 0;
                        
                        foreach($vuelo->detalleVueloPasajeros as $det) {
                            $rutaTarifaId = $det->ruta_comercial_id ?? $vuelo->ruta_id;
                            $keyTarifa = "{$rutaTarifaId}-{$det->clase_tarifaria_id}-{$det->tipo_pasajero_id}";
                            $precioBoleto = $det->precio_unitario !== null
                                ? floatval($det->precio_unitario)
                                : ($tarifasMap[$keyTarifa] ?? 0);
                            $codigoTipo = $det->tipoPasajero ? trim(strtoupper($det->tipoPasajero->codigo)) : '';
                            $esInfante = ($codigoTipo === 'INF');
                            $precioSinDua = $precioBoleto;
                            $precioConDua = $esInfante ? $precioBoleto : ($precioBoleto + 15);
                            
                            $totalPax += $det->cantidad;
                            $totalConDua += $precioConDua * $det->cantidad;
                            $totalSinDua += $precioSinDua * $det->cantidad;
                        }
                    @endphp
                    <td class="total-pax-cell grupo-separator-left">
                        {{ $totalPax }}
                    </td>
                    <td class="total-con-dua-cell">
                        Bs. {{ number_format($totalConDua, 2) }}
                    </td>
                    <td class="total-sin-dua-cell">
                        Bs. {{ number_format($totalSinDua, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="100" class="text-center py-8 text-gray-500 dark:text-gray-400">
                        No se encontraron vuelos comerciales en el período analizado.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
