<x-filament-panels::page>
    <style>
        .it-wrap { font-family: 'Inter', sans-serif; }

        .it-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .dark .it-tabs { border-color: #334155; }

        .it-tab {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
        }
        .it-tab:hover { background: #f1f5f9; color: #0f172a; }
        .it-tab.is-active { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff; }
        .dark .it-tab { background: #0f172a; border-color: #334155; color: #cbd5e1; }
        .dark .it-tab:hover { background: #1e293b; color: #f8fafc; }
        .dark .it-tab.is-active { background: #2563eb; border-color: #2563eb; color: #ffffff; }

        .it-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            overflow: hidden;
            margin-bottom: 1rem;
        }
        .dark .it-card { background: #0f172a; border-color: #1e293b; }

        .it-card-body { padding: 1.15rem 1.25rem; }

        .it-toolbar {
            padding: 0.9rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .dark .it-toolbar { border-color: #1e293b; }

        .it-input, .it-select {
            border: 1px solid #cbd5e1;
            border-radius: 0.45rem;
            padding: 0.45rem 0.65rem;
            font-size: 0.84rem;
            background: #ffffff;
            color: #0f172a;
        }
        .dark .it-input, .dark .it-select {
            background: #020617;
            border-color: #334155;
            color: #f8fafc;
        }

        .it-btn-primary {
            background: #1d4ed8;
            color: #ffffff;
            border: none;
            border-radius: 0.45rem;
            padding: 0.5rem 1.1rem;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
        }
        .it-btn-primary:hover { background: #1e40af; }
        .it-btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }

        .it-btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 0.45rem;
            padding: 0.42rem 0.85rem;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
        }
        .it-btn-secondary:hover { background: #f1f5f9; }
        .dark .it-btn-secondary {
            background: #1e293b;
            color: #e2e8f0;
            border-color: #334155;
        }
        .dark .it-btn-secondary:hover { background: #334155; }

        .it-btn-danger {
            background: transparent;
            color: #dc2626;
            border: 1px solid #fecaca;
            border-radius: 0.4rem;
            padding: 0.32rem 0.65rem;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
        }
        .dark .it-btn-danger { color: #f87171; border-color: #7f1d1d; }

        .it-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        @media (min-width: 768px) {
            .it-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        .it-kpi {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.6rem;
            padding: 0.8rem 1rem;
        }
        .dark .it-kpi { background: #020617; border-color: #1e293b; }
        .it-kpi-label {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.04em;
        }
        .dark .it-kpi-label { color: #94a3b8; }
        .it-kpi-val {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.2rem;
            font-weight: 800;
            color: #0f172a;
        }
        .dark .it-kpi-val { color: #f8fafc; }

        .it-day-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-bottom: 1rem;
        }
        .it-day-pill {
            padding: 0.45rem 0.85rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .it-day-pill:hover { background: #f8fafc; }
        .it-day-pill.is-active { background: #0f172a; border-color: #0f172a; color: #ffffff; }
        .dark .it-day-pill { background: #0f172a; border-color: #334155; color: #cbd5e1; }
        .dark .it-day-pill.is-active { background: #2563eb; border-color: #2563eb; color: #ffffff; }

        .it-badge {
            font-size: 0.68rem;
            padding: 0.08rem 0.42rem;
            border-radius: 999px;
            background: #e2e8f0;
            color: #334155;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
        }
        .it-day-pill.is-active .it-badge { background: rgba(255, 255, 255, 0.22); color: #ffffff; }
        .dark .it-badge { background: #1e293b; color: #cbd5e1; }

        .it-chain-bar {
            padding: 0.75rem 1.1rem;
            border-radius: 0.6rem;
            margin-bottom: 1rem;
            font-size: 0.82rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .it-chain-bar.is-ok {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .dark .it-chain-bar.is-ok {
            background: rgba(22, 101, 52, 0.22);
            border-color: #166534;
            color: #86efac;
        }
        .it-chain-bar.is-warn {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        .dark .it-chain-bar.is-warn {
            background: rgba(146, 64, 14, 0.25);
            border-color: #b45309;
            color: #fcd34d;
        }

        .it-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.83rem;
        }
        .it-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.71rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.65rem 0.85rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        .dark .it-table th {
            background: #1e293b;
            color: #94a3b8;
            border-color: #334155;
        }
        .it-table td {
            padding: 0.6rem 0.85rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }
        .dark .it-table td { border-color: #1e293b; color: #e2e8f0; }

        .it-leg-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.16rem 0.48rem;
            border-radius: 0.35rem;
            font-size: 0.72rem;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 600;
            margin: 0.12rem;
        }
        .it-leg-chip.is-new {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .dark .it-leg-chip.is-new {
            background: rgba(30, 58, 138, 0.32);
            color: #93c5fd;
            border-color: #1d4ed8;
        }
        .it-leg-chip.is-exists {
            background: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
            text-decoration: line-through;
        }
        .dark .it-leg-chip.is-exists {
            background: #1e293b;
            color: #64748b;
            border-color: #334155;
        }

        .it-muted { font-size: 0.78rem; color: #64748b; }
        .dark .it-muted { color: #94a3b8; }
        .it-row-dim { opacity: 0.5; }
    </style>

    <div class="it-wrap">
        <!-- Pestañas -->
        <div class="it-tabs">
            <button type="button"
                    wire:click="$set('activeTab', 'generar')"
                    class="it-tab {{ $activeTab === 'generar' ? 'is-active' : '' }}">
                Generar Programación (Rango)
            </button>
            <button type="button"
                    wire:click="$set('activeTab', 'plantilla')"
                    class="it-tab {{ $activeTab === 'plantilla' ? 'is-active' : '' }}">
                Itinerario Maestro Semanal
            </button>
            <button type="button"
                    wire:click="$set('activeTab', 'dia')"
                    class="it-tab {{ $activeTab === 'dia' ? 'is-active' : '' }}">
                Carga Rápida de un Día
            </button>
        </div>

        @if($activeTab === 'generar')
            <!-- TAB 1: GENERAR PROGRAMACIÓN POR RANGO -->
            <div class="it-card">
                <div class="it-card-body">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end mb-4">
                        <div class="md:col-span-3">
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Desde</label>
                            <input type="date" wire:model.live="genDesde" class="it-input w-full" />
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Hasta</label>
                            <input type="date" wire:model.live="genHasta" class="it-input w-full" />
                        </div>
                        <div class="md:col-span-6 flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="applyPreset('semana')" class="it-btn-secondary">Próxima semana</button>
                            <button type="button" wire:click="applyPreset('resto_mes')" class="it-btn-secondary">Resto del mes</button>
                            <button type="button" wire:click="applyPreset('proximo_mes')" class="it-btn-secondary">Próximo mes</button>
                        </div>
                    </div>

                    <div class="it-kpi-grid">
                        <div class="it-kpi">
                            <span class="it-kpi-label">Días Operativos en Rango</span>
                            <span class="it-kpi-val">{{ $preview['total_dias_operativos'] }}</span>
                        </div>
                        <div class="it-kpi">
                            <span class="it-kpi-label">Vuelos Nuevos a Crear</span>
                            <span class="it-kpi-val text-blue-600 dark:text-blue-400">{{ $nuevosSeleccionados }}</span>
                        </div>
                        <div class="it-kpi">
                            <span class="it-kpi-label">Ya Existentes (se omiten)</span>
                            <span class="it-kpi-val text-slate-500 dark:text-slate-400">{{ $preview['total_existentes'] }}</span>
                        </div>
                    </div>

                    @if($canEdit)
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="it-muted">
                                Desmarca cualquier día (ej. feriado o mantenimiento) antes de generar. Los vuelos existentes nunca se duplican ni modifican.
                            </span>
                            <button type="button"
                                    wire:click="generateSchedule"
                                    wire:loading.attr="disabled"
                                    @disabled($nuevosSeleccionados <= 0)
                                    class="it-btn-primary">
                                <span wire:loading.remove wire:target="generateSchedule">
                                    Generar {{ $nuevosSeleccionados }} Vuelo(s)
                                </span>
                                <span wire:loading wire:target="generateSchedule">Generando...</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="it-card">
                <div style="overflow-x: auto;">
                    <table class="it-table">
                        <thead>
                            <tr>
                                <th style="width: 48px; text-align: center;">Inc.</th>
                                <th style="width: 155px;">Fecha</th>
                                <th>Itinerario Programado</th>
                                <th style="width: 130px; text-align: right;">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($preview['days'] as $day)
                                @php
                                    $isExcluded = in_array($day['fecha'], $excludedDates, true);
                                    $isEmptyDay = empty($day['legs']);
                                @endphp
                                <tr class="{{ ($isExcluded || $isEmptyDay) ? 'it-row-dim' : '' }}">
                                    <td style="text-align: center;">
                                        @if(!$isEmptyDay && $canEdit)
                                            <input type="checkbox"
                                                   wire:click="toggleExcludeDate('{{ $day['fecha'] }}')"
                                                   @checked(!$isExcluded)
                                                   class="rounded border-slate-300 dark:border-slate-600 text-blue-600" />
                                        @else
                                            <span class="it-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="font-mono font-semibold whitespace-nowrap">
                                        {{ $day['fecha_fmt'] }}
                                        <span class="it-muted font-sans">({{ $day['dia_corto'] }})</span>
                                    </td>
                                    <td>
                                        @if($isEmptyDay)
                                            <span class="it-muted">Sin vuelos regulares en plantilla</span>
                                        @else
                                            <div class="flex flex-wrap">
                                                @foreach($day['legs'] as $leg)
                                                    <span class="it-leg-chip {{ $leg['exists'] ? 'is-exists' : 'is-new' }}"
                                                          title="{{ $leg['exists'] ? 'Ya existe en Vuelos (se omitirá)' : 'Se creará al confirmar' }}">
                                                        <strong>{{ $leg['numero_vuelo'] }}</strong>
                                                        <span>{{ $leg['origen'] }}&rarr;{{ $leg['destino'] }}</span>
                                                        <span style="opacity: 0.75;">{{ $leg['hora_despegue'] }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td style="text-align: right;" class="font-mono text-xs whitespace-nowrap">
                                        @if($isEmptyDay)
                                            <span class="it-muted">Descanso</span>
                                        @elseif($isExcluded)
                                            <span class="text-amber-600 dark:text-amber-400 font-semibold">Omitido</span>
                                        @elseif($day['nuevos'] > 0)
                                            <span class="text-blue-600 dark:text-blue-400 font-bold">+{{ $day['nuevos'] }} nuevos</span>
                                            @if($day['existentes'] > 0)
                                                <span class="block it-muted">{{ $day['existentes'] }} existen</span>
                                            @endif
                                        @else
                                            <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Completo ({{ $day['existentes'] }})</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 2rem;" class="it-muted">
                                        Seleccione un rango de fechas válido para ver la vista previa.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        @elseif($activeTab === 'plantilla')
            <!-- TAB 2: ITINERARIO MAESTRO SEMANAL -->
            <div class="it-day-pills">
                @foreach($diasSemana as $diaNum => $diaLabel)
                    <button type="button"
                            wire:click="selectDay({{ $diaNum }})"
                            class="it-day-pill {{ $selectedDay === $diaNum ? 'is-active' : '' }}">
                        <span>{{ $diaLabel }}</span>
                        <span class="it-badge">{{ $countsByDay[$diaNum] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>

            <!-- Barra de continuidad de aeronave -->
            @if(!empty($dayChain['cadena']))
                <div class="it-chain-bar {{ $dayChain['ok'] ? 'is-ok' : 'is-warn' }}">
                    <div class="font-mono font-bold">
                        Cadena {{ $diasSemana[$selectedDay] }}: {{ implode(' → ', $dayChain['cadena']) }}
                    </div>
                    <div class="text-xs font-semibold">
                        @if($dayChain['ok'])
                            Continuidad de aeronave OK
                        @else
                            {{ $dayChain['alertas'][0] }}
                        @endif
                    </div>
                </div>
            @endif

            <div class="it-card">
                @if($canEdit)
                    <div class="it-card-body border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60">
                        <div class="text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-200 mb-3">
                            {{ $editingLegId ? 'Editar tramo en ' . $diasSemana[$selectedDay] : 'Agregar tramo a la plantilla de ' . $diasSemana[$selectedDay] }}
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">N° Vuelo</label>
                                <input type="text" wire:model="legNumero" placeholder="Ej: 700" class="it-input w-full font-mono" />
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Tramo Físico (Directo)</label>
                                <select wire:model="legRutaId" class="it-select w-full">
                                    @foreach($directRoutes as $rt)
                                        <option value="{{ $rt->id }}">{{ $rt->origen }} &rarr; {{ $rt->destino }} (Directo)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Hora</label>
                                <input type="time" wire:model="legHora" class="it-input w-full font-mono" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Tipo</label>
                                <select wire:model="legTipo" class="it-select w-full">
                                    <option value="comercial">Comercial</option>
                                    <option value="especial">Especial</option>
                                </select>
                            </div>
                            <div class="md:col-span-2 flex items-center gap-1.5">
                                <button type="button" wire:click="saveLeg" class="it-btn-primary flex-1">
                                    {{ $editingLegId ? 'Actualizar' : 'Agregar' }}
                                </button>
                                @if($editingLegId)
                                    <button type="button" wire:click="cancelEditLeg" class="it-btn-secondary">Cancelar</button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <div style="overflow-x: auto;">
                    <table class="it-table">
                        <thead>
                            <tr>
                                <th style="width: 72px; text-align: center;">Activo</th>
                                <th style="width: 95px;">Hora</th>
                                <th style="width: 110px;">N° Vuelo</th>
                                <th>Tramo Físico</th>
                                <th style="width: 110px;">Tipo</th>
                                @if($canEdit)
                                    <th style="width: 155px; text-align: right;">Acciones</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dayLegs as $leg)
                                <tr wire:key="leg-{{ $leg->id }}" class="{{ $leg->activo ? '' : 'it-row-dim' }}">
                                    <td style="text-align: center;">
                                        <input type="checkbox"
                                               wire:click="toggleLegActive({{ $leg->id }})"
                                               @checked($leg->activo)
                                               @disabled(!$canEdit)
                                               class="rounded border-slate-300 dark:border-slate-600 text-blue-600" />
                                    </td>
                                    <td class="font-mono font-semibold">{{ substr((string) $leg->hora_despegue, 0, 5) }}</td>
                                    <td class="font-mono font-bold text-blue-700 dark:text-blue-400">{{ $leg->numero_vuelo }}</td>
                                    <td class="font-semibold">
                                        {{ $leg->ruta ? $leg->ruta->origen . ' → ' . $leg->ruta->destino : '—' }}
                                    </td>
                                    <td class="capitalize text-xs font-semibold">{{ $leg->tipo_vuelo }}</td>
                                    @if($canEdit)
                                        <td style="text-align: right;">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" wire:click="editLeg({{ $leg->id }})" class="it-btn-secondary">Editar</button>
                                                <button type="button"
                                                        wire:click="deleteLeg({{ $leg->id }})"
                                                        wire:confirm="¿Quitar el vuelo {{ $leg->numero_vuelo }} de la plantilla?"
                                                        class="it-btn-danger">Quitar</button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canEdit ? 6 : 5 }}" style="text-align: center; padding: 2rem;" class="it-muted">
                                        {{ $diasSemana[$selectedDay] }} no tiene vuelos regulares configurados (día sin operación o mantenimiento).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="it-toolbar bg-slate-50/70 dark:bg-slate-950/60 border-t border-slate-200 dark:border-slate-800 border-b-0">
                    <span class="it-muted">
                        Los cambios en la plantilla semanal solo aplican a futuras programaciones; nunca alteran vuelos ya registrados.
                    </span>
                </div>
            </div>

        @else
            <!-- TAB 3: CARGA RÁPIDA DE UN DÍA (CLONAR / ENCADENADO) -->
            <div class="it-card">
                <div class="it-card-body">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        <div class="md:col-span-3">
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Fecha Destino</label>
                            <input type="date" wire:model.live="batchFecha" class="it-input w-full" />
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Clonar desde fecha</label>
                            <input type="date" wire:model="cloneFecha" class="it-input w-full" />
                        </div>
                        <div class="md:col-span-6 flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="cloneFromDate" class="it-btn-secondary">
                                Clonar vuelos de esa fecha
                            </button>
                            <button type="button" wire:click="loadBatchFromTemplate" class="it-btn-secondary">
                                Cargar plantilla de este día
                            </button>
                        </div>
                    </div>

                    @if($existingBatchCount > 0)
                        <p class="it-muted mt-3">
                            La fecha <strong>{{ \Carbon\Carbon::parse($batchFecha)->format('d/m/Y') }}</strong> ya tiene <strong>{{ $existingBatchCount }} vuelo(s)</strong> registrados; al guardar solo se añadirán los números de vuelo que no existan.
                        </p>
                    @endif
                </div>
            </div>

            @if(!empty($batchChain['cadena']))
                <div class="it-chain-bar {{ $batchChain['ok'] ? 'is-ok' : 'is-warn' }}">
                    <div class="font-mono font-bold">
                        Cadena del día: {{ implode(' → ', $batchChain['cadena']) }}
                    </div>
                    <div class="text-xs font-semibold">
                        @if($batchChain['ok'])
                            Continuidad OK
                        @else
                            {{ $batchChain['alertas'][0] }}
                        @endif
                    </div>
                </div>
            @endif

            <div class="it-card">
                <div style="overflow-x: auto;">
                    <table class="it-table">
                        <thead>
                            <tr>
                                <th style="width: 130px;">N° Vuelo</th>
                                <th style="width: 140px;">Tipo</th>
                                <th>Tramo Físico (Directo)</th>
                                <th style="width: 135px;">Hora</th>
                                @if($canEdit)
                                    <th style="width: 80px; text-align: right;">Quitar</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($batchRows as $idx => $row)
                                <tr wire:key="batch-row-{{ $idx }}">
                                    <td>
                                        <input type="text"
                                               wire:model="batchRows.{{ $idx }}.numero_vuelo"
                                               @disabled(!$canEdit)
                                               placeholder="Ej: 700"
                                               class="it-input w-full font-mono" />
                                    </td>
                                    <td>
                                        <select wire:model="batchRows.{{ $idx }}.tipo_vuelo" @disabled(!$canEdit) class="it-select w-full">
                                            <option value="comercial">Comercial</option>
                                            <option value="charter">Chárter</option>
                                            <option value="especial">Especial</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select wire:model.live="batchRows.{{ $idx }}.ruta_id" @disabled(!$canEdit) class="it-select w-full">
                                            <option value="">Seleccione tramo...</option>
                                            @foreach($directRoutes as $rt)
                                                <option value="{{ $rt->id }}">{{ $rt->origen }} &rarr; {{ $rt->destino }} (Directo)</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="time"
                                               wire:model.live="batchRows.{{ $idx }}.hora_despegue"
                                               @disabled(!$canEdit)
                                               class="it-input w-full font-mono" />
                                    </td>
                                    @if($canEdit)
                                        <td style="text-align: right;">
                                            <button type="button" wire:click="removeBatchRow({{ $idx }})" class="it-btn-danger">&times;</button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($canEdit)
                    <div class="it-toolbar bg-slate-50/70 dark:bg-slate-950/60 border-t border-slate-200 dark:border-slate-800 border-b-0">
                        <button type="button" wire:click="addBatchRow" class="it-btn-secondary">
                            + Agregar tramo encadenado
                        </button>
                        <button type="button" wire:click="saveBatchDay" wire:loading.attr="disabled" class="it-btn-primary">
                            <span wire:loading.remove wire:target="saveBatchDay">
                                Guardar Vuelos del {{ $batchFecha ? \Carbon\Carbon::parse($batchFecha)->format('d/m/Y') : 'Día' }}
                            </span>
                            <span wire:loading wire:target="saveBatchDay">Guardando...</span>
                        </button>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
