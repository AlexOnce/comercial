<x-filament-panels::page>
    <style>
        .sat-cfg-wrap { font-family: 'Inter', sans-serif; }

        .sat-cfg-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .dark .sat-cfg-tabs { border-color: #334155; }

        .sat-cfg-tab {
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
        .sat-cfg-tab:hover { background: #f1f5f9; color: #0f172a; }
        .sat-cfg-tab.is-active {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }
        .dark .sat-cfg-tab {
            background: #0f172a;
            border-color: #334155;
            color: #cbd5e1;
        }
        .dark .sat-cfg-tab:hover { background: #1e293b; color: #f8fafc; }
        .dark .sat-cfg-tab.is-active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .sat-cfg-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            overflow: hidden;
        }
        .dark .sat-cfg-card {
            background: #0f172a;
            border-color: #1e293b;
        }

        .sat-cfg-toolbar {
            padding: 0.9rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .dark .sat-cfg-toolbar { border-color: #1e293b; }

        .sat-reg-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .sat-reg-pill {
            padding: 0.45rem 0.9rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
        }
        .sat-reg-pill:hover { background: #f8fafc; border-color: #94a3b8; }
        .sat-reg-pill.is-active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }
        .dark .sat-reg-pill {
            background: #0f172a;
            border-color: #334155;
            color: #cbd5e1;
        }
        .dark .sat-reg-pill:hover { background: #1e293b; }
        .dark .sat-reg-pill.is-active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .sat-reg-badge {
            font-size: 0.7rem;
            padding: 0.08rem 0.42rem;
            border-radius: 999px;
            background: #e2e8f0;
            color: #334155;
            font-weight: 700;
        }
        .sat-reg-pill.is-active .sat-reg-badge {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }
        .dark .sat-reg-badge {
            background: #1e293b;
            color: #cbd5e1;
        }

        .sat-cfg-input, .sat-cfg-select {
            border: 1px solid #cbd5e1;
            border-radius: 0.4rem;
            padding: 0.4rem 0.65rem;
            font-size: 0.84rem;
            background: #ffffff;
            color: #0f172a;
        }
        .dark .sat-cfg-input, .dark .sat-cfg-select {
            background: #020617;
            border-color: #334155;
            color: #f8fafc;
        }
        .sat-cfg-input:disabled, .sat-cfg-select:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .sat-cfg-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.84rem;
        }
        .sat-cfg-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.65rem 0.9rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        .dark .sat-cfg-table th {
            background: #1e293b;
            color: #94a3b8;
            border-color: #334155;
        }
        .sat-cfg-table td {
            padding: 0.55rem 0.9rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }
        .dark .sat-cfg-table td {
            border-color: #1e293b;
            color: #e2e8f0;
        }
        .sat-cfg-cat-row td {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.5rem 0.9rem;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .dark .sat-cfg-cat-row td {
            background: #1e293b;
            color: #f1f5f9;
            border-color: #334155;
        }
        .sat-cfg-row-inactive td { opacity: 0.55; }

        .sat-cfg-btn-primary {
            background: #1d4ed8;
            color: #ffffff;
            border: none;
            border-radius: 0.45rem;
            padding: 0.48rem 1.05rem;
            font-size: 0.83rem;
            font-weight: 600;
            cursor: pointer;
        }
        .sat-cfg-btn-primary:hover { background: #1e40af; }

        .sat-cfg-btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 0.45rem;
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
        }
        .sat-cfg-btn-secondary:hover { background: #f1f5f9; }
        .dark .sat-cfg-btn-secondary {
            background: #1e293b;
            color: #e2e8f0;
            border-color: #475569;
        }
        .dark .sat-cfg-btn-secondary:hover { background: #334155; }

        .sat-cfg-btn-danger {
            background: transparent;
            color: #dc2626;
            border: 1px solid #fecaca;
            border-radius: 0.45rem;
            padding: 0.35rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
        }
        .dark .sat-cfg-btn-danger {
            color: #f87171;
            border-color: #7f1d1d;
        }

        .sat-quick-box {
            padding: 1rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .dark .sat-quick-box {
            background: #020617;
            border-color: #1e293b;
        }

        .sat-cfg-note { font-size: 0.78rem; color: #64748b; }
        .dark .sat-cfg-note { color: #94a3b8; }

        .sat-cfg-footer {
            padding: 0.9rem 1.25rem;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .dark .sat-cfg-footer {
            background: #020617;
            border-color: #1e293b;
        }
    </style>

    <div class="sat-cfg-wrap">
        <!-- Pestañas Principales -->
        <div class="sat-cfg-tabs">
            <button type="button"
                    wire:click="$set('activeTab', 'tarifas')"
                    class="sat-cfg-tab {{ $activeTab === 'tarifas' ? 'is-active' : '' }}">
                Tarifario por Regional
            </button>
            <button type="button"
                    wire:click="$set('activeTab', 'tipo_cambio')"
                    class="sat-cfg-tab {{ $activeTab === 'tipo_cambio' ? 'is-active' : '' }}">
                Tipo de Cambio Diario
            </button>
            <button type="button"
                    wire:click="$set('activeTab', 'catalogos')"
                    class="sat-cfg-tab {{ $activeTab === 'catalogos' ? 'is-active' : '' }}">
                Catálogos (Servicios · Categorías · Regionales)
            </button>
        </div>

        @if($activeTab === 'tarifas')
            <!-- Selector de Regionales -->
            <div class="sat-reg-pills">
                @foreach($regionals as $reg)
                    <button type="button"
                            wire:click="selectRegional({{ $reg->id }})"
                            class="sat-reg-pill {{ $selectedRegionalId === $reg->id ? 'is-active' : '' }}">
                        <span>{{ $reg->name }}</span>
                        <span class="sat-reg-badge">{{ $reg->activos_count }}</span>
                    </button>
                @endforeach
            </div>

            <div class="sat-cfg-card">
                <div class="sat-cfg-toolbar">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    wire:click="$set('filtroServicios', 'activos')"
                                    class="sat-cfg-tab {{ $filtroServicios === 'activos' ? 'is-active' : '' }}"
                                    style="padding: 0.35rem 0.75rem; font-size: 0.78rem;">
                                Activos en {{ $selectedRegional?->name ?? 'Regional' }}
                            </button>
                            <button type="button"
                                    wire:click="$set('filtroServicios', 'todos')"
                                    class="sat-cfg-tab {{ $filtroServicios === 'todos' ? 'is-active' : '' }}"
                                    style="padding: 0.35rem 0.75rem; font-size: 0.78rem;">
                                Todo el catálogo
                            </button>
                        </div>

                        <input type="text"
                               wire:model.live.debounce.250ms="searchServicio"
                               placeholder="Buscar servicio..."
                               class="sat-cfg-input"
                               style="min-width: 210px;" />
                    </div>

                    @if($canEdit)
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    wire:click="$toggle('showQuickNewService')"
                                    class="sat-cfg-btn-secondary">
                                {{ $showQuickNewService ? 'Cancelar nuevo' : '+ Nuevo Servicio' }}
                            </button>
                            <button type="button"
                                    wire:click="saveRegionalTarifas"
                                    wire:loading.attr="disabled"
                                    class="sat-cfg-btn-primary">
                                <span wire:loading.remove wire:target="saveRegionalTarifas">
                                    Guardar Tarifario {{ $selectedRegional?->name }}
                                </span>
                                <span wire:loading wire:target="saveRegionalTarifas">Guardando...</span>
                            </button>
                        </div>
                    @endif
                </div>

                @if($showQuickNewService && $canEdit)
                    <div class="sat-quick-box">
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-200 mb-3">
                            Nuevo servicio (se agrega al catálogo y se activa en {{ $selectedRegional?->name }})
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Nombre del Servicio</label>
                                <input type="text" wire:model="quickSrvName" placeholder="Ej: SERVICIO EN RUTA (SLTR)" class="sat-cfg-input w-full" />
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Categoría</label>
                                <select wire:model="quickSrvCategoryId" class="sat-cfg-select w-full">
                                    @foreach($allCategorias as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Tarifa</label>
                                <input type="text"
                                       wire:model="quickSrvPrice"
                                       oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')"
                                       class="sat-cfg-input w-full font-mono text-right" />
                            </div>
                            <div class="md:col-span-1">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Moneda</label>
                                <select wire:model="quickSrvCurrency" class="sat-cfg-select w-full">
                                    <option value="BOB">BOB</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                            <div class="md:col-span-2 flex items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                    <input type="checkbox" wire:model="quickSrvVariable" class="rounded border-slate-300 dark:border-slate-600 text-amber-600" />
                                    <span>Variable</span>
                                </label>
                                <button type="button" wire:click="createQuickService" class="sat-cfg-btn-primary">
                                    Agregar
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                <div style="overflow-x: auto;">
                    <table class="sat-cfg-table">
                        <thead>
                            <tr>
                                <th style="width: 72px; text-align: center;">Activo</th>
                                <th>Servicio</th>
                                <th style="width: 150px;">Tarifa Unitaria</th>
                                <th style="width: 110px;">Moneda</th>
                                <th style="width: 135px; text-align: center;">Precio Variable</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categorias as $cat)
                                <tr class="sat-cfg-cat-row">
                                    <td colspan="5">{{ $cat->name }}</td>
                                </tr>
                                @foreach($cat->services as $srv)
                                    @php
                                        $isActive = !empty($tarifaRows[$srv->id]['activo']);
                                    @endphp
                                    <tr wire:key="reg-{{ $selectedRegionalId }}-srv-{{ $srv->id }}"
                                        class="{{ $isActive ? '' : 'sat-cfg-row-inactive' }}">
                                        <td style="text-align: center;">
                                            <input type="checkbox"
                                                   wire:model.live="tarifaRows.{{ $srv->id }}.activo"
                                                   @disabled(!$canEdit)
                                                   class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500" />
                                        </td>
                                        <td class="font-medium">{{ $srv->name }}</td>
                                        <td>
                                            <input type="text"
                                                   wire:model="tarifaRows.{{ $srv->id }}.unit_price"
                                                   @disabled(!$canEdit)
                                                   oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')"
                                                   class="sat-cfg-input font-mono text-right"
                                                   style="width: 125px;" />
                                        </td>
                                        <td>
                                            <select wire:model="tarifaRows.{{ $srv->id }}.currency"
                                                    @disabled(!$canEdit)
                                                    class="sat-cfg-select">
                                                <option value="USD">USD ($)</option>
                                                <option value="BOB">BOB (Bs.)</option>
                                            </select>
                                        </td>
                                        <td style="text-align: center;">
                                            <input type="checkbox"
                                                   wire:model="tarifaRows.{{ $srv->id }}.precio_variable"
                                                   @disabled(!$canEdit)
                                                   title="Permite ajustar el importe directamente al registrar el día"
                                                   class="rounded border-slate-300 dark:border-slate-600 text-amber-600 focus:ring-amber-500" />
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 2rem;" class="sat-cfg-note">
                                        No hay servicios para mostrar con este filtro. Cambia a "Todo el catálogo" para activar servicios.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="sat-cfg-footer">
                    <span class="sat-cfg-note">
                        Solo los servicios marcados como <strong>Activo</strong> aparecen en el Registro Diario de esta regional. Los cambios no alteran días pasados.
                    </span>
                    @if($canEdit)
                        <button type="button" wire:click="saveRegionalTarifas" class="sat-cfg-btn-primary">
                            Guardar Tarifario {{ $selectedRegional?->name }}
                        </button>
                    @endif
                </div>
            </div>

        @elseif($activeTab === 'tipo_cambio')
            <!-- TAB 2: TIPO DE CAMBIO DIARIO -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-5">
                <div class="sat-cfg-card lg:col-span-2 p-5">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 uppercase tracking-wide mb-1">
                        Registrar Tipo de Cambio del Día
                    </h3>
                    <p class="sat-cfg-note mb-4">
                        Se registra una sola vez por fecha y aplica automáticamente a todas las regionales ese día.
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">Fecha</label>
                            <input type="date" wire:model="fxFecha" @disabled(!$canEdit) class="sat-cfg-input w-full" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">TC (Bs. por 1 USD)</label>
                            <input type="text"
                                   wire:model="fxValor"
                                   @disabled(!$canEdit)
                                   placeholder="Ej: 11.92"
                                   oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')"
                                   class="sat-cfg-input w-full font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">Observación (opcional)</label>
                            <input type="text" wire:model="fxObs" @disabled(!$canEdit) placeholder="Ej: Dólar variable NAABOL" class="sat-cfg-input w-full" />
                        </div>
                    </div>

                    @if($canEdit)
                        <div class="mt-4">
                            <button type="button" wire:click="saveDailyFx" class="sat-cfg-btn-primary">
                                Guardar TC del Día
                            </button>
                        </div>
                    @endif
                </div>

                <div class="sat-cfg-card p-5">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 uppercase tracking-wide mb-1">
                        TC de Respaldo
                    </h3>
                    <p class="sat-cfg-note mb-4">
                        Solo se usa si no existe ningún registro previo en el historial diario.
                    </p>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">Valor Respaldo (Bs.)</label>
                    <div class="flex items-center gap-2">
                        <input type="text"
                               wire:model="tcFallback"
                               @disabled(!$canEdit)
                               oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')"
                               class="sat-cfg-input font-mono flex-1" />
                        @if($canEdit)
                            <button type="button" wire:click="saveFallbackTc" class="sat-cfg-btn-primary">
                                Guardar
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <div class="sat-cfg-card">
                <div class="sat-cfg-toolbar">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">Historial Mensual</span>
                        <select wire:model.live="fxYear" class="sat-cfg-select">
                            @foreach($fxYears as $yr)
                                <option value="{{ $yr }}">{{ $yr }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="fxMonth" class="sat-cfg-select">
                            <option value="01">Enero</option>
                            <option value="02">Febrero</option>
                            <option value="03">Marzo</option>
                            <option value="04">Abril</option>
                            <option value="05">Mayo</option>
                            <option value="06">Junio</option>
                            <option value="07">Julio</option>
                            <option value="08">Agosto</option>
                            <option value="09">Septiembre</option>
                            <option value="10">Octubre</option>
                            <option value="11">Noviembre</option>
                            <option value="12">Diciembre</option>
                        </select>
                    </div>
                    <span class="sat-cfg-note">{{ $fxList->count() }} día(s) registrados en este mes</span>
                </div>

                <div style="overflow-x: auto;">
                    <table class="sat-cfg-table">
                        <thead>
                            <tr>
                                <th style="width: 140px;">Fecha</th>
                                <th style="width: 160px;">Tipo de Cambio</th>
                                <th>Observaciones</th>
                                @if($canEdit)
                                    <th style="width: 160px; text-align: right;">Acciones</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($fxList as $fx)
                                <tr wire:key="fx-{{ $fx->id }}">
                                    <td class="font-mono font-semibold">{{ $fx->fecha->format('d/m/Y') }}</td>
                                    <td class="font-mono font-bold text-blue-600 dark:text-blue-400">
                                        Bs. {{ number_format($fx->tipo_cambio, 4) }}
                                    </td>
                                    <td class="sat-cfg-note">{{ $fx->observaciones ?: '—' }}</td>
                                    @if($canEdit)
                                        <td style="text-align: right;">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" wire:click="editDailyFx({{ $fx->id }})" class="sat-cfg-btn-secondary">
                                                    Editar
                                                </button>
                                                <button type="button"
                                                        wire:click="deleteDailyFx({{ $fx->id }})"
                                                        wire:confirm="¿Eliminar el tipo de cambio del {{ $fx->fecha->format('d/m/Y') }}?"
                                                        class="sat-cfg-btn-danger">
                                                    Eliminar
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canEdit ? 4 : 3 }}" style="text-align: center; padding: 2rem;" class="sat-cfg-note">
                                        No hay tipos de cambio cargados para este mes.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        @else
            <!-- TAB 3: CATÁLOGOS INTEGRADOS (SERVICIOS · CATEGORÍAS · REGIONALES) -->
            <div class="sat-reg-pills">
                <button type="button"
                        wire:click="$set('catalogSubTab', 'servicios')"
                        class="sat-reg-pill {{ $catalogSubTab === 'servicios' ? 'is-active' : '' }}">
                    <span>Servicios</span>
                    <span class="sat-reg-badge">{{ $catalogServices->count() }}</span>
                </button>
                <button type="button"
                        wire:click="$set('catalogSubTab', 'categorias')"
                        class="sat-reg-pill {{ $catalogSubTab === 'categorias' ? 'is-active' : '' }}">
                    <span>Categorías</span>
                    <span class="sat-reg-badge">{{ $allCategorias->count() }}</span>
                </button>
                <button type="button"
                        wire:click="$set('catalogSubTab', 'regionales')"
                        class="sat-reg-pill {{ $catalogSubTab === 'regionales' ? 'is-active' : '' }}">
                    <span>Regionales</span>
                    <span class="sat-reg-badge">{{ $regionals->count() }}</span>
                </button>
            </div>

            @if($catalogSubTab === 'servicios')
                <div class="sat-cfg-card">
                    @if($canEdit)
                        <div class="sat-quick-box">
                            <div class="text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-200 mb-3">
                                {{ $editingServiceId ? 'Editar servicio del catálogo' : 'Nuevo servicio en el catálogo global' }}
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                <div class="md:col-span-4">
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Nombre</label>
                                    <input type="text" wire:model="srvName" placeholder="Ej: ESCALERA MANUAL" class="sat-cfg-input w-full" />
                                </div>
                                <div class="md:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Categoría</label>
                                    <select wire:model="srvCategoryId" class="sat-cfg-select w-full">
                                        @foreach($allCategorias as $c)
                                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Ref. Base</label>
                                    <input type="text"
                                           wire:model="srvUnitValue"
                                           oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')"
                                           class="sat-cfg-input w-full font-mono text-right" />
                                </div>
                                <div class="md:col-span-1">
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Mon.</label>
                                    <select wire:model="srvCurrency" class="sat-cfg-select w-full">
                                        <option value="USD">USD</option>
                                        <option value="BOB">BOB</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2 flex items-center gap-1.5">
                                    <button type="button" wire:click="saveService" class="sat-cfg-btn-primary flex-1">
                                        {{ $editingServiceId ? 'Actualizar' : 'Agregar' }}
                                    </button>
                                    @if($editingServiceId)
                                        <button type="button" wire:click="cancelEditService" class="sat-cfg-btn-secondary">
                                            Cancelar
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="sat-cfg-toolbar">
                        <input type="text"
                               wire:model.live.debounce.250ms="catalogSrvSearch"
                               placeholder="Filtrar servicios o categorías..."
                               class="sat-cfg-input"
                               style="min-width: 260px;" />
                        <span class="sat-cfg-note">Los precios reales de operación se definen por aeropuerto en "Tarifario por Regional".</span>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="sat-cfg-table">
                            <thead>
                                <tr>
                                    <th>Servicio</th>
                                    <th>Categoría</th>
                                    <th style="width: 130px; text-align: right;">Ref. Base</th>
                                    @if($canEdit)
                                        <th style="width: 160px; text-align: right;">Acciones</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($catalogServices as $s)
                                    <tr wire:key="cat-srv-{{ $s->id }}">
                                        <td class="font-medium">{{ $s->name }}</td>
                                        <td class="sat-cfg-note">{{ $s->category?->name ?? '—' }}</td>
                                        <td class="font-mono text-right">
                                            {{ $s->currency === 'USD' ? '$' : 'Bs.' }} {{ number_format(floatval($s->unit_value), 2) }}
                                        </td>
                                        @if($canEdit)
                                            <td style="text-align: right;">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="editService({{ $s->id }})" class="sat-cfg-btn-secondary">Editar</button>
                                                    <button type="button"
                                                            wire:click="deleteService({{ $s->id }})"
                                                            wire:confirm="¿Eliminar el servicio {{ $s->name }}?"
                                                            class="sat-cfg-btn-danger">Eliminar</button>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            @elseif($catalogSubTab === 'categorias')
                <div class="sat-cfg-card">
                    @if($canEdit)
                        <div class="sat-quick-box">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                <div class="md:col-span-7">
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                        {{ $editingCategoryId ? 'Editar nombre de categoría' : 'Nueva categoría SAT' }}
                                    </label>
                                    <input type="text" wire:model="catName" placeholder="Ej: SERVICIO DE INSPECCION DE CARGA" class="sat-cfg-input w-full" />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Moneda Base</label>
                                    <select wire:model="catCurrency" class="sat-cfg-select w-full">
                                        <option value="USD">USD ($)</option>
                                        <option value="BOB">BOB (Bs.)</option>
                                    </select>
                                </div>
                                <div class="md:col-span-3 flex items-center gap-1.5">
                                    <button type="button" wire:click="saveCategory" class="sat-cfg-btn-primary flex-1">
                                        {{ $editingCategoryId ? 'Actualizar' : 'Crear Categoría' }}
                                    </button>
                                    @if($editingCategoryId)
                                        <button type="button" wire:click="cancelEditCategory" class="sat-cfg-btn-secondary">Cancelar</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <div style="overflow-x: auto;">
                        <table class="sat-cfg-table">
                            <thead>
                                <tr>
                                    <th>Categoría</th>
                                    <th style="width: 110px;">Moneda Base</th>
                                    <th style="width: 110px; text-align: center;">Servicios</th>
                                    @if($canEdit)
                                        <th style="width: 160px; text-align: right;">Acciones</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allCategorias as $c)
                                    <tr wire:key="cat-{{ $c->id }}">
                                        <td class="font-medium">{{ $c->name }}</td>
                                        <td class="font-mono">{{ $c->currency }}</td>
                                        <td style="text-align: center;" class="font-mono font-semibold">{{ $c->services_count }}</td>
                                        @if($canEdit)
                                            <td style="text-align: right;">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="editCategory({{ $c->id }})" class="sat-cfg-btn-secondary">Editar</button>
                                                    <button type="button"
                                                            wire:click="deleteCategory({{ $c->id }})"
                                                            wire:confirm="¿Eliminar esta categoría?"
                                                            class="sat-cfg-btn-danger">Eliminar</button>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            @else
                <!-- REGIONALES -->
                <div class="sat-cfg-card">
                    @if($canEdit)
                        <div class="sat-quick-box">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                <div class="md:col-span-8">
                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                        {{ $editingRegionalId ? 'Editar nombre de regional' : 'Nueva regional / aeropuerto SAT' }}
                                    </label>
                                    <input type="text" wire:model="regName" placeholder="Ej: RIBERALTA" class="sat-cfg-input w-full" />
                                </div>
                                <div class="md:col-span-4 flex items-center gap-1.5">
                                    <button type="button" wire:click="saveRegional" class="sat-cfg-btn-primary flex-1">
                                        {{ $editingRegionalId ? 'Actualizar' : 'Agregar Regional' }}
                                    </button>
                                    @if($editingRegionalId)
                                        <button type="button" wire:click="cancelEditRegional" class="sat-cfg-btn-secondary">Cancelar</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <div style="overflow-x: auto;">
                        <table class="sat-cfg-table">
                            <thead>
                                <tr>
                                    <th>Regional</th>
                                    <th style="width: 140px; text-align: center;">Servicios Activos</th>
                                    <th style="width: 140px; text-align: center;">Registros SAT</th>
                                    @if($canEdit)
                                        <th style="width: 160px; text-align: right;">Acciones</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($regionals as $reg)
                                    <tr wire:key="cat-reg-{{ $reg->id }}">
                                        <td class="font-semibold">{{ $reg->name }}</td>
                                        <td style="text-align: center;" class="font-mono">{{ $reg->activos_count }}</td>
                                        <td style="text-align: center;" class="font-mono">{{ $reg->registros_count }}</td>
                                        @if($canEdit)
                                            <td style="text-align: right;">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="editRegional({{ $reg->id }})" class="sat-cfg-btn-secondary">Editar</button>
                                                    <button type="button"
                                                            wire:click="deleteRegional({{ $reg->id }})"
                                                            wire:confirm="¿Eliminar la regional {{ $reg->name }}?"
                                                            class="sat-cfg-btn-danger">Eliminar</button>
                                                </div>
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
