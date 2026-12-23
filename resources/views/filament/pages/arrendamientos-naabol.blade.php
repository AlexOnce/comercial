<x-filament-panels::page>
    <style>
        .arr-wrap { font-family: 'Inter', sans-serif; }

        .arr-header-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .dark .arr-header-bar { border-color: #334155; }

        .arr-tabs { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .arr-tab {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .arr-tab:hover { background: #f1f5f9; color: #0f172a; }
        .arr-tab.is-active { background: #0369a1; border-color: #0369a1; color: #ffffff; }
        .dark .arr-tab { background: #0f172a; border-color: #334155; color: #cbd5e1; }
        .dark .arr-tab:hover { background: #1e293b; color: #f8fafc; }
        .dark .arr-tab.is-active { background: #0284c7; border-color: #0284c7; color: #ffffff; }

        .arr-pills { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; }
        .arr-pill {
            padding: 0.45rem 0.85rem;
            border-radius: 0.5rem;
            font-size: 0.78rem;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.15s ease;
        }
        .arr-pill:hover { background: #f8fafc; border-color: #94a3b8; }
        .arr-pill.is-active { background: #0f172a; border-color: #0f172a; color: #ffffff; }
        .dark .arr-pill { background: #0f172a; border-color: #334155; color: #cbd5e1; }
        .dark .arr-pill:hover { background: #1e293b; }
        .dark .arr-pill.is-active { background: #0284c7; border-color: #0284c7; color: #ffffff; }

        .arr-pill-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.1rem 0.4rem;
            border-radius: 0.35rem;
            background: rgba(100, 116, 139, 0.15);
        }
        .arr-pill.is-active .arr-pill-badge { background: rgba(255, 255, 255, 0.22); }

        .arr-kpis {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
            gap: 0.85rem;
            margin-bottom: 1.15rem;
        }
        .arr-kpi {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.9rem 1.1rem;
        }
        .dark .arr-kpi { background: #0f172a; border-color: #1e293b; }
        .arr-kpi-lbl { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; }
        .dark .arr-kpi-lbl { color: #94a3b8; }
        .arr-kpi-val { font-size: 1.35rem; font-weight: 800; color: #0f172a; margin-top: 0.2rem; font-variant-numeric: tabular-nums; }
        .dark .arr-kpi-val { color: #f8fafc; }
        .arr-kpi-sub { font-size: 0.72rem; color: #64748b; margin-top: 0.15rem; }
        .dark .arr-kpi-sub { color: #94a3b8; }

        .arr-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            overflow: hidden;
            margin-bottom: 1.25rem;
        }
        .dark .arr-card { background: #0f172a; border-color: #1e293b; }

        .arr-card-head {
            padding: 0.85rem 1.15rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .dark .arr-card-head { border-color: #1e293b; }

        .arr-table-wrap { overflow-x: auto; }
        .arr-table { width: 100%; border-collapse: collapse; font-size: 0.78rem; }
        .arr-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.69rem;
            letter-spacing: 0.03em;
            padding: 0.6rem 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .dark .arr-table th { background: #1e293b; color: #cbd5e1; border-color: #334155; }
        .arr-table td {
            padding: 0.55rem 0.5rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            font-variant-numeric: tabular-nums;
            vertical-align: middle;
        }
        .dark .arr-table td { border-color: #1e293b; color: #e2e8f0; }

        .arr-table .col-sticky {
            position: sticky;
            left: 0;
            background: #ffffff;
            z-index: 2;
            min-width: 240px;
            max-width: 310px;
            border-right: 1px solid #e2e8f0;
        }
        .dark .arr-table .col-sticky { background: #0f172a; border-color: #1e293b; }
        .arr-table th.col-sticky { background: #f8fafc; z-index: 3; }
        .dark .arr-table th.col-sticky { background: #1e293b; }

        .arr-cell-btn {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: center;
            width: 100%;
            min-width: 72px;
            padding: 0.25rem 0.35rem;
            border-radius: 0.35rem;
            border: 1px solid transparent;
            cursor: pointer;
            text-align: right;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.12s ease;
        }
        .arr-cell-btn:hover { border-color: #0284c7; }
        .arr-cell-pagado {
            background: rgba(16, 185, 129, 0.13);
            color: #065f46;
        }
        .dark .arr-cell-pagado {
            background: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
        }
        .arr-cell-pendiente {
            background: rgba(245, 158, 11, 0.13);
            color: #92400e;
        }
        .dark .arr-cell-pendiente {
            background: rgba(245, 158, 11, 0.2);
            color: #fcd34d;
        }
        .arr-cell-empty {
            background: transparent;
            color: #94a3b8;
        }
        .dark .arr-cell-empty { color: #475569; }

        .arr-total-row td {
            background: #f1f5f9 !important;
            font-weight: 800;
            color: #0f172a !important;
            border-top: 2px solid #cbd5e1;
        }
        .dark .arr-total-row td {
            background: #1e293b !important;
            color: #f8fafc !important;
            border-top-color: #475569;
        }

        .arr-cat-tag {
            display: inline-block;
            font-size: 0.64rem;
            font-weight: 700;
            padding: 0.1rem 0.4rem;
            border-radius: 0.25rem;
            text-transform: uppercase;
        }
        .arr-cat-arrendamiento { background: #e0f2fe; color: #0369a1; }
        .dark .arr-cat-arrendamiento { background: rgba(2, 132, 199, 0.25); color: #7dd3fc; }
        .arr-cat-telefonia { background: #ede9fe; color: #6d28d9; }
        .dark .arr-cat-telefonia { background: rgba(139, 92, 246, 0.25); color: #c4b5fd; }
        .arr-cat-energia_electrica { background: #fef3c7; color: #b45309; }
        .dark .arr-cat-energia_electrica { background: rgba(245, 158, 11, 0.25); color: #fcd34d; }

        .arr-btn {
            padding: 0.42rem 0.85rem;
            border-radius: 0.45rem;
            font-size: 0.78rem;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .arr-btn:hover { background: #f1f5f9; }
        .dark .arr-btn { background: #1e293b; border-color: #475569; color: #f1f5f9; }
        .dark .arr-btn:hover { background: #334155; }
        .arr-btn-primary { background: #0284c7; border-color: #0284c7; color: #ffffff; }
        .arr-btn-primary:hover { background: #0369a1; }
        .arr-btn-success { background: #059669; border-color: #059669; color: #ffffff; }
        .arr-btn-success:hover { background: #047857; }

        .arr-input, .arr-select {
            padding: 0.42rem 0.65rem;
            border-radius: 0.45rem;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 0.82rem;
        }
        .dark .arr-input, .dark .arr-select {
            background: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }

        .arr-month-th-btn {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            gap: 0.15rem;
            cursor: pointer;
            background: transparent;
            border: none;
            color: inherit;
            font: inherit;
            width: 100%;
        }
        .arr-month-th-btn:hover { color: #0284c7; }
        .arr-dot { width: 7px; height: 7px; border-radius: 9999px; display: inline-block; }
        .arr-dot-pagado { background: #10b981; }
        .arr-dot-parcial { background: #3b82f6; }
        .arr-dot-pendiente { background: #f59e0b; }
        .arr-dot-vacio { background: #cbd5e1; }
        .dark .arr-dot-vacio { background: #475569; }
    </style>

    <div class="arr-wrap">
        {{-- Barra superior: pestañas + selector de año --}}
        <div class="arr-header-bar">
            <div class="arr-tabs">
                <button type="button" wire:click="setTab('mensual')"
                    class="arr-tab {{ $activeTab === 'mensual' ? 'is-active' : '' }}">
                    Control Mensual (Ene–Dic)
                </button>
                <button type="button" wire:click="setTab('resumen')"
                    class="arr-tab {{ $activeTab === 'resumen' ? 'is-active' : '' }}">
                    Resumen Consolidado
                </button>
                <button type="button" wire:click="setTab('contratos')"
                    class="arr-tab {{ $activeTab === 'contratos' ? 'is-active' : '' }}">
                    Espacios y Contratos
                </button>
            </div>

            <div style="display:flex; align-items:center; gap:0.5rem;">
                <label for="arr-anio" style="font-size:0.78rem; font-weight:600; color:#64748b;">Gestión:</label>
                <select id="arr-anio" wire:model.live="anio" class="arr-select">
                    @foreach($years as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- ================= TAB 1: CONTROL MENSUAL ================= --}}
        @if($activeTab === 'mensual')
            {{-- Selector de aeropuertos --}}
            <div class="arr-pills">
                @foreach($aeropuertos as $a)
                    @php $tAero = $totalesPorAero[$a->id]['total'] ?? 0; @endphp
                    <button type="button" wire:click="selectAeropuerto({{ $a->id }})"
                        class="arr-pill {{ $selectedAero && $selectedAero->id === $a->id ? 'is-active' : '' }}">
                        <span>{{ $a->nombre }}</span>
                        <span class="arr-pill-badge">Bs. {{ number_format($tAero, 2) }}</span>
                    </button>
                @endforeach
            </div>

            @if($selectedAero)
                @php
                    $kAero = $totalesPorAero[$selectedAero->id] ?? ['total' => 0, 'pagado' => 0, 'pendiente' => 0];
                    $pctPag = $kAero['total'] > 0 ? round(($kAero['pagado'] / $kAero['total']) * 100, 1) : 0;
                    $mesesConDatos = collect($totalesMesAero)->filter(fn($v) => $v > 0)->count();
                @endphp

                {{-- KPIs del aeropuerto seleccionado --}}
                <div class="arr-kpis">
                    <div class="arr-kpi">
                        <div class="arr-kpi-lbl">{{ $selectedAero->nombre }} ({{ $selectedAero->codigo }}) · {{ $anio }}</div>
                        <div class="arr-kpi-val">Bs. {{ number_format($kAero['total'], 2) }}</div>
                        <div class="arr-kpi-sub">{{ $mesesConDatos }} meses registrados · {{ $espaciosAero->where('activo', true)->count() }} conceptos</div>
                    </div>
                    <div class="arr-kpi">
                        <div class="arr-kpi-lbl">Pagado / Ejecutado</div>
                        <div class="arr-kpi-val" style="color:#059669;">Bs. {{ number_format($kAero['pagado'], 2) }}</div>
                        <div class="arr-kpi-sub">{{ $pctPag }}% del total anual</div>
                    </div>
                    <div class="arr-kpi">
                        <div class="arr-kpi-lbl">Pendiente / Proyectado</div>
                        <div class="arr-kpi-val" style="color:#d97706;">Bs. {{ number_format($kAero['pendiente'], 2) }}</div>
                        <div class="arr-kpi-sub">{{ round(100 - $pctPag, 1) }}% pendiente de pago</div>
                    </div>
                </div>

                {{-- Panel de edición mensual independiente (al hacer clic en un mes) --}}
                @if($editingMes && $this->canEdit())
                    <div class="arr-card" style="border-color:#0284c7; border-width:2px;">
                        <div class="arr-card-head" style="background:rgba(2,132,199,0.06);">
                            <div>
                                <div style="font-weight:800; font-size:0.95rem;">
                                    Editar {{ $meses[$editingMes] }} {{ $anio }} — {{ $selectedAero->nombre }}
                                </div>
                                <div style="font-size:0.74rem; color:#64748b;">
                                    Cada mes se guarda de forma independiente. Deja vacío o en 0 si el servicio no aplicó ese mes.
                                </div>
                            </div>
                            <div style="display:flex; flex-wrap:wrap; gap:0.45rem;">
                                <button type="button" wire:click="fillFixedForMonth" class="arr-btn">
                                    Precargar cánones fijos
                                </button>
                                <button type="button" wire:click="markEditingMonthPaid" class="arr-btn">
                                    Marcar todo Pagado
                                </button>
                                <button type="button" wire:click="saveMonth" class="arr-btn arr-btn-primary">
                                    Guardar {{ $meses[$editingMes] }}
                                </button>
                                <button type="button" wire:click="closeMonthEditor" class="arr-btn">
                                    Cerrar
                                </button>
                            </div>
                        </div>

                        <div class="arr-table-wrap">
                            <table class="arr-table">
                                <thead>
                                    <tr>
                                        <th style="text-align:left; padding-left:1rem;">Concepto / Espacio</th>
                                        <th style="text-align:right;">Canon Fijo Ref.</th>
                                        <th style="text-align:right; width:150px;">Monto {{ $mesesCorto[$editingMes] }} (Bs.)</th>
                                        <th style="text-align:center; width:135px;">Estado</th>
                                        <th style="text-align:left;">Observaciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($monthForm as $espId => $row)
                                        <tr>
                                            <td style="padding-left:1rem;">
                                                <div style="font-weight:600;">{{ $row['objeto'] }}</div>
                                                <span class="arr-cat-tag arr-cat-{{ $row['categoria'] }}">
                                                    {{ $categorias[$row['categoria']] ?? $row['categoria'] }}
                                                </span>
                                            </td>
                                            <td style="text-align:right; color:#64748b;">
                                                @if($row['es_variable'])
                                                    Variable
                                                @else
                                                    Bs. {{ number_format($row['monto_fijo'], 2) }}
                                                @endif
                                            </td>
                                            <td style="text-align:right;">
                                                <input type="text"
                                                    wire:model="monthForm.{{ $espId }}.monto_bs"
                                                    class="arr-input"
                                                    style="width:130px; text-align:right; font-weight:700;"
                                                    placeholder="0.00">
                                            </td>
                                            <td style="text-align:center;">
                                                <select wire:model="monthForm.{{ $espId }}.estado" class="arr-select" style="width:120px;">
                                                    <option value="pendiente">Pendiente</option>
                                                    <option value="pagado">Pagado</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text"
                                                    wire:model="monthForm.{{ $espId }}.observaciones"
                                                    class="arr-input"
                                                    style="width:100%; min-width:160px;"
                                                    placeholder="Ej. Nro. factura, prorrateo...">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Matriz Mensual Independiente (Ene - Dic) --}}
                <div class="arr-card">
                    <div class="arr-card-head">
                        <div>
                            <div style="font-weight:800; font-size:0.95rem;">
                                {{ $selectedAero->nombre_oficial ?? $selectedAero->nombre }} — Gestión {{ $anio }}
                            </div>
                            <div style="font-size:0.74rem; color:#64748b; display:flex; flex-wrap:wrap; gap:0.85rem; margin-top:0.2rem;">
                                <span><span class="arr-dot arr-dot-pagado"></span> Pagado</span>
                                <span><span class="arr-dot arr-dot-pendiente"></span> Pendiente</span>
                                <span><span class="arr-dot arr-dot-vacio"></span> Sin registro</span>
                                @if($this->canEdit())
                                    <span>· Haz clic en cualquier mes para editar sus importes independientes</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="arr-table-wrap">
                        <table class="arr-table">
                            <thead>
                                <tr>
                                    <th class="col-sticky" style="text-align:left; padding-left:1rem;">Objeto / Concepto</th>
                                    @for($m = 1; $m <= 12; $m++)
                                        <th style="text-align:right;">
                                            @if($this->canEdit())
                                                <button type="button" wire:click="openMonthEditor({{ $m }})"
                                                    class="arr-month-th-btn" title="Editar {{ $meses[$m] }} {{ $anio }}">
                                                    <span>{{ $mesesCorto[$m] }}</span>
                                                    <span class="arr-dot arr-dot-{{ $mesEstadoAero[$m] }}"></span>
                                                </button>
                                            @else
                                                <span>{{ $mesesCorto[$m] }}</span>
                                            @endif
                                        </th>
                                    @endfor
                                    <th style="text-align:right; padding-right:1rem;">Total {{ $anio }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($espaciosAero as $esp)
                                    @if(!$esp->activo && ($totalesFila[$esp->id] ?? 0) <= 0)
                                        @continue
                                    @endif
                                    <tr>
                                        <td class="col-sticky" style="padding-left:1rem;">
                                            <div style="font-weight:600; line-height:1.25;">{{ $esp->objeto }}</div>
                                            <div style="margin-top:0.2rem; display:flex; align-items:center; gap:0.4rem;">
                                                <span class="arr-cat-tag arr-cat-{{ $esp->categoria }}">
                                                    {{ $categorias[$esp->categoria] ?? $esp->categoria }}
                                                </span>
                                                @if((float)$esp->descuento_pct > 0)
                                                    <span style="font-size:0.66rem; color:#0284c7; font-weight:700;">
                                                        -{{ number_format((float)$esp->descuento_pct, 0) }}% desc.
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        @for($m = 1; $m <= 12; $m++)
                                            @php $cell = $matriz[$esp->id][$m] ?? null; @endphp
                                            <td style="text-align:right; padding:0.35rem 0.25rem;">
                                                @if($this->canEdit())
                                                    <button type="button" wire:click="openMonthEditor({{ $m }})"
                                                        class="arr-cell-btn {{ $cell ? ($cell->estado === 'pagado' ? 'arr-cell-pagado' : 'arr-cell-pendiente') : 'arr-cell-empty' }}"
                                                        title="{{ $meses[$m] }}: {{ $cell ? ('Bs. ' . number_format($cell->monto_bs, 2) . ' (' . ucfirst($cell->estado) . ')') : 'Sin registro - clic para cargar' }}">
                                                        @if($cell)
                                                            <span>{{ number_format((float)$cell->monto_bs, 2) }}</span>
                                                        @else
                                                            <span>—</span>
                                                        @endif
                                                    </button>
                                                @else
                                                    <div class="arr-cell-btn {{ $cell ? ($cell->estado === 'pagado' ? 'arr-cell-pagado' : 'arr-cell-pendiente') : 'arr-cell-empty' }}" style="cursor:default;">
                                                        {{ $cell ? number_format((float)$cell->monto_bs, 2) : '—' }}
                                                    </div>
                                                @endif
                                            </td>
                                        @endfor
                                        <td style="text-align:right; font-weight:800; padding-right:1rem; white-space:nowrap;">
                                            Bs. {{ number_format($totalesFila[$esp->id] ?? 0, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="14" style="text-align:center; padding:2rem; color:#64748b;">
                                            No hay espacios configurados en este aeropuerto.
                                        </td>
                                    </tr>
                                @endforelse
                                <tr class="arr-total-row">
                                    <td class="col-sticky" style="padding-left:1rem;">TOTAL MENSUAL (BS.)</td>
                                    @for($m = 1; $m <= 12; $m++)
                                        <td style="text-align:right; padding-right:0.45rem;">
                                            {{ $totalesMesAero[$m] > 0 ? number_format($totalesMesAero[$m], 2) : '—' }}
                                        </td>
                                    @endfor
                                    <td style="text-align:right; padding-right:1rem; white-space:nowrap;">
                                        Bs. {{ number_format($kAero['total'], 2) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif

        {{-- ================= TAB 2: RESUMEN CONSOLIDADO ================= --}}
        @if($activeTab === 'resumen')
            <div class="arr-kpis">
                <div class="arr-kpi">
                    <div class="arr-kpi-lbl">Total Arrendamientos {{ $anio }}</div>
                    <div class="arr-kpi-val">Bs. {{ number_format($resumenGlobal['total'], 2) }}</div>
                    <div class="arr-kpi-sub">{{ $aeropuertos->count() }} aeropuertos activos</div>
                </div>
                <div class="arr-kpi">
                    <div class="arr-kpi-lbl">Espacios Comerciales</div>
                    <div class="arr-kpi-val">Bs. {{ number_format($resumenGlobal['arrendamiento'], 2) }}</div>
                    <div class="arr-kpi-sub">Oficinas, counters, SAT, publicidad</div>
                </div>
                <div class="arr-kpi">
                    <div class="arr-kpi-lbl">Energía Eléctrica + Telefonía</div>
                    <div class="arr-kpi-val">Bs. {{ number_format($resumenGlobal['energia_electrica'] + $resumenGlobal['telefonia'], 2) }}</div>
                    <div class="arr-kpi-sub">Luz: Bs. {{ number_format($resumenGlobal['energia_electrica'], 2) }} · Tel: Bs. {{ number_format($resumenGlobal['telefonia'], 2) }}</div>
                </div>
                <div class="arr-kpi">
                    <div class="arr-kpi-lbl">Pagado vs. Pendiente</div>
                    <div class="arr-kpi-val" style="color:#059669;">Bs. {{ number_format($resumenGlobal['pagado'], 2) }}</div>
                    <div class="arr-kpi-sub">Pendiente: Bs. {{ number_format($resumenGlobal['pendiente'], 2) }}</div>
                </div>
            </div>

            {{-- Tabla 1: Total Alquileres por Aeropuerto y Categoría --}}
            <div class="arr-card">
                <div class="arr-card-head">
                    <div style="font-weight:800; font-size:0.95rem;">
                        Consolidado por Aeropuerto y Categoría — {{ $anio }}
                    </div>
                    <div style="display:flex; gap:0.45rem; align-items:center;">
                        <span style="font-size:0.75rem; color:#64748b; font-weight:600;">Estado:</span>
                        <select wire:model.live="filtroEstadoResumen" class="arr-select">
                            <option value="todos">Todos (Pagado + Pendiente)</option>
                            <option value="pagado">Solo Pagado</option>
                            <option value="pendiente">Solo Pendiente</option>
                        </select>
                    </div>
                </div>
                <div class="arr-table-wrap">
                    <table class="arr-table">
                        <thead>
                            <tr>
                                <th style="text-align:left; padding-left:1rem;">Aeropuerto</th>
                                <th style="text-align:right;">Arrendamiento Espacios</th>
                                <th style="text-align:right;">Telefonía</th>
                                <th style="text-align:right;">Energía Eléctrica</th>
                                <th style="text-align:right;">Pagado</th>
                                <th style="text-align:right;">Pendiente</th>
                                <th style="text-align:right; padding-right:1rem;">Total {{ $anio }} (Bs.)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($resumenAeropuertos as $r)
                                <tr>
                                    <td style="padding-left:1rem; font-weight:700;">
                                        <button type="button"
                                            wire:click="selectAeropuerto({{ $r['aeropuerto']->id }}); setTab('mensual')"
                                            style="background:none; border:none; color:inherit; font:inherit; cursor:pointer; text-decoration:underline; text-underline-offset:2px;">
                                            {{ $r['aeropuerto']->nombre }} ({{ $r['aeropuerto']->codigo }})
                                        </button>
                                    </td>
                                    <td style="text-align:right;">{{ number_format($r['arrendamiento'], 2) }}</td>
                                    <td style="text-align:right;">{{ $r['telefonia'] > 0 ? number_format($r['telefonia'], 2) : '—' }}</td>
                                    <td style="text-align:right;">{{ $r['energia_electrica'] > 0 ? number_format($r['energia_electrica'], 2) : '—' }}</td>
                                    <td style="text-align:right; color:#059669; font-weight:600;">{{ number_format($r['pagado'], 2) }}</td>
                                    <td style="text-align:right; color:#d97706; font-weight:600;">{{ number_format($r['pendiente'], 2) }}</td>
                                    <td style="text-align:right; padding-right:1rem; font-weight:800;">Bs. {{ number_format($r['total'], 2) }}</td>
                                </tr>
                            @endforeach
                            <tr class="arr-total-row">
                                <td style="padding-left:1rem;">TOTAL GENERAL {{ $anio }}</td>
                                <td style="text-align:right;">{{ number_format($resumenGlobal['arrendamiento'], 2) }}</td>
                                <td style="text-align:right;">{{ number_format($resumenGlobal['telefonia'], 2) }}</td>
                                <td style="text-align:right;">{{ number_format($resumenGlobal['energia_electrica'], 2) }}</td>
                                <td style="text-align:right;">{{ number_format($resumenGlobal['pagado'], 2) }}</td>
                                <td style="text-align:right;">{{ number_format($resumenGlobal['pendiente'], 2) }}</td>
                                <td style="text-align:right; padding-right:1rem;">Bs. {{ number_format($resumenGlobal['total'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tabla 2: Evolución Mensual Independiente por Aeropuerto --}}
            <div class="arr-card">
                <div class="arr-card-head">
                    <div style="font-weight:800; font-size:0.95rem;">
                        Desglose Mensual Independiente por Aeropuerto — {{ $anio }} (Bs.)
                    </div>
                </div>
                <div class="arr-table-wrap">
                    <table class="arr-table">
                        <thead>
                            <tr>
                                <th class="col-sticky" style="text-align:left; padding-left:1rem;">Aeropuerto</th>
                                @for($m = 1; $m <= 12; $m++)
                                    <th style="text-align:right;">{{ $mesesCorto[$m] }}</th>
                                @endfor
                                <th style="text-align:right; padding-right:1rem;">Total {{ $anio }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($resumenAeropuertos as $aid => $r)
                                <tr>
                                    <td class="col-sticky" style="padding-left:1rem; font-weight:700;">
                                        {{ $r['aeropuerto']->nombre }}
                                    </td>
                                    @for($m = 1; $m <= 12; $m++)
                                        @php $mv = $mensualPorAero[$aid][$m] ?? 0; @endphp
                                        <td style="text-align:right;">{{ $mv > 0 ? number_format($mv, 2) : '—' }}</td>
                                    @endfor
                                    <td style="text-align:right; padding-right:1rem; font-weight:800;">
                                        {{ number_format($r['total'], 2) }}
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="arr-total-row">
                                <td class="col-sticky" style="padding-left:1rem;">TOTAL MENSUAL</td>
                                @for($m = 1; $m <= 12; $m++)
                                    <td style="text-align:right;">{{ $totalesMesGlobal[$m] > 0 ? number_format($totalesMesGlobal[$m], 2) : '—' }}</td>
                                @endfor
                                <td style="text-align:right; padding-right:1rem;">
                                    Bs. {{ number_format($resumenGlobal['total'], 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ================= TAB 3: ESPACIOS Y CONTRATOS ================= --}}
        @if($activeTab === 'contratos')
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem; margin-bottom:1rem;">
                <div class="arr-pills" style="margin-bottom:0;">
                    @foreach($aeropuertos as $a)
                        <button type="button" wire:click="selectAeropuerto({{ $a->id }})"
                            class="arr-pill {{ $selectedAero && $selectedAero->id === $a->id ? 'is-active' : '' }}">
                            {{ $a->nombre }} ({{ $a->codigo }})
                        </button>
                    @endforeach
                </div>
                @if($this->canEdit())
                    <button type="button" wire:click="openNewAeropuerto" class="arr-btn arr-btn-primary">
                        + Nuevo Aeropuerto
                    </button>
                @endif
            </div>

            @if($showAeropuertoForm && $this->canEdit())
                <div class="arr-card" style="padding:1rem;">
                    <div style="font-weight:700; margin-bottom:0.75rem;">Registrar Aeropuerto</div>
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:0.75rem; align-items:end;">
                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Código IATA</label>
                            <input type="text" wire:model="aeroCodigo" class="arr-input" style="width:100%;" placeholder="Ej. RIB" maxlength="10">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Nombre Corto</label>
                            <input type="text" wire:model="aeroNombre" class="arr-input" style="width:100%;" placeholder="Ej. RIBERALTA">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Nombre Oficial (Opcional)</label>
                            <input type="text" wire:model="aeroOficial" class="arr-input" style="width:100%;" placeholder="Aeropuerto Cap. Selin Zeitun López">
                        </div>
                        <div style="display:flex; gap:0.5rem;">
                            <button type="button" wire:click="saveAeropuerto" class="arr-btn arr-btn-success">Guardar</button>
                            <button type="button" wire:click="$set('showAeropuertoForm', false)" class="arr-btn">Cancelar</button>
                        </div>
                    </div>
                </div>
            @endif

            @if($selectedAero)
                @if($this->canEdit())
                    <div class="arr-card" style="padding:1rem;">
                        <div style="font-weight:700; margin-bottom:0.25rem;">
                            {{ $editingEspacioId ? 'Editar Contrato / Espacio' : 'Agregar Espacio en ' . $selectedAero->nombre }}
                        </div>
                        <div style="font-size:0.74rem; color:#64748b; margin-bottom:0.85rem;">
                            Los cambios de canon solo aplican al precargar meses nuevos; los registros mensuales históricos no se modifican.
                        </div>
                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap:0.75rem; align-items:end;">
                            <div style="grid-column: span 2;">
                                <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Objeto / Descripción</label>
                                <input type="text" wire:model="espObjeto" class="arr-input" style="width:100%;" placeholder="Ej. OFICINA ADMINISTRATIVA">
                            </div>
                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Categoría</label>
                                <select wire:model="espCategoria" class="arr-select" style="width:100%;">
                                    @foreach($categorias as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Canon Base (Bs.)</label>
                                <input type="text" wire:model.live="espCanonBase" class="arr-input" style="width:100%; text-align:right;">
                            </div>
                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Descuento (%)</label>
                                <input type="text" wire:model.live="espDescuentoPct" class="arr-input" style="width:100%; text-align:right;">
                            </div>
                            <div>
                                <label style="display:block; font-size:0.75rem; font-weight:600; margin-bottom:0.25rem;">Canon Neto Mensual (Bs.)</label>
                                <input type="text" wire:model="espMontoFijo" class="arr-input" style="width:100%; text-align:right; font-weight:700;" {{ $espEsVariable ? 'disabled' : '' }}>
                            </div>
                            <div style="display:flex; align-items:center; gap:0.5rem; padding-bottom:0.35rem;">
                                <input type="checkbox" id="esp-var" wire:model.live="espEsVariable">
                                <label for="esp-var" style="font-size:0.78rem; font-weight:600;">Monto variable (ej. luz)</label>
                            </div>
                            <div style="display:flex; gap:0.5rem;">
                                <button type="button" wire:click="saveEspacio" class="arr-btn arr-btn-primary">
                                    {{ $editingEspacioId ? 'Actualizar' : 'Agregar' }}
                                </button>
                                @if($editingEspacioId)
                                    <button type="button" wire:click="resetEspacioForm" class="arr-btn">Cancelar</button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <div class="arr-card">
                    <div class="arr-card-head">
                        <div style="font-weight:800; font-size:0.95rem;">
                            Contratos configurados en {{ $selectedAero->nombre }} ({{ $espaciosAero->count() }})
                        </div>
                    </div>
                    <div class="arr-table-wrap">
                        <table class="arr-table">
                            <thead>
                                <tr>
                                    <th style="text-align:left; padding-left:1rem;">Objeto</th>
                                    <th style="text-align:left;">Categoría</th>
                                    <th style="text-align:right;">Canon Base</th>
                                    <th style="text-align:right;">Desc. %</th>
                                    <th style="text-align:right;">Canon Neto Mensual</th>
                                    <th style="text-align:center;">Tipo</th>
                                    <th style="text-align:center;">Estado</th>
                                    @if($this->canEdit())
                                        <th style="text-align:right; padding-right:1rem;">Acciones</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($espaciosAero as $esp)
                                    <tr>
                                        <td style="padding-left:1rem; font-weight:600;">{{ $esp->objeto }}</td>
                                        <td>
                                            <span class="arr-cat-tag arr-cat-{{ $esp->categoria }}">
                                                {{ $categorias[$esp->categoria] ?? $esp->categoria }}
                                            </span>
                                        </td>
                                        <td style="text-align:right;">{{ $esp->es_variable ? '—' : number_format((float)$esp->canon_base_bs, 2) }}</td>
                                        <td style="text-align:right;">{{ (float)$esp->descuento_pct > 0 ? number_format((float)$esp->descuento_pct, 0) . '%' : '0%' }}</td>
                                        <td style="text-align:right; font-weight:700;">
                                            {{ $esp->es_variable ? 'Variable' : ('Bs. ' . number_format((float)$esp->monto_mensual_fijo_bs, 2)) }}
                                        </td>
                                        <td style="text-align:center;">{{ $esp->es_variable ? 'Variable' : 'Fijo' }}</td>
                                        <td style="text-align:center;">
                                            <span style="font-size:0.72rem; font-weight:700; color:{{ $esp->activo ? '#059669' : '#dc2626' }};">
                                                {{ $esp->activo ? 'Activo' : 'Inactivo' }}
                                            </span>
                                        </td>
                                        @if($this->canEdit())
                                            <td style="text-align:right; padding-right:1rem; white-space:nowrap;">
                                                <button type="button" wire:click="editEspacio({{ $esp->id }})" class="arr-btn" style="padding:0.25rem 0.55rem; font-size:0.72rem;">Editar</button>
                                                <button type="button" wire:click="toggleEspacioActivo({{ $esp->id }})" class="arr-btn" style="padding:0.25rem 0.55rem; font-size:0.72rem;">
                                                    {{ $esp->activo ? 'Desactivar' : 'Activar' }}
                                                </button>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
