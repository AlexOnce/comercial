<x-filament-panels::page>
    <style>
        .filter-panel {
            background-color: #ffffff;
            border-radius: 0.75rem;
            padding: 1.15rem 1.25rem;
            border: 1px solid #e2e8f0;
            margin-bottom: 1.25rem;
        }
        .dark .filter-panel {
            background-color: #0f172a;
            border-color: #1e293b;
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
            border-radius: 0.4rem;
            border: 1px solid #cbd5e1;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            background-color: #ffffff;
            color: #0f172a;
            font-weight: 600;
        }
        .dark .filter-input {
            background-color: #020617;
            border-color: #334155;
            color: #f8fafc;
        }
        .filter-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: #475569;
            margin-bottom: 0.25rem;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .dark .filter-label { color: #94a3b8; }

        .btn-clear {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.4rem 0.85rem;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 0.4rem;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            color: #334155;
            cursor: pointer;
            gap: 0.4rem;
        }
        .btn-clear:hover { background-color: #f1f5f9; }
        .dark .btn-clear {
            background-color: #1e293b;
            border-color: #334155;
            color: #e2e8f0;
        }
        .dark .btn-clear:hover { background-color: #334155; }

        .table-container {
            max-height: 78vh;
            overflow: auto;
            position: relative;
            isolation: isolate;
            z-index: 1;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .dark .table-container {
            background: #0f172a;
            border-color: #1e293b;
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
            padding: 7px 10px;
            text-align: center;
        }
        .dark .matriz-servicios th, .dark .matriz-servicios td {
            border-color: #1e293b;
        }

        .header-main {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.05em;
        }
        .dark .header-main {
            background-color: #020617;
            color: #f1f5f9;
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
            color: #0f172a;
            border-right: 2px solid #cbd5e1 !important;
        }
        .dark .sticky-col {
            background: #0f172a;
            color: #e2e8f0;
            border-right-color: #334155 !important;
        }
        .header-main.sticky-col {
            z-index: 20;
            background-color: #1e3a8a !important;
            color: #ffffff !important;
            border-right: 2px solid #172554 !important;
        }
        .dark .header-main.sticky-col {
            background-color: #020617 !important;
            border-right-color: #1e293b !important;
        }

        .categoria-row td {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 800;
            text-transform: uppercase;
            text-align: left !important;
            font-size: 11.5px;
            letter-spacing: 0.04em;
            padding: 8px 12px;
        }
        .dark .categoria-row td {
            background-color: #1e293b;
            color: #f8fafc;
        }

        .pax-cell {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
        }
        .has-pax {
            color: #1d4ed8;
            font-weight: 700;
            background-color: #eff6ff;
        }
        .dark .has-pax {
            color: #93c5fd;
            background-color: rgba(30, 58, 138, 0.28);
        }
        .no-pax {
            color: #94a3b8;
        }
        .dark .no-pax { color: #475569; }

        .total-cant-col {
            font-weight: 700;
            background-color: #dbeafe !important;
            color: #1e40af !important;
            border-left: 2px solid #cbd5e1 !important;
            border-right: 2px solid #cbd5e1 !important;
        }
        .dark .total-cant-col {
            background-color: rgba(30, 58, 138, 0.38) !important;
            color: #93c5fd !important;
            border-left-color: #334155 !important;
            border-right-color: #334155 !important;
        }

        .money-col {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            text-align: right !important;
            white-space: nowrap;
        }
        .currency-symbol {
            color: #94a3b8;
            font-weight: 500;
            margin-right: 3px;
        }

        .total-final-header {
            background-color: #172554 !important;
            color: #ffffff !important;
            border-left: 2px solid #cbd5e1 !important;
        }
        .dark .total-final-header {
            background-color: #0f172a !important;
            border-left-color: #334155 !important;
        }
        .total-final-cell {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 800;
            color: #1e3a8a;
            background-color: #f8fafc;
            vertical-align: middle !important;
            text-align: right !important;
            font-size: 12.5px;
            border-left: 2px solid #cbd5e1 !important;
            white-space: nowrap;
        }
        .dark .total-final-cell {
            color: #93c5fd;
            background-color: rgba(30, 58, 138, 0.18);
            border-left-color: #334155 !important;
        }

        .total-row td {
            background-color: #f1f5f9;
            font-weight: 800;
            border-top: 2px solid #94a3b8 !important;
            color: #0f172a;
        }
        .dark .total-row td {
            background-color: #020617;
            border-top-color: #475569 !important;
            color: #f8fafc;
        }

        .day-link {
            color: inherit;
            text-decoration: none;
            display: block;
        }
        .day-link:hover { text-decoration: underline; }

        .legacy-banner {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 0.75rem;
            padding: 0.9rem 1.15rem;
            margin-bottom: 1rem;
            font-size: 0.84rem;
        }
        .dark .legacy-banner {
            background: rgba(120, 53, 15, 0.25);
            border-color: #92400e;
            color: #fcd34d;
        }

        .sat-kpi-strip {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        @media (min-width: 768px) {
            .sat-kpi-strip {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .sat-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.65rem;
            padding: 0.8rem 1rem;
        }
        .dark .sat-kpi-card {
            background: #0f172a;
            border-color: #1e293b;
        }
        .sat-kpi-card.is-total {
            background: #eff6ff;
            border-color: #bfdbfe;
        }
        .dark .sat-kpi-card.is-total {
            background: rgba(30, 58, 138, 0.28);
            border-color: #1d4ed8;
        }
        .sat-kpi-label {
            display: block;
            font-size: 0.69rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 0.2rem;
        }
        .dark .sat-kpi-label { color: #94a3b8; }
        .sat-kpi-value {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
        }
        .dark .sat-kpi-value { color: #f8fafc; }
        .sat-kpi-card.is-total .sat-kpi-value { color: #1d4ed8; }
        .dark .sat-kpi-card.is-total .sat-kpi-value { color: #93c5fd; }
    </style>

    @php
        $meses = [
            '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
            '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
            '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre',
        ];
        $fmtQty = function (float $v): string {
            if ($v <= 0) return '-';
            return $v == (int) $v ? number_format($v, 0, '.', ',') : rtrim(rtrim(number_format($v, 2, '.', ','), '0'), '.');
        };
        $fmtRate = function (float $v): string {
            $s = rtrim(rtrim(number_format($v, 4, '.', ','), '0'), '.');
            if (!str_contains($s, '.')) return number_format($v, 2, '.', ',');
            return strlen(explode('.', $s)[1]) === 1 ? $s . '0' : $s;
        };
    @endphp

    <!-- Panel de Filtros -->
    <div class="filter-panel">
        <div class="filter-grid">
            <div>
                <label class="filter-label">Año</label>
                <select wire:model.live="year" class="filter-input">
                    @foreach($yearsList as $yr)
                        <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="filter-label">Mes</label>
                <select wire:model.live="month" class="filter-input">
                    @foreach($meses as $mCode => $mName)
                        <option value="{{ $mCode }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>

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

        <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600 dark:text-slate-400">
            <div class="flex flex-wrap items-center gap-3">
                <span>
                    Periodo: <strong class="text-blue-600 dark:text-blue-400">{{ $meses[$month] ?? $month }} {{ $year }}</strong>
                </span>
                @if($tcMin !== null)
                    <span class="opacity-40">|</span>
                    <span>
                        Días cargados: <strong class="text-slate-800 dark:text-slate-200">{{ count($diasConDatos) }}</strong>
                    </span>
                    <span class="opacity-40">|</span>
                    <span>
                        TC aplicado en el mes:
                        <strong class="font-mono text-amber-700 dark:text-amber-400">
                            {{ $tcMin == $tcMax ? 'Bs. ' . number_format($tcMin, 2) : 'Bs. ' . number_format($tcMin, 2) . ' – ' . number_format($tcMax, 2) }}
                        </strong>
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none font-semibold">
                    <input type="checkbox"
                           wire:model.live="soloConMovimiento"
                           class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500" />
                    <span>Solo servicios con movimiento</span>
                </label>

                <button type="button" wire:click="resetFilters" class="btn-clear">
                    Restablecer
                </button>
            </div>
        </div>
    </div>

    @if(!empty($diasConDatos))
        <!-- RESUMEN CONTABLE POR BLOQUES DE FACTURACIÓN NAABOL -->
        <div class="sat-kpi-strip">
            <div class="sat-kpi-card">
                <span class="sat-kpi-label">Plataforma (SAT + Aterrizajes + Royalty)</span>
                <span class="sat-kpi-value">Bs. {{ number_format($bloquesContables['plataforma'] ?? 0, 2) }}</span>
            </div>
            <div class="sat-kpi-card">
                <span class="sat-kpi-label">Servicio en Ruta Nacional</span>
                <span class="sat-kpi-value">Bs. {{ number_format($bloquesContables['ruta'] ?? 0, 2) }}</span>
            </div>
            <div class="sat-kpi-card">
                <span class="sat-kpi-label">Inspección de Carga</span>
                <span class="sat-kpi-value">Bs. {{ number_format($bloquesContables['carga'] ?? 0, 2) }}</span>
            </div>
            <div class="sat-kpi-card is-total">
                <span class="sat-kpi-label">Total General del Mes</span>
                <span class="sat-kpi-value">Bs. {{ number_format($bloquesContables['total'] ?? 0, 2) }}</span>
            </div>
        </div>

        <!-- REPORTE MATRIZ DIARIA (SUMA EXACTA DÍA A DÍA) -->
        <div class="table-container">
            @php
                $colspanTotal = 6 + count($diasConDatos);
                $granTotalUSD = 0.0;
                $granTotalBOB = 0.0;
            @endphp
            <table class="matriz-servicios">
                <thead>
                    <tr class="header-main sticky-header">
                        <th class="sticky-col header-main" style="min-width: 260px;">
                            SERVICIO SAT ({{ $regionalSeleccionada?->name ?? 'REGIONAL' }})
                        </th>
                        <th style="min-width: 115px;">TARIFA REGIONAL</th>
                        @foreach($diasConDatos as $dia)
                            @php
                                $tcDia = $tcDiarioPorDia[$dia] ?? 6.96;
                                $dayUrl = \App\Filament\Pages\RegistroServicios::getUrl() . '?regional=' . $regionalId . '&fecha=' . ($fechasPorDia[$dia] ?? '');
                            @endphp
                            <th style="min-width: 52px;" title="Abrir día {{ $dia }} en Registro Diario | TC: Bs. {{ number_format($tcDia, 4) }}">
                                <a href="{{ $dayUrl }}" class="day-link">
                                    <span>{{ $dia }}</span>
                                    <span class="block text-[9px] text-amber-300 font-mono font-normal">
                                        {{ number_format($tcDia, 2) }}
                                    </span>
                                </a>
                            </th>
                        @endforeach
                        <th style="min-width: 90px;" class="total-cant-col">TOTAL CANT.</th>
                        <th style="min-width: 115px;">IMPORTE USD ($)</th>
                        <th style="min-width: 130px;">IMPORTE BOB (Bs.)</th>
                        <th style="min-width: 135px;" class="total-final-header">TOTAL CATEGORÍA</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categorias as $cat)
                        @php
                            $totalCategoriaBOB = 0.0;
                            foreach ($cat->services as $s) {
                                $totalCategoriaBOB += ($totalesServicio[$s->id]['bob'] ?? 0.0);
                            }
                        @endphp
                        <tr class="categoria-row">
                            <td colspan="{{ $colspanTotal }}">{{ $cat->name }}</td>
                        </tr>

                        @foreach($cat->services as $index => $serv)
                            @php
                                $totRow = $totalesServicio[$serv->id] ?? ['cant' => 0.0, 'usd' => 0.0, 'bob' => 0.0];
                                $totalServicioCant = $totRow['cant'];
                                $importeUSD = $totRow['usd'];
                                $importeBOB = $totRow['bob'];
                                $granTotalUSD += $importeUSD;
                                $granTotalBOB += $importeBOB;

                                $displayPrice = $precioUsadoServicio[$serv->id] ?? $serv->regional_unit_price;
                                $displayCurr = $monedaUsadaServicio[$serv->id] ?? $serv->regional_currency;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="sticky-col" style="min-width: 260px;">
                                    {{ $serv->name }}
                                </td>

                                <td class="money-col text-slate-600 dark:text-slate-300">
                                    <span class="currency-symbol">{{ $displayCurr === 'USD' ? '$' : 'Bs.' }}</span>{{ $fmtRate(floatval($displayPrice)) }}
                                </td>

                                @foreach($diasConDatos as $dia)
                                    @php
                                        $qty = $matrizConsumosDiarios[$serv->id][$dia] ?? 0.0;
                                    @endphp
                                    <td class="pax-cell {{ $qty > 0 ? 'has-pax' : 'no-pax' }}">
                                        {{ $fmtQty($qty) }}
                                    </td>
                                @endforeach

                                <td class="pax-cell total-cant-col">
                                    {{ $fmtQty($totalServicioCant) }}
                                </td>

                                <td class="money-col text-emerald-700 dark:text-emerald-400">
                                    <span class="currency-symbol">$</span>{{ number_format($importeUSD, 2) }}
                                </td>

                                <td class="money-col text-blue-700 dark:text-blue-400">
                                    <span class="currency-symbol">Bs.</span>{{ number_format($importeBOB, 2) }}
                                </td>

                                @if($index === 0)
                                    <td rowspan="{{ $cat->services->count() }}" class="total-final-cell">
                                        <span class="currency-symbol">Bs.</span>{{ number_format($totalCategoriaBOB, 2) }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @endforeach

                    <!-- TOTAL GENERAL: suma exacta de Bs. día a día -->
                    <tr class="total-row">
                        <td class="sticky-col" style="min-width: 260px; font-weight: 800;">
                            TOTAL GENERAL (Bs. por día)
                        </td>
                        <td>—</td>
                        @foreach($diasConDatos as $dia)
                            <td class="money-col" style="font-size: 11px;">
                                {{ number_format($totalesDiaBob[$dia] ?? 0, 2) }}
                            </td>
                        @endforeach
                        <td class="total-cant-col">—</td>
                        <td class="money-col text-emerald-700 dark:text-emerald-400" style="font-size: 12.5px;">
                            <span class="currency-symbol">$</span>{{ number_format($granTotalUSD, 2) }}
                        </td>
                        <td class="money-col text-blue-700 dark:text-blue-400" style="font-size: 12.5px;">
                            <span class="currency-symbol">Bs.</span>{{ number_format($granTotalBOB, 2) }}
                        </td>
                        <td class="money-col text-blue-800 dark:text-blue-300" style="font-size: 13px; border-left: 2px solid #94a3b8 !important;">
                            <span class="currency-symbol">Bs.</span>{{ number_format($granTotalBOB, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @elseif($registroLegacyMensual)
        <!-- RESUMEN DE REGISTRO HISTÓRICO MENSUAL ANTERIOR -->
        <div class="legacy-banner">
            <strong>Registro histórico en formato mensual anterior:</strong>
            Este mes ({{ $meses[$month] ?? $month }} {{ $year }} &middot; {{ $regionalSeleccionada?->name }}) fue cargado previamente como consolidado mensual con TC Bs. {{ number_format(floatval($registroLegacyMensual->tipo_cambio), 2) }}.
            Los nuevos registros diarios aparecerán automáticamente en la matriz día a día.
        </div>

        <div class="table-container">
            @php
                $legacyBob = $registroLegacyMensual->detalles->sum('amount_bob');
                $legacyUsd = $registroLegacyMensual->detalles->sum('amount_usd');
            @endphp
            <table class="matriz-servicios">
                <thead>
                    <tr class="header-main">
                        <th style="text-align: left;">SERVICIO</th>
                        <th>TARIFA</th>
                        <th>CANTIDAD</th>
                        <th>IMPORTE USD ($)</th>
                        <th>IMPORTE BOB (Bs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($registroLegacyMensual->detalles as $det)
                        <tr>
                            <td style="text-align: left;" class="font-semibold text-slate-800 dark:text-slate-200">
                                {{ $det->service?->name ?? 'Servicio #' . $det->service_id }}
                            </td>
                            <td class="money-col">
                                <span class="currency-symbol">{{ $det->currency === 'USD' ? '$' : 'Bs.' }}</span>{{ $fmtRate(floatval($det->unit_price)) }}
                            </td>
                            <td class="pax-cell">{{ $fmtQty(floatval($det->quantity)) }}</td>
                            <td class="money-col text-emerald-700 dark:text-emerald-400">
                                <span class="currency-symbol">$</span>{{ number_format(floatval($det->amount_usd), 2) }}
                            </td>
                            <td class="money-col text-blue-700 dark:text-blue-400">
                                <span class="currency-symbol">Bs.</span>{{ number_format(floatval($det->amount_bob), 2) }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="3" style="text-align: left;">TOTAL HISTÓRICO DEL MES</td>
                        <td class="money-col text-emerald-700 dark:text-emerald-400">
                            <span class="currency-symbol">$</span>{{ number_format($legacyUsd, 2) }}
                        </td>
                        <td class="money-col text-blue-700 dark:text-blue-400">
                            <span class="currency-symbol">Bs.</span>{{ number_format($legacyBob, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        <div class="table-container p-10 text-center">
            <p class="text-sm font-semibold text-slate-600 dark:text-slate-300 mb-2">
                No existen registros diarios SAT para {{ $regionalSeleccionada?->name ?? 'esta regional' }} en {{ $meses[$month] ?? $month }} {{ $year }}.
            </p>
            <a href="{{ \App\Filament\Pages\RegistroServicios::getUrl() }}?regional={{ $regionalId }}&fecha={{ $year }}-{{ $month }}-01"
               class="text-sm font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                Ir a Registro Diario para cargar este mes
            </a>
        </div>
    @endif
</x-filament-panels::page>
