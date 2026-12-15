<x-filament-panels::page>
    <style>
        .rc-wrap svg {
            width: 15px !important;
            height: 15px !important;
            min-width: 15px !important;
            min-height: 15px !important;
            max-width: 15px !important;
            max-height: 15px !important;
            display: inline-block;
            vertical-align: middle;
        }

        .rc-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .dark .rc-card {
            background: #0f172a;
            border-color: #1e293b;
        }

        .rc-period-bar {
            padding: 14px 16px;
            margin-bottom: 16px;
        }

        .rc-period-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .rc-year-select {
            height: 36px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            cursor: pointer;
        }
        .dark .rc-year-select {
            background: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }

        .rc-months-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 6px;
        }
        @media (max-width: 900px) {
            .rc-months-grid {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
        }
        @media (max-width: 520px) {
            .rc-months-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .rc-month-pill {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 7px 6px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .rc-month-pill {
            background: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        .rc-month-pill:hover {
            border-color: #3b82f6;
            color: #1d4ed8;
        }
        .dark .rc-month-pill:hover {
            border-color: #60a5fa;
            color: #93c5fd;
        }
        .rc-month-pill.is-active {
            background: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);
        }

        .rc-dot {
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            margin-top: 3px;
            background: #cbd5e1;
        }
        .dark .rc-dot {
            background: #475569;
        }
        .rc-dot.has-data {
            background: #10b981;
        }
        .rc-month-pill.is-active .rc-dot.has-data {
            background: #86efac;
        }
        .rc-month-pill.is-active .rc-dot {
            background: rgba(255, 255, 255, 0.45);
        }

        .rc-kpis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        @media (max-width: 760px) {
            .rc-kpis {
                grid-template-columns: 1fr;
            }
        }

        .rc-kpi {
            padding: 14px 16px;
        }
        .rc-kpi-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 4px;
        }
        .dark .rc-kpi-label {
            color: #94a3b8;
        }
        .rc-kpi-value {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .dark .rc-kpi-value {
            color: #f8fafc;
        }
        .rc-kpi-sub {
            font-size: 11.5px;
            margin-top: 4px;
            color: #64748b;
        }
        .dark .rc-kpi-sub {
            color: #94a3b8;
        }

        .rc-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 12px 12px 0 0;
        }
        .dark .rc-toolbar {
            background: #1e293b;
            border-bottom-color: #334155;
        }

        .rc-tabs {
            display: inline-flex;
            background: #e2e8f0;
            padding: 3px;
            border-radius: 8px;
            gap: 2px;
        }
        .dark .rc-tabs {
            background: #0f172a;
        }
        .rc-tab {
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .rc-tab {
            color: #94a3b8;
        }
        .rc-tab.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        }
        .dark .rc-tab.active {
            background: #334155;
            color: #f8fafc;
        }

        .rc-search {
            height: 34px;
            width: 230px;
            padding: 0 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            font-size: 12.5px;
            color: #0f172a;
        }
        .dark .rc-search {
            background: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }

        .rc-btn-save {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background: #2563eb;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .rc-btn-save:hover {
            background: #1d4ed8;
        }

        .rc-btn-edit {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background: #d97706;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .rc-btn-edit:hover {
            background: #b45309;
        }

        .rc-btn-cancel {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .rc-btn-cancel {
            background: #1e293b;
            border-color: #475569;
            color: #cbd5e1;
        }
        .rc-btn-cancel:hover {
            border-color: #94a3b8;
            color: #0f172a;
        }

        .rc-edit-banner {
            padding: 10px 14px;
            margin-bottom: 14px;
            border-radius: 10px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 12.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .dark .rc-edit-banner {
            background: rgba(217, 119, 6, 0.16);
            border-color: rgba(245, 158, 11, 0.35);
            color: #fcd34d;
        }

        .rc-btn-next {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .rc-btn-next {
            background: #1e293b;
            border-color: #475569;
            color: #e2e8f0;
        }
        .rc-btn-next:hover {
            border-color: #2563eb;
            color: #2563eb;
        }

        .rc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .rc-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 10px 14px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        .dark .rc-table th {
            background: #111827;
            color: #94a3b8;
            border-bottom-color: #1e293b;
        }
        .rc-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #1e293b;
        }
        .dark .rc-table td {
            border-bottom-color: #1e293b;
            color: #e2e8f0 !important;
        }
        .rc-table tbody tr:hover td {
            background: #f8fafc;
        }
        .dark .rc-table tbody tr:hover td {
            background: rgba(30, 41, 59, 0.55);
        }
        .rc-table tfoot td {
            padding: 12px 14px;
            background: #f1f5f9;
            font-weight: 800;
            color: #0f172a;
            border-top: 2px solid #cbd5e1;
        }
        .dark .rc-table tfoot td {
            background: #1e293b;
            color: #f8fafc;
            border-top-color: #334155;
        }

        .rc-input {
            width: 145px;
            height: 34px;
            padding: 0 10px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            text-align: right;
        }
        .rc-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        }
        .dark .rc-input {
            background: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }

        .rc-iata-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 700;
            background: #e0f2fe;
            color: #0369a1;
            margin-right: 6px;
        }
        .dark .rc-iata-badge {
            background: rgba(14, 165, 233, 0.18);
            color: #7dd3fc;
        }

        .rc-ratio-ok {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            background: #ecfdf5;
            color: #047857;
        }
        .dark .rc-ratio-ok {
            background: rgba(16, 185, 129, 0.15);
            color: #6ee7b7;
        }

        .rc-ratio-warn {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 700;
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        .dark .rc-ratio-warn {
            background: rgba(239, 68, 68, 0.18);
            color: #fca5a5;
            border-color: rgba(239, 68, 68, 0.4);
        }

        .rc-bar-track {
            width: 80px;
            height: 6px;
            border-radius: 9999px;
            background: #e2e8f0;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 6px;
        }
        .dark .rc-bar-track {
            background: #334155;
        }
        .rc-bar-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 9999px;
        }

        .rc-alert-banner {
            padding: 10px 14px;
            margin-bottom: 14px;
            border-radius: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 12.5px;
            font-weight: 600;
        }
        .dark .rc-alert-banner {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.35);
            color: #fca5a5;
        }

        .rc-text-strong {
            color: #0f172a;
            font-weight: 700;
        }
        .dark .rc-text-strong {
            color: #f8fafc !important;
        }

        .rc-text-muted {
            color: #64748b;
        }
        .dark .rc-text-muted {
            color: #94a3b8 !important;
        }

        .rc-text-num {
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            color: #1e293b;
        }
        .dark .rc-text-num {
            color: #f1f5f9 !important;
        }

        .rc-text-money {
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            color: #059669;
        }
        .dark .rc-text-money {
            color: #34d399 !important;
        }

        .rc-text-delta-pos {
            font-weight: 700;
            color: #059669;
        }
        .dark .rc-text-delta-pos {
            color: #34d399 !important;
        }

        .rc-text-delta-neg {
            font-weight: 700;
            color: #dc2626;
        }
        .dark .rc-text-delta-neg {
            color: #f87171 !important;
        }

        .rc-text-pct {
            font-size: 12px;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            color: #475569;
        }
        .dark .rc-text-pct {
            color: #cbd5e1 !important;
        }

        .rc-footer-bar {
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            border-top: 1px solid #e2e8f0;
        }
        .dark .rc-footer-bar {
            border-top-color: #1e293b;
        }

        .rc-link-btn {
            margin-top: 8px;
            color: #2563eb;
            font-weight: 700;
            background: none;
            border: none;
            cursor: pointer;
            text-decoration: underline;
        }
        .dark .rc-link-btn {
            color: #60a5fa !important;
        }

        .rc-add-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            padding: 10px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .dark .rc-add-bar {
            background: #111827 !important;
            border-bottom-color: #1e293b !important;
        }
        .rc-add-select {
            height: 34px;
            min-width: 260px;
            padding: 0 28px 0 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 12.5px;
            font-weight: 600;
        }
        .dark .rc-add-select {
            background: #0f172a !important;
            border-color: #475569 !important;
            color: #f8fafc !important;
        }
        .rc-btn-add {
            height: 34px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #2563eb;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .rc-btn-add:hover {
            background: #dbeafe;
        }
        .dark .rc-btn-add {
            background: rgba(37, 99, 235, 0.2) !important;
            border-color: #3b82f6 !important;
            color: #93c5fd !important;
        }
        .dark .rc-btn-add:hover {
            background: rgba(37, 99, 235, 0.32) !important;
        }
    </style>

    @php
        $data = $this->getViewPayload();
    @endphp

    <div class="rc-wrap">
        {{-- 1. Selector intuitivo de Año y Meses --}}
        <div class="rc-card rc-period-bar">
            <div class="rc-period-top">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <select wire:model.live="selectedYear" class="rc-year-select" aria-label="Año">
                        @foreach(range(2025, 2030) as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                    <span class="rc-text-muted" style="font-size: 13px;">
                        Último mes con datos: <strong class="rc-text-strong">{{ $data['latest_label'] }}</strong>
                    </span>
                </div>
            </div>

            <div class="rc-months-grid">
                @foreach($data['months_status'] as $mNum => $mInfo)
                    <button
                        type="button"
                        wire:click="selectPeriod({{ $selectedYear }}, {{ $mNum }})"
                        class="rc-month-pill {{ $selectedMonth === $mNum ? 'is-active' : '' }}"
                        title="{{ $mInfo['name'] }} {{ $selectedYear }}: {{ $mInfo['has_data'] ? $mInfo['rutas_count'] . ' rutas · Bs. ' . number_format($mInfo['total_bs'], 2) : 'Sin registros' }}"
                    >
                        <span>{{ $mInfo['short'] }}</span>
                        <span class="rc-dot {{ $mInfo['has_data'] ? 'has-data' : '' }}"></span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- 2. KPIs del Mes Seleccionado --}}
        <div class="rc-kpis">
            <div class="rc-card rc-kpi">
                <div class="rc-kpi-label">Peso Total · {{ $data['selected_month_name'] }}</div>
                <div class="rc-kpi-value">{{ number_format($data['total_kg'], 2) }} Kg</div>
                <div class="rc-kpi-sub">
                    @if($data['kg_delta_pct'] !== null)
                        <span class="{{ $data['kg_delta_pct'] >= 0 ? 'rc-text-delta-pos' : 'rc-text-delta-neg' }}">
                            {{ $data['kg_delta_pct'] >= 0 ? '+' : '' }}{{ $data['kg_delta_pct'] }}%
                        </span>
                        vs. {{ $data['prev_month_label'] }}
                    @else
                        Sin referencia en {{ $data['prev_month_label'] }}
                    @endif
                </div>
            </div>

            <div class="rc-card rc-kpi">
                <div class="rc-kpi-label">Ingresos · {{ $data['selected_month_name'] }}</div>
                <div class="rc-kpi-value rc-text-money">Bs. {{ number_format($data['total_bs'], 2) }}</div>
                <div class="rc-kpi-sub">
                    @if($data['bs_delta_pct'] !== null)
                        <span class="{{ $data['bs_delta_pct'] >= 0 ? 'rc-text-delta-pos' : 'rc-text-delta-neg' }}">
                            {{ $data['bs_delta_pct'] >= 0 ? '+' : '' }}{{ $data['bs_delta_pct'] }}%
                        </span>
                        vs. {{ $data['prev_month_label'] }}
                    @else
                        Sin referencia en {{ $data['prev_month_label'] }}
                    @endif
                </div>
            </div>

            <div class="rc-card rc-kpi">
                <div class="rc-kpi-label">Rutas con Carga</div>
                <div class="rc-kpi-value">{{ $data['active_count'] }}</div>
                <div class="rc-kpi-sub">{{ $data['selected_month_name'] }} {{ $selectedYear }}</div>
            </div>
        </div>

        {{-- Banner de Modo Edición --}}
        @if($isEditing && $data['can_edit'])
            <div class="rc-edit-banner">
                <span>Modo edición activo para <strong>{{ $data['selected_month_name'] }} {{ $selectedYear }}</strong>. Los cambios no se aplican hasta presionar <strong>Guardar</strong>.</span>
                <button type="button" wire:click="cancelEditing" class="rc-btn-cancel" style="height: 30px; font-size: 12px;">
                    Cancelar edición
                </button>
            </div>
        @endif

        {{-- 3. Tabla Intuitiva del Mes (Solo rutas con registros; editable al presionar Editar registros) --}}
        <div class="rc-card" style="overflow: hidden;">
            <div class="rc-toolbar">
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <span class="rc-text-strong" style="font-size: 13.5px;">
                        Rutas con carga ({{ $data['active_count'] }})
                    </span>

                    @if($data['active_count'] > 0 || $isEditing)
                        <input
                            type="text"
                            wire:model.live.debounce.200ms="searchRuta"
                            class="rc-search"
                            placeholder="Buscar origen o destino (LPB, Pando...)"
                        />
                    @endif
                </div>

                @if($data['can_edit'])
                    @if($isEditing)
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <button type="button" wire:click="cancelEditing" class="rc-btn-cancel">
                                Cancelar
                            </button>
                            <button type="button" wire:click="saveMonth" wire:loading.attr="disabled" class="rc-btn-save">
                                <span wire:loading.remove wire:target="saveMonth">Guardar {{ $data['selected_month_name'] }} {{ $selectedYear }}</span>
                                <span wire:loading wire:target="saveMonth">Guardando...</span>
                            </button>
                        </div>
                    @elseif($data['active_count'] > 0)
                        <button type="button" wire:click="startEditing" class="rc-btn-edit">
                            Editar registros
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="mountAction('nuevoRegistroMensual', { anio: {{ $selectedYear }}, mes: {{ $selectedMonth }} })"
                            class="rc-btn-save"
                        >
                            Registrar carga del mes
                        </button>
                    @endif
                @endif
            </div>

            @if($isEditing && $data['can_edit'] && count($data['available_to_add']) > 0)
                <div class="rc-add-bar">
                    <span class="rc-text-muted" style="font-size: 12px; font-weight: 600;">Agregar otra ruta a este mes:</span>
                    <select wire:model="routeToAdd" class="rc-add-select" aria-label="Seleccionar ruta para agregar">
                        <option value="">Seleccionar Origen → Destino...</option>
                        @foreach($data['available_to_add'] as $rId => $rLabel)
                            <option value="{{ $rId }}">{{ $rLabel }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="addRouteToEdit" class="rc-btn-add">
                        + Agregar ruta
                    </button>
                </div>
            @endif

            <div style="overflow-x: auto;">
                <table class="rc-table">
                    <thead>
                        <tr>
                            <th>Origen → Destino</th>
                            <th style="text-align: right;">Peso (Kg)</th>
                            <th style="text-align: right;">Ingresos (Bs.)</th>
                            <th style="text-align: right;">Participación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['rows'] as $row)
                            @php
                                $pct = $data['total_bs'] > 0 ? round(($row['bs'] / $data['total_bs']) * 100, 1) : 0;
                            @endphp
                            <tr wire:key="carga-ruta-{{ $selectedYear }}-{{ $selectedMonth }}-{{ $row['id'] }}">
                                <td>
                                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 4px;">
                                        <span class="rc-iata-badge">{{ $row['origen'] }} → {{ $row['destino'] }}</span>
                                        <strong class="rc-text-strong">{{ $row['ori_city'] }} → {{ $row['dst_city'] }}</strong>
                                    </div>
                                </td>

                                <td style="text-align: right;">
                                    @if($isEditing && $data['can_edit'])
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            wire:model.live.debounce.300ms="inputs.{{ $row['id'] }}.peso_kg"
                                            class="rc-input"
                                            placeholder="0.00"
                                        />
                                    @else
                                        <span class="rc-text-num">{{ number_format($row['kg'], 2) }} Kg</span>
                                    @endif
                                </td>

                                <td style="text-align: right;">
                                    @if($isEditing && $data['can_edit'])
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            wire:model.live.debounce.300ms="inputs.{{ $row['id'] }}.ingresos_bs"
                                            class="rc-input"
                                            placeholder="0.00"
                                        />
                                    @else
                                        <span class="rc-text-money">Bs. {{ number_format($row['bs'], 2) }}</span>
                                    @endif
                                </td>

                                <td style="text-align: right; white-space: nowrap;">
                                    @if($row['has_data'])
                                        <span class="rc-bar-track">
                                            <span class="rc-bar-fill" style="width: {{ min(100, $pct) }}%;"></span>
                                        </span>
                                        <span class="rc-text-pct">
                                            {{ number_format($pct, 1) }}%
                                        </span>
                                    @else
                                        <span class="rc-text-muted" style="font-size: 12px;">0%</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="rc-text-muted" style="text-align: center; padding: 32px 16px;">
                                    @if(trim($searchRuta) === '')
                                        No hay carga registrada en <strong class="rc-text-strong">{{ $data['selected_month_name'] }} {{ $selectedYear }}</strong>.
                                        @if($data['can_edit'])
                                            <br />
                                            <button
                                                type="button"
                                                wire:click="mountAction('nuevoRegistroMensual', { anio: {{ $selectedYear }}, mes: {{ $selectedMonth }} })"
                                                class="rc-link-btn"
                                            >
                                                Registrar carga para este mes
                                            </button>
                                        @endif
                                    @else
                                        No se encontraron rutas con el filtro "{{ $searchRuta }}".
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($data['active_count'] > 0)
                        <tfoot>
                            <tr>
                                <td>TOTAL {{ mb_strtoupper($data['selected_month_name']) }} {{ $selectedYear }} ({{ $data['active_count'] }} rutas)</td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ number_format($data['total_kg'], 2) }} Kg</td>
                                <td class="rc-text-money" style="text-align: right;">Bs. {{ number_format($data['total_bs'], 2) }}</td>
                                <td style="text-align: right;">100%</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if($isEditing && $data['can_edit'])
                <div class="rc-footer-bar">
                    <span class="rc-text-muted" style="font-size: 12px;">
                        Dejar Peso e Ingresos en vacío o 0 elimina esa ruta del mes seleccionado.
                    </span>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" wire:click="cancelEditing" class="rc-btn-cancel">
                            Cancelar
                        </button>
                        <button type="button" wire:click="saveMonth" wire:loading.attr="disabled" class="rc-btn-save">
                            <span wire:loading.remove wire:target="saveMonth">Guardar {{ $data['selected_month_name'] }} {{ $selectedYear }}</span>
                            <span wire:loading wire:target="saveMonth">Guardando...</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
