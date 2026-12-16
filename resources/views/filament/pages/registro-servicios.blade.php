<x-filament-panels::page>
    <style>
        .sat-reg-wrap { font-family: 'Inter', sans-serif; }

        .sat-reg-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 1.15rem 1.25rem;
            margin-bottom: 1rem;
        }
        .dark .sat-reg-panel {
            background: #0f172a;
            border-color: #1e293b;
        }

        /* Barra de días del mes */
        .sat-days-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.9rem 1.15rem;
            margin-bottom: 1.25rem;
        }
        .dark .sat-days-bar {
            background: #0f172a;
            border-color: #1e293b;
        }

        .sat-days-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }

        .sat-days-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 0.3rem;
        }

        .sat-day-btn {
            min-width: 2.1rem;
            height: 2rem;
            padding: 0 0.35rem;
            border-radius: 0.4rem;
            font-size: 0.76rem;
            font-weight: 600;
            font-family: 'JetBrains Mono', monospace;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #475569;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .sat-day-btn:hover { background: #e2e8f0; color: #0f172a; }
        .sat-day-btn.has-data {
            background: #dcfce7;
            border-color: #86efac;
            color: #166534;
            font-weight: 700;
        }
        .sat-day-btn.is-selected {
            background: #1d4ed8 !important;
            border-color: #1d4ed8 !important;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(29, 78, 216, 0.35);
        }
        .dark .sat-day-btn {
            background: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        .dark .sat-day-btn:hover { background: #334155; color: #f8fafc; }
        .dark .sat-day-btn.has-data {
            background: rgba(22, 101, 52, 0.35);
            border-color: #22c55e;
            color: #86efac;
        }

        .sat-nav-btn {
            padding: 0.35rem 0.7rem;
            border-radius: 0.4rem;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
        }
        .sat-nav-btn:hover { background: #f1f5f9; }
        .dark .sat-nav-btn {
            background: #1e293b;
            border-color: #334155;
            color: #cbd5e1;
        }
        .dark .sat-nav-btn:hover { background: #334155; }

        .sat-month-pill {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.3rem 0.75rem;
            border-radius: 999px;
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            font-family: 'JetBrains Mono', monospace;
        }
        .dark .sat-month-pill {
            background: rgba(30, 58, 138, 0.35);
            color: #93c5fd;
            border-color: #1d4ed8;
        }

        /* Tabla Planilla */
        .planilla-card {
            background: #ffffff;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .dark .planilla-card {
            background: #0f172a;
            border-color: #1e293b;
        }
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }
        .planilla-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.84rem;
        }
        .planilla-table th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.05em;
            padding: 0.7rem 0.85rem;
            text-align: left;
            white-space: nowrap;
        }
        .dark .planilla-table th {
            background: #020617;
            color: #e2e8f0;
        }
        .planilla-table td {
            padding: 0.6rem 0.85rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }
        .dark .planilla-table td {
            border-bottom-color: #1e293b;
            color: #e2e8f0;
        }

        .cat-header {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.76rem;
            padding: 0.6rem 0.85rem !important;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1 !important;
        }
        .dark .cat-header {
            background: #1e293b;
            color: #f8fafc;
            border-color: #334155 !important;
        }

        .cat-subtotal-pill {
            font-size: 0.72rem;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
            padding: 0.18rem 0.65rem;
            border-radius: 0.375rem;
            background: #ffffff;
            color: #1e3a8a;
            border: 1px solid #cbd5e1;
            display: inline-flex;
            gap: 0.45rem;
            align-items: center;
        }
        .dark .cat-subtotal-pill {
            background: #0f172a;
            color: #93c5fd;
            border-color: #334155;
        }

        .var-badge {
            display: inline-block;
            margin-left: 0.4rem;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.08rem 0.4rem;
            border-radius: 0.3rem;
            background: #fef3c7;
            color: #92400e;
            text-transform: uppercase;
        }
        .dark .var-badge {
            background: rgba(217, 119, 6, 0.25);
            color: #fcd34d;
        }

        .qty-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
            border-radius: 0.375rem;
            cursor: pointer;
            user-select: none;
            border: 1px solid #cbd5e1;
        }
        .qty-btn:hover { background: #e2e8f0; }
        .dark .qty-btn {
            background: #1e293b;
            color: #cbd5e1;
            border-color: #475569;
        }
        .dark .qty-btn:hover { background: #334155; }

        .qty-input {
            width: 4.1rem;
            height: 2rem;
            text-align: center;
            border-radius: 0.375rem;
            border: 1px solid #cbd5e1;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            font-size: 0.85rem;
            background: #ffffff;
            color: #0f172a;
        }
        .dark .qty-input {
            background: #020617;
            border-color: #475569;
            color: #f8fafc;
        }

        .amount-input {
            width: 6.2rem;
            height: 2rem;
            text-align: right;
            border-radius: 0.375rem;
            border: 1px solid #93c5fd;
            padding: 0 0.45rem;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            font-size: 0.84rem;
            background: #ffffff;
            color: #1d4ed8;
        }
        .dark .amount-input {
            background: #020617;
            border-color: #3b82f6;
            color: #93c5fd;
        }

        .intl-input {
            width: 5.5rem;
            height: 2rem;
            text-align: right;
            border-radius: 0.375rem;
            border: 1px solid #c084fc;
            padding: 0 0.45rem;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            font-size: 0.84rem;
            background: #ffffff;
            color: #7e22ce;
        }
        .dark .intl-input {
            background: #020617;
            border-color: #a855f7;
            color: #d8b4fe;
        }

        .obs-input {
            width: 100%;
            height: 2rem;
            border-radius: 0.375rem;
            border: 1px solid #cbd5e1;
            padding: 0 0.6rem;
            font-size: 0.8rem;
            background: #ffffff;
            color: #0f172a;
        }
        .dark .obs-input {
            background: #020617;
            border-color: #475569;
            color: #f8fafc;
        }

        .bs-live-cell {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            text-align: right;
            white-space: nowrap;
            color: #0f172a;
        }
        .dark .bs-live-cell { color: #e2e8f0; }

        .footer-panel {
            background: #f8fafc;
            border-top: 2px solid #e2e8f0;
            padding: 1rem 1.25rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
        }
        .dark .footer-panel {
            background: #020617;
            border-top-color: #1e293b;
        }

        .btn-save {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: #1d4ed8;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.6rem 1.35rem;
            border-radius: 0.5rem;
            cursor: pointer;
            border: none;
        }
        .btn-save:hover { background: #1e40af; }

        .btn-del {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: #dc2626;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.6rem 1.15rem;
            border-radius: 0.5rem;
            cursor: pointer;
            border: none;
        }
        .btn-del:hover { background: #b91c1c; }

        .sat-muted { font-size: 0.78rem; color: #64748b; }
        .dark .sat-muted { color: #94a3b8; }

        .sat-cat-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            padding: 0.75rem 1rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .dark .sat-cat-tabs {
            background: #020617;
            border-color: #1e293b;
        }
        .sat-cat-tab {
            padding: 0.35rem 0.75rem;
            border-radius: 0.45rem;
            font-size: 0.78rem;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .sat-cat-tab:hover { background: #f1f5f9; }
        .sat-cat-tab.is-active {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }
        .dark .sat-cat-tab {
            background: #0f172a;
            border-color: #334155;
            color: #cbd5e1;
        }
        .dark .sat-cat-tab:hover { background: #1e293b; }
        .dark .sat-cat-tab.is-active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        .sat-cat-tab-badge {
            font-size: 0.68rem;
            padding: 0.05rem 0.38rem;
            border-radius: 999px;
            background: #dbeafe;
            color: #1e40af;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
        }
        .sat-cat-tab.is-active .sat-cat-tab-badge {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }
        .dark .sat-cat-tab-badge {
            background: #1e3a8a;
            color: #93c5fd;
        }
    </style>

    <div class="sat-reg-wrap">
        <!-- Selector Regional + Fecha + TC Diario -->
        <div class="sat-reg-panel">
            {{ $this->form }}

            @if($canEdit && $regionalSeleccionada && $fecha)
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox"
                               wire:model="sincronizarTcDia"
                               class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500" />
                        <span>Guardar este Tipo de Cambio como TC oficial del día <strong>{{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }}</strong> para todas las regionales</span>
                    </label>

                    <a href="{{ \App\Filament\Pages\ConfiguracionSAT::getUrl() }}"
                       class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                        Configurar tarifas de {{ $regionalSeleccionada->name }}
                    </a>
                </div>
            @endif
        </div>

        <!-- Barra rápida de días del mes -->
        @if($regionalSeleccionada && $fecha)
            <div class="sat-days-bar">
                <div class="sat-days-header">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="stepDay(-1)" class="sat-nav-btn">&larr; Anterior</button>
                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">
                            {{ $regionalSeleccionada->name }} &middot; {{ $mesLabel }}
                        </span>
                        <button type="button" wire:click="stepDay(1)" class="sat-nav-btn">Siguiente &rarr;</button>
                        @if($exists)
                            <span class="text-xs font-semibold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                Día guardado
                            </span>
                        @else
                            <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                Sin registro aún
                            </span>
                        @endif
                    </div>

                    <div class="sat-month-pill">
                        Mes acumulado ({{ $diasCargadosCount }} d): Bs. {{ number_format($totalMesBob, 2) }}
                    </div>
                </div>

                <div class="sat-days-grid">
                    @foreach($diasMes as $dItem)
                        <button type="button"
                                wire:click="selectDate('{{ $dItem['date'] }}')"
                                title="{{ $dItem['has_data'] ? 'Día ' . $dItem['day'] . ': Bs. ' . number_format($dItem['total_bob'], 2) . ' (TC ' . number_format($dItem['tc'], 2) . ')' : 'Día ' . $dItem['day'] . ': sin registro' }}"
                                class="sat-day-btn {{ $dItem['has_data'] ? 'has-data' : '' }} {{ $selectedDay === $dItem['day'] ? 'is-selected' : '' }}">
                            {{ $dItem['day'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Planilla Diaria de Servicios de la Regional -->
        @if($regionalSeleccionada && $fecha)
            @php
                $isInternational = $regionalSeleccionada->isInternational();
                $colspan = $isInternational ? 7 : 6;
            @endphp

            <div wire:key="sat-planilla-{{ $regionalSeleccionada->id }}-{{ $fecha }}"
                 x-data="{
                     selectedCat: 'all',
                     tarifas: @js($tarifasEfectivas),
                     monedas: @js($monedasEfectivas),
                     isInt: {{ $isInternational ? 'true' : 'false' }},
                     getCategoryActiveCount(serviceIds) {
                         let count = 0;
                         serviceIds.forEach((id) => {
                             let c = this.getRowCalc(id);
                             let qty = parseFloat($wire.cantidades?.[id]) || 0;
                             if (qty > 0 || c.bob > 0) count++;
                         });
                         return count;
                     },
                     getTc() {
                         let val = parseFloat($wire.data?.tipo_cambio ?? $wire.tipo_cambio);
                         return isNaN(val) || val <= 0 ? 11.92 : val;
                     },
                     getRowCalc(id) {
                         let tc = this.getTc();
                         let qty = parseFloat($wire.cantidades?.[id]) || 0;
                         let impInt = this.isInt ? (parseFloat($wire.importes_internacional?.[id]) || 0) : 0;
                         let price = parseFloat(this.tarifas[id]) || 0;
                         let currency = this.monedas[id] || 'USD';
                         let rawBob = $wire.importes_manuales?.[id];
                         let hasDirectBob = (rawBob !== undefined && rawBob !== '' && rawBob !== null && !isNaN(parseFloat(rawBob)));

                         let bobNac = 0;
                         if (hasDirectBob) {
                             bobNac = parseFloat(rawBob);
                         } else if (qty > 0 && price > 0) {
                             bobNac = currency === 'USD' ? (qty * price * tc) : (qty * price);
                         }

                         let bobCents = Math.round(bobNac * 100) + Math.round(impInt * 100);
                         let bobTotal = bobCents / 100;
                         let usdTotal = tc > 0 ? Math.round((bobTotal / tc) * 100) / 100 : 0;
                         return { usd: usdTotal, bob: bobTotal, bobCents: bobCents };
                     },
                     getTotals() {
                         let totalBobCents = 0;
                         let totalUsdCents = 0;
                         let allIds = new Set([
                             ...Object.keys(this.tarifas || {}),
                             ...Object.keys($wire.cantidades || {}),
                             ...Object.keys($wire.importes_manuales || {}),
                             ...Object.keys($wire.importes_internacional || {})
                         ]);
                         allIds.forEach((id) => {
                             let c = this.getRowCalc(id);
                             totalBobCents += c.bobCents;
                             totalUsdCents += Math.round(c.usd * 100);
                         });
                         return { usd: totalUsdCents / 100, bob: totalBobCents / 100 };
                     },
                     getCategoryTotal(serviceIds) {
                         let totalBobCents = 0;
                         let totalUsdCents = 0;
                         serviceIds.forEach((id) => {
                             let c = this.getRowCalc(id);
                             totalBobCents += c.bobCents;
                             totalUsdCents += Math.round(c.usd * 100);
                         });
                         return { usd: totalUsdCents / 100, bob: totalBobCents / 100 };
                     },
                     updateSuggestedAmount(id) {
                         let tc = this.getTc();
                         let qty = parseFloat($wire.cantidades?.[id]) || 0;
                         let price = parseFloat(this.tarifas[id]) || 0;
                         let currency = this.monedas[id] || 'USD';
                         if (qty > 0 && price > 0) {
                             let suggestedBob = currency === 'USD' ? (qty * price * tc) : (qty * price);
                             $wire.importes_manuales[id] = (Math.round(suggestedBob * 100) / 100).toFixed(2);
                         } else if (qty === 0) {
                             $wire.importes_manuales[id] = '';
                         }
                     },
                     recalculateUsdWithTc() {
                         let tc = this.getTc();
                         Object.keys(this.tarifas || {}).forEach((id) => {
                             if ((this.monedas[id] || 'USD') !== 'USD') return;
                             let qty = parseFloat($wire.cantidades?.[id]) || 0;
                             let price = parseFloat(this.tarifas[id]) || 0;
                             if (qty > 0 && price > 0) {
                                 $wire.importes_manuales[id] = (Math.round(qty * price * tc * 100) / 100).toFixed(2);
                             }
                         });
                     },
                     increment(id) {
                         let current = parseFloat($wire.cantidades?.[id]) || 0;
                         $wire.cantidades[id] = Math.round((current + 1) * 100) / 100;
                         this.updateSuggestedAmount(id);
                     },
                     decrement(id) {
                         let current = parseFloat($wire.cantidades?.[id]) || 0;
                         if (current > 0) {
                             let next = Math.max(0, Math.round((current - 1) * 100) / 100);
                             $wire.cantidades[id] = next === 0 ? '' : next;
                             this.updateSuggestedAmount(id);
                         }
                     },
                     fmt(n) {
                         return (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                     }
                 }">

                <div class="planilla-card">
                    @if($categorias->isEmpty())
                        <div class="p-8 text-center">
                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                                Esta regional aún no tiene servicios activos configurados.
                            </p>
                            <a href="{{ \App\Filament\Pages\ConfiguracionSAT::getUrl() }}"
                               class="text-sm font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                Ir a Configuración SAT para activar servicios en {{ $regionalSeleccionada->name }}
                            </a>
                        </div>
                    @else
                        @if($categorias->count() > 1)
                            @php
                                $shortCatName = function (string $name): string {
                                    $u = mb_strtoupper($name);
                                    if (str_contains($u, 'ROYAL')) return 'Royalty';
                                    if (str_contains($u, 'ATERRIZAJE')) return 'Aterrizajes';
                                    if (str_contains($u, 'RUTA')) return 'Rutas';
                                    if (str_contains($u, 'CARGA')) return 'Carga';
                                    if (str_contains($u, 'ASISTENCIA')) return 'Asistencia en Tierra';
                                    return $name;
                                };
                            @endphp
                            <div class="sat-cat-tabs">
                                <button type="button"
                                        @click="selectedCat = 'all'"
                                        :class="selectedCat === 'all' ? 'is-active' : ''"
                                        class="sat-cat-tab">
                                    <span>Todas</span>
                                </button>
                                @foreach($categorias as $catTab)
                                    @php $tabIds = $catTab->services->pluck('id')->values()->all(); @endphp
                                    <button type="button"
                                            @click="selectedCat = {{ $catTab->id }}"
                                            :class="selectedCat === {{ $catTab->id }} ? 'is-active' : ''"
                                            class="sat-cat-tab">
                                        <span>{{ $shortCatName($catTab->name) }}</span>
                                        <span class="sat-cat-tab-badge"
                                              x-show="getCategoryActiveCount(@js($tabIds)) > 0"
                                              x-text="getCategoryActiveCount(@js($tabIds))"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="planilla-table">
                                <thead>
                                    <tr>
                                        <th style="min-width: 240px;">Servicio SAT ({{ $regionalSeleccionada->name }})</th>
                                        <th style="width: 110px; text-align: right;">Tarifa Regional</th>
                                        <th style="width: 150px; text-align: center;">{{ $isInternational ? 'Cant. Nac.' : 'Cantidad' }}</th>
                                        @if($isInternational)
                                            <th style="width: 120px; text-align: center;">Internac. (Bs.)</th>
                                        @endif
                                        <th style="width: 145px; text-align: center;">Importe (Bs.)</th>
                                        <th style="width: 115px; text-align: right;">Ref. USD</th>
                                        <th style="min-width: 160px;">Observaciones</th>
                                    </tr>
                                </thead>
                                @foreach($categorias as $cat)
                                    @php
                                        $catServiceIds = $cat->services->pluck('id')->values()->all();
                                    @endphp
                                    <tbody x-show="selectedCat === 'all' || selectedCat === {{ $cat->id }}">
                                        <tr>
                                            <td colspan="{{ $colspan }}" class="cat-header">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span>{{ $cat->name }}</span>
                                                    <span class="cat-subtotal-pill">
                                                        <span>USD $ <span x-text="fmt(getCategoryTotal(@js($catServiceIds)).usd)">0.00</span></span>
                                                        <span style="opacity: 0.4;">|</span>
                                                        <span>Bs. <span x-text="fmt(getCategoryTotal(@js($catServiceIds)).bob)">0.00</span></span>
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>

                                        @foreach($cat->services as $s)
                                            @php
                                                $effPrice = $s->effective_unit_price;
                                                $effCurr = $s->effective_currency;
                                                $priceDisp = rtrim(rtrim(number_format($effPrice, 4, '.', ','), '0'), '.');
                                                if (!str_contains($priceDisp, '.')) {
                                                    $priceDisp = number_format($effPrice, 2, '.', ',');
                                                } elseif (strlen(explode('.', $priceDisp)[1]) === 1) {
                                                    $priceDisp .= '0';
                                                }
                                            @endphp
                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                <td class="font-medium">
                                                    {{ $s->name }}
                                                    @if($s->regional_precio_variable)
                                                        <span class="var-badge">Variable</span>
                                                    @endif
                                                </td>

                                                <td class="font-mono font-semibold text-right whitespace-nowrap text-slate-600 dark:text-slate-300">
                                                    {{ $effCurr === 'USD' ? '$' : 'Bs.' }} {{ $priceDisp }}
                                                </td>

                                                <td>
                                                    <div class="flex items-center justify-center gap-1.5">
                                                        @if($canEdit)
                                                            <button type="button" class="qty-btn" @click="decrement('{{ $s->id }}')">−</button>
                                                        @endif
                                                        <input type="text"
                                                               class="qty-input"
                                                               @disabled(!$canEdit)
                                                               x-model="$wire.cantidades['{{ $s->id }}']"
                                                               @input="updateSuggestedAmount('{{ $s->id }}')"
                                                               placeholder="0"
                                                               oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')" />
                                                        @if($canEdit)
                                                            <button type="button" class="qty-btn" @click="increment('{{ $s->id }}')">+</button>
                                                        @endif
                                                    </div>
                                                </td>

                                                @if($isInternational)
                                                    <td>
                                                        <div class="flex items-center justify-center gap-1">
                                                            <input type="text"
                                                                   class="intl-input"
                                                                   @disabled(!$canEdit)
                                                                   x-model="$wire.importes_internacional['{{ $s->id }}']"
                                                                   placeholder="0.00"
                                                                   oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')" />
                                                        </div>
                                                    </td>
                                                @endif

                                                <td>
                                                    <div class="flex items-center justify-center gap-1">
                                                        <span class="text-xs font-mono font-bold text-slate-500 dark:text-slate-400">
                                                            Bs.
                                                        </span>
                                                        <input type="text"
                                                               class="amount-input"
                                                               @disabled(!$canEdit)
                                                               x-model="$wire.importes_manuales['{{ $s->id }}']"
                                                               placeholder="0.00"
                                                               oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')" />
                                                    </div>
                                                </td>

                                                <td class="bs-live-cell">
                                                    <span x-show="getRowCalc('{{ $s->id }}').bob > 0"
                                                          x-text="'$ ' + fmt(getRowCalc('{{ $s->id }}').usd)"></span>
                                                    <span x-show="getRowCalc('{{ $s->id }}').bob <= 0"
                                                          class="text-slate-400 dark:text-slate-600 font-normal">—</span>
                                                </td>

                                                <td>
                                                    <input type="text"
                                                           class="obs-input"
                                                           @disabled(!$canEdit)
                                                           x-model="$wire.observaciones['{{ $s->id }}']"
                                                           placeholder="Nota..." />
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endforeach
                            </table>
                        </div>

                        <!-- Observaciones Generales -->
                        <div class="px-5 py-4 bg-slate-50/60 dark:bg-slate-900/60 border-t border-slate-100 dark:border-slate-800">
                            <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">
                                Observaciones del Día
                            </label>
                            <textarea class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-200 p-2.5 text-sm"
                                      rows="2"
                                      @disabled(!$canEdit)
                                      wire:model="observacionesGeneral"
                                      placeholder="Notas operativas del día (vuelos especiales, prácticas GPU, etc.)..."></textarea>
                        </div>

                        <!-- Footer Totales y Guardar -->
                        <div class="footer-panel">
                            <div class="flex flex-wrap items-center gap-6">
                                <div>
                                    <span class="block text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total del Día (Bs.)</span>
                                    <span class="text-xl font-black text-blue-700 dark:text-blue-400 font-mono">
                                        Bs. <span x-text="fmt(getTotals().bob)">0.00</span>
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-[10px] uppercase font-bold text-slate-400 tracking-wider">Equivalente USD</span>
                                    <span class="text-base font-bold text-slate-600 dark:text-slate-300 font-mono">
                                        $ <span x-text="fmt(getTotals().usd)">0.00</span>
                                    </span>
                                </div>
                                <div class="sat-muted font-mono flex flex-wrap items-center gap-2">
                                    <span>TC aplicado: Bs. <span x-text="getTc().toFixed(4)"></span></span>
                                    @if($canEdit && in_array('USD', $monedasEfectivas, true))
                                        <button type="button"
                                                @click="recalculateUsdWithTc()"
                                                title="Actualiza el importe sugerido en Bs. solo de los servicios en USD usando el TC del día actual"
                                                class="sat-nav-btn">
                                            Recalcular USD con TC
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if($canEdit)
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($exists)
                                        <button type="button"
                                                wire:click="deleteRegistry"
                                                wire:confirm="¿Eliminar completamente el registro SAT del {{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }} en {{ $regionalSeleccionada->name }}?"
                                                class="btn-del">
                                            Eliminar Día
                                        </button>
                                    @endif

                                    <button type="button"
                                            wire:click="save"
                                            wire:loading.attr="disabled"
                                            class="btn-save">
                                        <span wire:loading.remove wire:target="save">Guardar Día SAT</span>
                                        <span wire:loading wire:target="save">Guardando...</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
