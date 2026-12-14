<x-filament-panels::page>
    <style>
        .rp-wrap svg {
            width: 15px !important;
            height: 15px !important;
            min-width: 15px !important;
            min-height: 15px !important;
            max-width: 15px !important;
            max-height: 15px !important;
            display: inline-block;
            vertical-align: middle;
        }

        .rp-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .dark .rp-card {
            background: #0f172a;
            border-color: #1e293b;
        }

        .rp-top-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 16px 18px;
            margin-bottom: 16px;
        }

        .rp-date-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .rp-btn-nav {
            height: 36px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #1e293b;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .rp-btn-nav {
            background: #1e293b;
            border-color: #334155;
            color: #e2e8f0 !important;
        }
        .rp-btn-nav:hover {
            border-color: #2563eb;
            color: #2563eb;
        }

        .rp-date-input,
        .rp-search-input {
            height: 36px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
        }
        .dark .rp-date-input,
        .dark .rp-search-input {
            background: #1e293b;
            border-color: #475569;
            color: #f8fafc !important;
        }

        .rp-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        @media (max-width: 960px) {
            .rp-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 520px) {
            .rp-kpis {
                grid-template-columns: 1fr;
            }
        }

        .rp-kpi {
            padding: 14px 16px;
        }
        .rp-kpi-val {
            font-size: 22px;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .rp-kpi-blue { color: #1d4ed8; }
        .dark .rp-kpi-blue { color: #60a5fa !important; }
        .rp-kpi-amber { color: #d97706; }
        .dark .rp-kpi-amber { color: #fbbf24 !important; }
        .rp-kpi-green { color: #059669; }
        .dark .rp-kpi-green { color: #34d399 !important; }

        .rp-kpi-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 4px;
            color: #334155;
        }
        .dark .rp-kpi-title {
            color: #e2e8f0 !important;
        }
        .rp-kpi-sub {
            font-size: 11.5px;
            margin-top: 2px;
            color: #64748b;
        }
        .dark .rp-kpi-sub {
            color: #94a3b8 !important;
        }

        /* Tabla Operacional Principal (como diseño de referencia) */
        .rp-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .rp-table thead th {
            background: #1e3a5f;
            color: #f8fafc !important;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 12px 14px;
            text-align: left;
            border-bottom: 2px solid #0f2947;
        }
        .dark .rp-table thead th {
            background: #162a45;
            border-bottom-color: #264166;
        }
        .rp-th-sub {
            display: block;
            font-size: 10px;
            font-weight: 500;
            text-transform: none;
            letter-spacing: 0;
            color: #cbd5e1 !important;
            margin-top: 2px;
        }
        .rp-table tbody td {
            padding: 11px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #1e293b;
        }
        .dark .rp-table tbody td {
            border-bottom-color: #1e293b;
            color: #e2e8f0 !important;
        }
        .rp-table tbody tr:hover td {
            background: #f8fafc;
        }
        .dark .rp-table tbody tr:hover td {
            background: rgba(30, 41, 59, 0.55);
        }
        .rp-table tfoot td {
            padding: 13px 14px;
            background: #0284c7;
            color: #ffffff !important;
            font-weight: 800;
            font-size: 13px;
        }
        .dark .rp-table tfoot td {
            background: #0369a1;
            color: #ffffff !important;
        }

        .rp-flight-num {
            font-weight: 800;
            font-size: 14px;
            color: #0f172a;
        }
        .dark .rp-flight-num {
            color: #f8fafc !important;
        }
        .rp-flight-time {
            font-size: 11px;
            color: #64748b;
            display: block;
        }
        .dark .rp-flight-time {
            color: #94a3b8 !important;
        }

        .rp-tramo {
            font-weight: 700;
            color: #0284c7;
            white-space: nowrap;
        }
        .dark .rp-tramo {
            color: #38bdf8 !important;
        }

        .rp-sub-detail {
            display: block;
            font-size: 11.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .dark .rp-sub-detail {
            color: #94a3b8 !important;
        }

        .rp-transito-num {
            font-weight: 800;
            color: #d97706;
        }
        .dark .rp-transito-num {
            color: #fbbf24 !important;
        }

        .rp-abordo-ok {
            font-weight: 800;
            color: #059669;
            font-variant-numeric: tabular-nums;
        }
        .dark .rp-abordo-ok {
            color: #34d399 !important;
        }
        .rp-abordo-warn {
            font-weight: 800;
            color: #dc2626;
            font-variant-numeric: tabular-nums;
        }
        .dark .rp-abordo-warn {
            color: #f87171 !important;
        }

        .rp-btn-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 7px;
            border: none;
            background: #2563eb;
            color: #ffffff !important;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .rp-btn-action:hover {
            background: #1d4ed8;
        }

        .rp-info-note {
            margin-top: 14px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            color: #475569;
        }
        .dark .rp-info-note {
            background: #1e293b;
            border-color: #334155;
            color: #cbd5e1 !important;
        }

        /* Nivel 2: Editor de Categorías del Vuelo */
        .rp-flight-banner {
            background: linear-gradient(135deg, #0f172a, #1d4ed8);
            color: #ffffff !important;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .dark .rp-flight-banner {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            border: 1px solid #334155;
        }

        .rp-transit-bar {
            padding: 14px 16px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 14px;
        }

        .rp-field-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            margin-bottom: 4px;
        }
        .dark .rp-field-label {
            color: #cbd5e1 !important;
        }

        .rp-dest-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .rp-dest-tab {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .rp-dest-tab {
            background: #1e293b;
            border-color: #334155;
            color: #cbd5e1 !important;
        }
        .rp-dest-tab:hover {
            border-color: #2563eb;
        }
        .rp-dest-tab.is-active {
            background: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
            box-shadow: 0 3px 10px rgba(37, 99, 235, 0.3);
        }

        .rp-tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 20px;
            padding: 0 6px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 800;
            background: #e2e8f0;
            color: #0f172a;
        }
        .dark .rp-tab-count {
            background: #334155;
            color: #f8fafc !important;
        }
        .rp-dest-tab.is-active .rp-tab-count {
            background: rgba(255, 255, 255, 0.25) !important;
            color: #ffffff !important;
        }
        .rp-tab-count.has-pax {
            background: #10b981;
            color: #ffffff !important;
        }

        /* Matriz de categorías */
        .rp-matrix {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .rp-matrix th {
            background: #1e3a8a;
            color: #ffffff !important;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.04em;
            padding: 10px 12px;
            text-align: center;
        }
        .dark .rp-matrix th {
            background: #020617;
        }
        .rp-matrix th.first-col {
            text-align: left;
            width: 170px;
        }
        .rp-matrix td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            text-align: center;
            vertical-align: middle;
            color: #1e293b;
        }
        .dark .rp-matrix td {
            border-bottom-color: #1e293b;
            color: #e2e8f0 !important;
        }
        .rp-matrix td.first-col {
            text-align: left;
            font-weight: 700;
        }
        .rp-matrix td.cat-header {
            background: #f8fafc;
            color: #1e3a8a;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.05em;
            text-align: left;
            padding: 9px 14px;
            border-bottom: 2px solid #cbd5e1;
        }
        .dark .rp-matrix td.cat-header {
            background: #1e293b;
            color: #38bdf8 !important;
            border-bottom-color: #334155;
        }

        .rp-qty-box {
            display: inline-flex;
            align-items: center;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
            background: #f8fafc;
        }
        .dark .rp-qty-box {
            border-color: #475569;
            background: #0f172a;
        }
        .rp-qty-btn {
            width: 28px;
            height: 28px;
            border: none;
            background: transparent;
            color: #334155;
            font-weight: 800;
            cursor: pointer;
        }
        .dark .rp-qty-btn {
            color: #e2e8f0 !important;
        }
        .rp-qty-btn:hover {
            background: #e2e8f0;
        }
        .dark .rp-qty-btn:hover {
            background: #334155;
        }
        .rp-qty-input {
            width: 44px;
            height: 28px;
            border: none;
            border-left: 1px solid #cbd5e1;
            border-right: 1px solid #cbd5e1;
            text-align: center;
            font-weight: 700;
            font-size: 13px;
            background: #ffffff;
            color: #0f172a;
        }
        .dark .rp-qty-input {
            border-color: #475569;
            background: #0f172a;
            color: #f8fafc !important;
        }
        .rp-qty-input::-webkit-outer-spin-button,
        .rp-qty-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .rp-price-pill {
            display: inline-block;
            margin-top: 3px;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            background: #e0f2fe;
            color: #0369a1;
        }
        .dark .rp-price-pill {
            background: rgba(14, 165, 233, 0.2);
            color: #7dd3fc !important;
        }
        .rp-na-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            background: #f1f5f9;
            color: #94a3b8;
        }
        .dark .rp-na-pill {
            background: #1e293b;
            color: #64748b !important;
        }

        .rp-footer-save {
            padding: 14px 18px;
            background: #f8fafc;
            border-top: 2px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .dark .rp-footer-save {
            background: #020617;
            border-top-color: #1e293b;
        }

        .rp-btn-save {
            height: 40px;
            padding: 0 20px;
            border-radius: 8px;
            border: none;
            background: #1d4ed8;
            color: #ffffff !important;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .rp-btn-save:hover {
            background: #1e40af;
        }
    </style>

    <div class="rp-wrap">
        @if(!$selectedVueloId)
            {{-- ============================================================= --}}
            {{-- NIVEL 1: VISTA OPERACIONAL DE VUELOS DEL DÍA                  --}}
            {{-- ============================================================= --}}
            <div class="rp-card rp-top-header">
                <div>
                    <div style="font-size: 16px; font-weight: 800;" class="rp-flight-num">
                        Control Operacional de Vuelos y Pasajeros — {{ $fechaFormateada }}
                    </div>
                    <div class="rp-kpi-sub">
                        Desglose de pasajeros propios, tránsitos y ocupación real por tramo físico. Selecciona un vuelo para cargar o editar sus categorías.
                    </div>
                </div>

                <div class="rp-date-controls">
                    <button type="button" wire:click="prevDay" class="rp-btn-nav">◀ Anterior</button>
                    <input type="date" wire:model.live="selectedDate" class="rp-date-input" aria-label="Fecha de operación" />
                    <button type="button" wire:click="nextDay" class="rp-btn-nav">Siguiente ▶</button>
                    <input
                        type="text"
                        wire:model.live.debounce.200ms="searchFlight"
                        class="rp-search-input"
                        style="width: 170px;"
                        placeholder="Buscar vuelo o tramo..."
                    />
                </div>
            </div>

            {{-- 4 KPIs del Día --}}
            <div class="rp-kpis">
                <div class="rp-card rp-kpi">
                    <div class="rp-kpi-val rp-kpi-blue">{{ $totVuelos }}</div>
                    <div class="rp-kpi-title">Vuelos Físicos</div>
                    <div class="rp-kpi-sub">Total operado el {{ $fechaFormateada }}</div>
                </div>

                <div class="rp-card rp-kpi">
                    <div class="rp-kpi-val rp-kpi-blue">{{ number_format($totPropios) }}</div>
                    <div class="rp-kpi-title">Pasajeros Propios</div>
                    <div class="rp-kpi-sub">Boletos únicos · Bs. {{ number_format($totIngreso, 2) }}</div>
                </div>

                <div class="rp-card rp-kpi">
                    <div class="rp-kpi-val rp-kpi-amber">{{ number_format($totTransito) }}</div>
                    <div class="rp-kpi-title">En Tránsito</div>
                    <div class="rp-kpi-sub">Sin ingreso extra · Conexiones</div>
                </div>

                <div class="rp-card rp-kpi">
                    <div class="rp-kpi-val rp-kpi-green">{{ number_format($ocupacionGlobal, 1) }}%</div>
                    <div class="rp-kpi-title">Ocupación Total</div>
                    <div class="rp-kpi-sub">{{ number_format($totABordo) }} / {{ number_format($capacidadDia) }} asientos ocupados</div>
                </div>
            </div>

            {{-- Tabla Operacional --}}
            <div class="rp-card" style="overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th>Vuelo</th>
                                <th>Tramo Físico</th>
                                <th>
                                    Pasajeros Propios
                                    <span class="rp-th-sub">Generan ingreso · Origen boleto = Origen vuelo</span>
                                </th>
                                <th>
                                    En Tránsito
                                    <span class="rp-th-sub">Origen ≠ Vuelo · 0 ingreso extra</span>
                                </th>
                                <th style="text-align: right;">
                                    Total a Bordo
                                    <span class="rp-th-sub">Ocupación real (base 70)</span>
                                </th>
                                <th style="text-align: right;">Categorías</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filasDia as $fila)
                                <tr wire:key="op-vuelo-{{ $fila['id'] }}">
                                    <td>
                                        <span class="rp-flight-num">{{ $fila['numero_vuelo'] }}</span>
                                        <span class="rp-flight-time">{{ $fila['hora'] }}</span>
                                    </td>

                                    <td>
                                        <span class="rp-tramo">{{ $fila['tramo'] }}</span>
                                    </td>

                                    <td>
                                        <strong class="rp-flight-num">{{ $fila['propios'] }}</strong>
                                        @if(!empty($fila['desglose']))
                                            <span class="rp-sub-detail">
                                                ({{ collect($fila['desglose'])->map(fn ($d) => "{$d['pax']} {$d['label']}")->implode(' · ') }})
                                            </span>
                                        @else
                                            <span class="rp-sub-detail">Sin categorías cargadas</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($fila['transito'] > 0)
                                            <span class="rp-transito-num">{{ $fila['transito'] }}</span>
                                            @if($fila['detalle_transito'])
                                                <span class="rp-sub-detail">({{ $fila['detalle_transito'] }})</span>
                                            @endif
                                        @else
                                            <span class="rp-sub-detail" style="margin-top: 0;">0</span>
                                        @endif
                                    </td>

                                    <td style="text-align: right; white-space: nowrap;">
                                        <span class="{{ $fila['a_bordo'] > 70 ? 'rp-abordo-warn' : 'rp-abordo-ok' }}">
                                            {{ $fila['a_bordo'] }} / 70 ({{ number_format($fila['ocupacion_pct'], 1) }}%)
                                        </span>
                                    </td>

                                    <td style="text-align: right;">
                                        <button
                                            type="button"
                                            wire:click="openFlight({{ $fila['id'] }})"
                                            class="rp-btn-action"
                                        >
                                            {{ $canEdit ? ($fila['tiene_detalles'] ? 'Editar categorías' : 'Cargar categorías') : 'Ver detalle' }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 32px 16px;" class="rp-kpi-sub">
                                        No hay vuelos comerciales físicos registrados para el <strong>{{ $fechaFormateada }}</strong>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($totVuelos > 0)
                            <tfoot>
                                <tr>
                                    <td>TOTAL</td>
                                    <td>{{ $totVuelos }} vuelos</td>
                                    <td>
                                        {{ number_format($totPropios) }} boletos únicos
                                        <span style="display:block; font-size: 11px; font-weight: 500; opacity: 0.9;">
                                            Ingreso estimado: Bs. {{ number_format($totIngreso, 2) }}
                                        </span>
                                    </td>
                                    <td>{{ number_format($totTransito) }} tránsitos</td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        {{ number_format($totABordo) }} / {{ number_format($capacidadDia) }} ({{ number_format($ocupacionGlobal, 1) }}%)
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            @if($virtualesHistoricos->isNotEmpty())
                <div class="rp-info-note">
                    <strong>Nota histórica ({{ $fechaFormateada }}):</strong>
                    existen {{ $virtualesHistoricos->count() }} registro(s) históricos de tramos unidos anteriores a este modelo
                    ({{ $virtualesHistoricos->map(fn ($v) => "{$v->numero_vuelo}: {$v->total_pax} PAX")->implode(', ') }}).
                    Sus ingresos y pasajeros históricos se conservan intactos en los reportes financieros, pero quedan excluidos de la capacidad de vuelos físicos.
                </div>
            @endif
        @else
            {{-- ============================================================= --}}
            {{-- NIVEL 2: MATRIZ DE CATEGORÍAS POR DESTINO + EN TRÁNSITO       --}}
            {{-- ============================================================= --}}
            <div
                x-data="{
                    cantidadesPorRuta: @entangle('cantidadesPorRuta'),
                    tarifasPorRuta: @entangle('tarifasPorRuta'),
                    activeRutaId: @entangle('activeRutaId'),
                    paxTransito: @entangle('paxTransito'),

                    getRoutePax(rutaId) {
                        const map = this.cantidadesPorRuta[rutaId] || {};
                        let sum = 0;
                        for (const k in map) sum += parseInt(map[k]) || 0;
                        return sum;
                    },
                    getRouteRevenue(rutaId) {
                        const map = this.cantidadesPorRuta[rutaId] || {};
                        const prices = this.tarifasPorRuta[rutaId] || {};
                        let sum = 0;
                        for (const k in map) {
                            sum += (parseInt(map[k]) || 0) * (parseFloat(prices[k]) || 0);
                        }
                        return sum;
                    },
                    getTotalPropios() {
                        let sum = 0;
                        for (const rId in this.cantidadesPorRuta) sum += this.getRoutePax(rId);
                        return sum;
                    },
                    getTotalRevenue() {
                        let sum = 0;
                        for (const rId in this.cantidadesPorRuta) sum += this.getRouteRevenue(rId);
                        return sum;
                    },
                    getTotalABordo() {
                        return this.getTotalPropios() + (parseInt(this.paxTransito) || 0);
                    },
                    getOcupacionPct() {
                        return ((this.getTotalABordo() / 70) * 100).toFixed(1);
                    },
                    getRowTotal(claseId) {
                        const map = this.cantidadesPorRuta[this.activeRutaId] || {};
                        let sum = 0;
                        for (const k in map) {
                            if (k.startsWith(claseId + '-')) sum += parseInt(map[k]) || 0;
                        }
                        return sum;
                    },
                    inc(key) {
                        if (!this.cantidadesPorRuta[this.activeRutaId]) this.cantidadesPorRuta[this.activeRutaId] = {};
                        const cur = parseInt(this.cantidadesPorRuta[this.activeRutaId][key]) || 0;
                        this.cantidadesPorRuta[this.activeRutaId][key] = cur + 1;
                        this.cantidadesPorRuta = { ...this.cantidadesPorRuta };
                    },
                    dec(key) {
                        if (!this.cantidadesPorRuta[this.activeRutaId]) return;
                        const cur = parseInt(this.cantidadesPorRuta[this.activeRutaId][key]) || 0;
                        if (cur > 0) {
                            this.cantidadesPorRuta[this.activeRutaId][key] = cur - 1;
                            this.cantidadesPorRuta = { ...this.cantidadesPorRuta };
                        }
                    },
                }"
            >
                <div style="margin-bottom: 12px;">
                    <button type="button" wire:click="closeFlight" class="rp-btn-nav">
                        ← Volver al resumen del {{ $fechaFormateada }}
                    </button>
                </div>

                {{-- Banner del Vuelo Físico --}}
                <div class="rp-flight-banner">
                    <div>
                        <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; opacity: 0.8;">
                            Vuelo Físico · {{ $vueloSeleccionado->fecha_operacion->format('d/m/Y') }}
                            @if($vueloSeleccionado->hora_despegue)
                                · {{ \Carbon\Carbon::parse($vueloSeleccionado->hora_despegue)->format('H:i') }}
                            @endif
                        </div>
                        <div style="font-size: 20px; font-weight: 900; margin-top: 2px;">
                            VUELO {{ $vueloSeleccionado->numero_vuelo }} —
                            {{ $vueloSeleccionado->ruta ? "{$vueloSeleccionado->ruta->origen} → {$vueloSeleccionado->ruta->destino}" : 'Sin ruta' }}
                        </div>
                    </div>

                    <div style="display: flex; gap: 22px; flex-wrap: wrap;">
                        <div>
                            <div style="font-size: 10px; text-transform: uppercase; opacity: 0.8;">Propios</div>
                            <div style="font-size: 18px; font-weight: 800;" x-text="getTotalPropios() + ' PAX'">0 PAX</div>
                        </div>
                        <div>
                            <div style="font-size: 10px; text-transform: uppercase; opacity: 0.8;">En Tránsito</div>
                            <div style="font-size: 18px; font-weight: 800; color: #fcd34d;" x-text="(parseInt(paxTransito) || 0) + ' PAX'">0 PAX</div>
                        </div>
                        <div>
                            <div style="font-size: 10px; text-transform: uppercase; opacity: 0.8;">A Bordo / Ocupación</div>
                            <div style="font-size: 18px; font-weight: 800;" x-text="getTotalABordo() + ' / 70 (' + getOcupacionPct() + '%)'">0 / 70 (0.0%)</div>
                        </div>
                        <div>
                            <div style="font-size: 10px; text-transform: uppercase; opacity: 0.8;">Ingreso Estimado</div>
                            <div style="font-size: 18px; font-weight: 800; color: #6ee7b7;" x-text="'Bs. ' + getTotalRevenue().toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">Bs. 0.00</div>
                        </div>
                    </div>
                </div>

                {{-- Pasajeros en Tránsito (solo ocupan asiento, no generan ingreso extra) --}}
                <div class="rp-card rp-transit-bar">
                    <div>
                        <label class="rp-field-label">Pasajeros en Tránsito a bordo</label>
                        <input
                            type="number"
                            min="0"
                            max="70"
                            x-model.number="paxTransito"
                            class="rp-date-input"
                            style="width: 120px; text-align: right;"
                            {{ $canEdit ? '' : 'disabled' }}
                        />
                    </div>
                    <div style="flex: 1; min-width: 220px;">
                        <label class="rp-field-label">Detalle / Procedencia de Tránsito (opcional)</label>
                        <input
                            type="text"
                            wire:model="detalleTransito"
                            class="rp-search-input"
                            style="width: 100%;"
                            placeholder="Ej: vienen de CBB  ó  18 CBB + 30 VVI"
                            {{ $canEdit ? '' : 'disabled' }}
                        />
                    </div>
                    <div class="rp-kpi-sub" style="max-width: 320px;">
                        Son los pasajeros del PDF cuyo <strong>ORIGEN ≠ {{ $vueloSeleccionado->ruta?->origen ?? 'vuelo' }}</strong>. Ya fueron cobrados en su vuelo inicial; aquí solo cuentan para la ocupación real del avión.
                    </div>
                </div>

                {{-- Pestañas de Destino Comercial del Boleto (Directo + Conexiones que inician aquí) --}}
                <div style="margin-bottom: 6px;" class="rp-field-label">
                    Categorías de Pasajeros Propios por Destino del Boleto (origen {{ $vueloSeleccionado->ruta?->origen ?? '—' }}):
                </div>
                <div class="rp-dest-tabs">
                    @foreach($rutasDisponibles as $rd)
                        <button
                            type="button"
                            @click="activeRutaId = {{ $rd['id'] }}"
                            :class="{ 'is-active': Number(activeRutaId) === {{ $rd['id'] }} }"
                            class="rp-dest-tab"
                        >
                            <span>
                                {{ $rd['label'] }}
                                @if($rd['es_directo'])
                                    <span style="font-size: 10.5px; opacity: 0.85;">(Directo)</span>
                                @elseif($rd['via'])
                                    <span style="font-size: 10.5px; opacity: 0.8;">({{ $rd['via'] }})</span>
                                @endif
                            </span>
                            <span
                                class="rp-tab-count"
                                :class="{ 'has-pax': getRoutePax({{ $rd['id'] }}) > 0 && Number(activeRutaId) !== {{ $rd['id'] }} }"
                                x-text="getRoutePax({{ $rd['id'] }})"
                            >0</span>
                        </button>
                    @endforeach
                </div>

                {{-- Matriz de Clases Tarifarias y Tipos de Pasajero para la pestaña activa --}}
                <div class="rp-card" style="overflow: hidden;">
                    <div style="overflow-x: auto;">
                        <table class="rp-matrix">
                            <thead>
                                <tr>
                                    <th class="first-col">Clase / Grupo</th>
                                    @foreach($tipos as $tipo)
                                        <th>
                                            {{ $tipo->codigo }}
                                            <span style="display:block; font-size: 9px; font-weight: 500; text-transform: none; opacity: 0.8;">
                                                {{ $tipo->descripcion }}
                                            </span>
                                        </th>
                                    @endforeach
                                    <th style="width: 100px;">Total PAX</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($grupos as $grupo)
                                    @if($grupo->clasesTarifarias->count() > 0)
                                        <tr>
                                            <td colspan="{{ $tipos->count() + 2 }}" class="cat-header">
                                                Grupo {{ $grupo->nombre }}
                                            </td>
                                        </tr>
                                        @foreach($grupo->clasesTarifarias as $clase)
                                            <tr>
                                                <td class="first-col">
                                                    <div style="font-size: 13.5px; font-weight: 800;" class="rp-flight-num">
                                                        Clase {{ $clase->letra }}
                                                    </div>
                                                    <div style="font-size: 10px; text-transform: uppercase;" class="rp-kpi-sub">
                                                        {{ $clase->nombre_militar }}
                                                    </div>
                                                </td>

                                                @foreach($tipos as $tipo)
                                                    @php $key = "{$clase->id}-{$tipo->id}"; @endphp
                                                    <td>
                                                        <template x-if="(tarifasPorRuta[activeRutaId] && tarifasPorRuta[activeRutaId]['{{ $key }}'] !== undefined) || (cantidadesPorRuta[activeRutaId] && (parseInt(cantidadesPorRuta[activeRutaId]['{{ $key }}']) || 0) > 0)">
                                                            <div style="display: inline-flex; flex-direction: column; align-items: center;">
                                                                @if($canEdit)
                                                                    <div class="rp-qty-box">
                                                                        <button type="button" class="rp-qty-btn" @click="dec('{{ $key }}')">−</button>
                                                                        <input
                                                                            type="number"
                                                                            min="0"
                                                                            class="rp-qty-input"
                                                                            :value="(cantidadesPorRuta[activeRutaId] && cantidadesPorRuta[activeRutaId]['{{ $key }}']) || 0"
                                                                            @input="
                                                                                if (!cantidadesPorRuta[activeRutaId]) cantidadesPorRuta[activeRutaId] = {};
                                                                                cantidadesPorRuta[activeRutaId]['{{ $key }}'] = Math.max(0, parseInt($event.target.value) || 0);
                                                                                cantidadesPorRuta = { ...cantidadesPorRuta };
                                                                            "
                                                                        />
                                                                        <button type="button" class="rp-qty-btn" @click="inc('{{ $key }}')">+</button>
                                                                    </div>
                                                                @else
                                                                    <strong x-text="(cantidadesPorRuta[activeRutaId] && cantidadesPorRuta[activeRutaId]['{{ $key }}']) || 0">0</strong>
                                                                @endif
                                                                <template x-if="tarifasPorRuta[activeRutaId] && tarifasPorRuta[activeRutaId]['{{ $key }}'] !== undefined">
                                                                    <span
                                                                        class="rp-price-pill"
                                                                        x-text="'Bs. ' + Number(tarifasPorRuta[activeRutaId]['{{ $key }}']).toFixed(2)"
                                                                    ></span>
                                                                </template>
                                                                <template x-if="!tarifasPorRuta[activeRutaId] || tarifasPorRuta[activeRutaId]['{{ $key }}'] === undefined">
                                                                    <span class="rp-price-pill" style="background: #fef3c7; color: #b45309;">Sin tarifa</span>
                                                                </template>
                                                            </div>
                                                        </template>
                                                        <template x-if="(!tarifasPorRuta[activeRutaId] || tarifasPorRuta[activeRutaId]['{{ $key }}'] === undefined) && !(cantidadesPorRuta[activeRutaId] && (parseInt(cantidadesPorRuta[activeRutaId]['{{ $key }}']) || 0) > 0)">
                                                            <span class="rp-na-pill">N/A</span>
                                                        </template>
                                                    </td>
                                                @endforeach

                                                <td style="font-weight: 800; font-size: 14px;" class="rp-kpi-blue">
                                                    <span x-text="getRowTotal({{ $clase->id }})">0</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="rp-footer-save">
                        <div style="display: flex; gap: 24px; flex-wrap: wrap;">
                            <div>
                                <div class="rp-field-label">Destino Activo</div>
                                <div style="font-size: 16px; font-weight: 800;" class="rp-flight-num" x-text="getRoutePax(activeRutaId) + ' PAX · Bs. ' + getRouteRevenue(activeRutaId).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></div>
                            </div>
                            <div>
                                <div class="rp-field-label">Total Vuelo (Propios + Tránsito)</div>
                                <div
                                    style="font-size: 16px; font-weight: 800;"
                                    :class="getTotalABordo() > 70 ? 'rp-abordo-warn' : 'rp-abordo-ok'"
                                    x-text="getTotalPropios() + ' propios + ' + (parseInt(paxTransito) || 0) + ' tránsito = ' + getTotalABordo() + ' / 70 (' + getOcupacionPct() + '%)'"
                                ></div>
                            </div>
                        </div>

                        @if($canEdit)
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <button type="button" wire:click="closeFlight" class="rp-btn-nav">
                                    Cancelar
                                </button>
                                <button type="button" wire:click="saveFlightPassengers" wire:loading.attr="disabled" class="rp-btn-save">
                                    <span wire:loading.remove wire:target="saveFlightPassengers">Guardar Pasajeros del Vuelo</span>
                                    <span wire:loading wire:target="saveFlightPassengers">Guardando...</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
