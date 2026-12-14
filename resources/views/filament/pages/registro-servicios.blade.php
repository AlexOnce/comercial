<x-filament-panels::page>
    <style>
        .custom-container {
            font-family: 'Inter', sans-serif;
        }

        /* Encabezado Principal */
        .encabezado-premium {
            margin-bottom: 2rem;
        }

        /* Ficha del seleccionado en cabecera */
        .flight-selected-banner {
            background: linear-gradient(135deg, #1e3a8a, #1d4ed8);
            color: white;
            border-radius: 0.75rem;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 10px 15px -3px rgba(29, 78, 216, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .dark .flight-selected-banner {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            border-color: #334155;
            box-shadow: none;
        }

        /* Tabla de Carga */
        .planilla-card {
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }

        .table-responsive {
            overflow-x: auto;
            width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        .dark .planilla-card {
            background: #0f172a;
            border-color: #1e293b;
            box-shadow: none;
        }

        .planilla-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .planilla-table th {
            background-color: #1e3a8a;
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.05em;
            padding: 10px 14px;
            text-align: left;
        }

        .dark .planilla-table th {
            background-color: #020617;
            color: #f3f4f6;
        }

        .planilla-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
        }

        .dark .planilla-table td {
            border-bottom-color: #1e293b;
        }

        /* Cabecera de Categoría */
        .cat-header {
            background-color: #f8fafc;
            color: #0f172a;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 12px;
            padding: 10px 14px !important;
            border-bottom: 2px solid #cbd5e1 !important;
        }

        .dark .cat-header {
            background-color: #1e293b;
            color: #f8fafc;
            border-bottom-color: #475569 !important;
        }

        /* Controles de Cantidad */
        .qty-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 700;
            border-radius: 0.375rem;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            user-select: none;
            border: 1px solid #cbd5e1;
        }

        .qty-btn:hover {
            background-color: #e2e8f0;
        }

        .dark .qty-btn {
            background-color: #1e293b;
            color: #cbd5e1;
            border-color: #475569;
        }

        .dark .qty-btn:hover {
            background-color: #334155;
        }

        .qty-input {
            width: 3.5rem;
            height: 2.25rem;
            text-align: center;
            border-radius: 0.375rem;
            border: 1px solid #cbd5e1;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            font-size: 14px;
            background-color: #ffffff;
            color: #0f172a;
        }

        .dark .qty-input {
            background-color: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }

        /* Input de observaciones */
        .obs-input {
            width: 100%;
            height: 2.25rem;
            border-radius: 0.375rem;
            border: 1px solid #cbd5e1;
            padding: 0 0.75rem;
            font-size: 13px;
            background-color: #ffffff;
            color: #0f172a;
        }

        .dark .obs-input {
            background-color: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }

        /* Panel de Totales e Ingesta */
        .footer-panel {
            background-color: #f8fafc;
            border-top: 2px solid #e2e8f0;
            padding: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 2rem;
        }

        .dark .footer-panel {
            background-color: #020617;
            border-top-color: #1e293b;
        }

        .btn-save {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #1d4ed8;
            color: white;
            font-weight: 700;
            padding: 0.625rem 1.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px -1px rgba(29, 78, 216, 0.3);
            transition: all 0.15s ease-in-out;
            cursor: pointer;
            border: none;
        }

        .btn-save:hover {
            background-color: #1e40af;
            box-shadow: 0 10px 15px -3px rgba(29, 78, 216, 0.4);
        }
    </style>

    <div class="custom-container" x-data="{
             tarifas: {
                 @foreach($categorias as $cat)
                     @foreach($cat->services as $s)
                         '{{ $s->id }}': {{ $s->unit_value }},
                     @endforeach
                 @endforeach
             },
             monedas: {
                 @foreach($categorias as $cat)
                     @foreach($cat->services as $s)
                         '{{ $s->id }}': '{{ $s->currency }}',
                     @endforeach
                 @endforeach
             },
             getTotals() {
                 let totalUSD = 0;
                 let totalBOB = 0;
                 let tc = parseFloat($wire.tipo_cambio) || parseFloat($wire.data.tipo_cambio) || {{ \App\Models\Configuracion::getVal('tipo_cambio_dolar', 6.9600) }};
                 let isInt = {{ ($regionalSeleccionada && $regionalSeleccionada->isInternational()) ? 'true' : 'false' }};
                 
                 let allIds = new Set([
                     ...Object.keys($wire.cantidades || {}),
                     ...Object.keys($wire.importes_manuales || {}),
                     ...Object.keys($wire.importes_internacional || {})
                 ]);

                 allIds.forEach((id) => {
                     let qty = parseFloat($wire.cantidades[id]) || 0;
                     let impInt = isInt ? (parseFloat($wire.importes_internacional[id]) || 0) : 0;
                     let price = this.tarifas[id] || 0;
                     let currency = this.monedas[id] || 'USD';
                     
                     let customAmount = (typeof $wire.importes_manuales[id] !== 'undefined' && $wire.importes_manuales[id] !== '' && $wire.importes_manuales[id] !== null)
                         ? parseFloat($wire.importes_manuales[id])
                         : null;

                     let baseNac = (customAmount !== null && customAmount >= 0) ? customAmount : (qty * price);

                     if (currency === 'USD') {
                         let usdNac = baseNac;
                         let usdInt = tc > 0 ? (impInt / tc) : 0;
                         totalUSD += (usdNac + usdInt);
                         totalBOB += (usdNac * tc) + impInt;
                     } else {
                         let bobNac = baseNac;
                         totalBOB += (bobNac + impInt);
                         totalUSD += tc > 0 ? ((bobNac + impInt) / tc) : 0;
                     }
                 });

                 return {
                     usd: totalUSD,
                     bob: totalBOB
                 };
             },
             getCategoryTotal(catId, services) {
                 let totalUSD = 0;
                 let totalBOB = 0;
                 let tc = parseFloat($wire.tipo_cambio) || parseFloat($wire.data.tipo_cambio) || {{ \App\Models\Configuracion::getVal('tipo_cambio_dolar', 6.9600) }};
                 let isInt = {{ ($regionalSeleccionada && $regionalSeleccionada->isInternational()) ? 'true' : 'false' }};
                 for (let i = 0; i < services.length; i++) {
                     let id = services[i];
                     let qty = parseFloat($wire.cantidades[id]) || 0;
                     let impInt = isInt ? (parseFloat($wire.importes_internacional[id]) || 0) : 0;
                     let price = this.tarifas[id] || 0;
                     let currency = this.monedas[id] || 'USD';
                     
                     let customAmount = (typeof $wire.importes_manuales[id] !== 'undefined' && $wire.importes_manuales[id] !== '' && $wire.importes_manuales[id] !== null)
                         ? parseFloat($wire.importes_manuales[id])
                         : null;

                     let baseNac = (customAmount !== null && customAmount >= 0) ? customAmount : (qty * price);

                     if (currency === 'USD') {
                         let usdNac = baseNac;
                         let usdInt = tc > 0 ? (impInt / tc) : 0;
                         totalUSD += (usdNac + usdInt);
                         totalBOB += (usdNac * tc) + impInt;
                     } else {
                         let bobNac = baseNac;
                         totalBOB += (bobNac + impInt);
                         totalUSD += tc > 0 ? ((bobNac + impInt) / tc) : 0;
                     }
                 }
                 return {
                     usd: totalUSD,
                     bob: totalBOB
                 };
             },
             updateSuggestedAmount(id) {
                 let qty = parseFloat($wire.cantidades[id]) || 0;
                 let price = this.tarifas[id] || 0;
                 if (qty > 0 && price > 0) {
                     $wire.importes_manuales[id] = Math.round(qty * price * 100) / 100;
                 } else if (qty === 0) {
                     $wire.importes_manuales[id] = 0;
                 }
             },
             increment(id) {
                 if (!$wire.cantidades[id]) {
                     $wire.cantidades[id] = 0;
                 }
                 let current = parseFloat($wire.cantidades[id]) || 0;
                 $wire.cantidades[id] = Math.round((current + 1) * 100) / 100;
                 this.updateSuggestedAmount(id);
             },
             decrement(id) {
                 if (!$wire.cantidades[id]) {
                     $wire.cantidades[id] = 0;
                 }
                 let current = parseFloat($wire.cantidades[id]) || 0;
                 if (current > 0) {
                     $wire.cantidades[id] = Math.max(0, Math.round((current - 1) * 100) / 100);
                     this.updateSuggestedAmount(id);
                 }
             },
             confirmSave() {
                 let totals = this.getTotals();
                 if (totals.usd <= 0 && totals.bob <= 0) {
                     Swal.fire({
                         title: '¿Guardar sin servicios?',
                         text: 'El gran total es $0.00 USD / Bs. 0.00 BOB. ¿Está seguro de registrar este periodo sin ningún servicio?',
                         icon: 'warning',
                         showCancelButton: true,
                         confirmButtonColor: '#ea580c',
                         cancelButtonColor: '#64748b',
                         confirmButtonText: 'Sí, guardar vacío',
                         cancelButtonText: 'Cancelar',
                         background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                         color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#1e293b',
                     }).then((result) => {
                         if (result.isConfirmed) {
                             $wire.save();
                         }
                     });
                     return;
                 }

                 Swal.fire({
                     title: '¿Confirmar Registro?',
                     text: '¿Está seguro de registrar los servicios SAT seleccionados? El total es $' + totals.usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' USD (Bs. ' + totals.bob.toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ').',
                     icon: 'question',
                     showCancelButton: true,
                     confirmButtonColor: '#1d4ed8',
                     cancelButtonColor: '#64748b',
                     confirmButtonText: 'Sí, guardar servicios',
                     cancelButtonText: 'Cancelar',
                     background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                     color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#1e293b',
                 }).then((result) => {
                     if (result.isConfirmed) {
                         $wire.save();
                     }
                 });
             },
             confirmDelete() {
                 Swal.fire({
                     title: '¿Eliminar Registro?',
                     text: '¿Está seguro de eliminar este registro de servicios SAT? Se borrarán de forma definitiva todas las cantidades y observaciones ingresadas.',
                     icon: 'warning',
                     showCancelButton: true,
                     confirmButtonColor: '#dc2626',
                     cancelButtonColor: '#64748b',
                     confirmButtonText: 'Sí, eliminar',
                     cancelButtonText: 'Cancelar',
                     background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                     color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#1e293b',
                 }).then((result) => {
                     if (result.isConfirmed) {
                         $wire.deleteRegistry();
                     }
                 });
             }
         }">

        <!-- ENCABEZADO PREMIUM DE REGISTRO -->
        <div class="encabezado-premium">
            <div class="mb-5">
                <h2 class="text-xl font-black text-slate-800 dark:text-slate-100 flex items-center gap-2 mt-0.5">
                    CUADRO DE CONCILIACIÓN DE SERVICIOS SAT POR REGIONAL
                </h2>
                <p class="text-xs text-slate-400 dark:text-slate-500 font-semibold mt-1">
                    Seleccione la modalidad de registro (Diario o Mensual), la regional y el periodo correspondiente.
                </p>
            </div>

            <!-- Selector de Parámetros -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm">
                <div>
                    {{ $this->form }}
                </div>
            </div>

            <!-- Banner de Selección Activa -->
            @if($regionalSeleccionada && $fecha)
                <div class="flight-selected-banner mt-4 flex flex-wrap items-center justify-between gap-6">
                    <div class="flex items-center gap-4">
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-blue-200 dark:text-slate-400">Modalidad de Registro Activa</span>
                            <span class="text-lg font-black text-white uppercase tracking-wider">
                                {{ $tipo === 'general' ? 'REGISTRO GENERAL (MENSUAL)' : 'REGISTRO DETALLADO (DIARIO)' }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-6">
                        <div class="text-right">
                            <span class="block text-[10px] uppercase font-bold text-blue-200 dark:text-slate-400">Regional</span>
                            <span class="text-sm font-bold text-white uppercase font-mono">
                                {{ $regionalSeleccionada->name }}
                            </span>
                        </div>
                        <div class="w-px h-8 bg-white/20"></div>
                        <div class="text-right">
                            <span class="block text-[10px] uppercase font-bold text-blue-200 dark:text-slate-400">
                                {{ $tipo === 'general' ? 'Mes del Registro' : 'Fecha Operativa' }}
                            </span>
                            <span class="text-sm font-bold text-white font-mono">
                                {{ $tipo === 'general' ? \Carbon\Carbon::parse($fecha)->format('m/Y') : \Carbon\Carbon::parse($fecha)->format('d/m/Y') }}
                            </span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if($regionalId && $fecha)
            @php
                $isInternational = $regionalSeleccionada && $regionalSeleccionada->isInternational();
                $colspan = $isInternational ? 6 : 5;
            @endphp
            <!-- Formulario Matriz de Servicios -->
            <div class="planilla-card">
                <div class="table-responsive">
                    <table class="planilla-table">
                        <thead>
                            <tr>
                                <th style="width: 28%;">Servicio de Asistencia en Tierra NAABOL</th>
                                <th style="width: 12%;">Tarifa Base</th>
                                @if($isInternational)
                                    <th style="width: 14%; text-align: center;">Cant. Nacional</th>
                                    <th style="width: 14%; text-align: center;">Importe Internacional</th>
                                @else
                                    <th style="width: 16%; text-align: center;">Cantidad Utilizada</th>
                                @endif
                                <th style="width: 16%; text-align: center;">Importe Facturado ($ / Bs.)</th>
                                <th style="width: 16%;">Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categorias as $cat)
                                 <!-- Cabecera de Categoría -->
                                  <tr>
                                     <td colspan="{{ $colspan }}" class="cat-header">
                                         <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                                             <span>{{ $cat->name }}</span>
                                             <span style="font-size: 11px; font-weight: 700; font-family: monospace; padding: 2px 8px; background: rgba(255, 255, 255, 0.15); border-radius: 4px; display: inline-flex; gap: 0.5rem; color: #f8fafc;">
                                                 Subtotal:
                                                 <span>$ <span x-text="getCategoryTotal({{ $cat->id }}, {{ json_encode($cat->services->pluck('id')->toArray()) }}).usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">0.00</span> USD</span>
                                                 <span style="opacity: 0.5;">|</span>
                                                 <span>Bs. <span x-text="getCategoryTotal({{ $cat->id }}, {{ json_encode($cat->services->pluck('id')->toArray()) }}).bob.toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">0.00</span> BOB</span>
                                             </span>
                                         </div>
                                     </td>
                                 </tr>

                                @foreach($cat->services as $s)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <!-- Nombre -->
                                        <td class="font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $s->name }}
                                        </td>

                                        <!-- Tarifa -->
                                        <td class="font-bold text-slate-600 dark:text-slate-400 font-mono">
                                             @if($s->currency === 'USD')
                                                  <span class="currency-symbol">$</span>{{ number_format($s->unit_value, 2) }}
                                              @else
                                                  <span class="currency-symbol">Bs.</span>{{ number_format($s->unit_value, 2) }}
                                              @endif
                                         </td>

                                         <!-- Control Cantidad Nacional -->
                                         <td>
                                             <div class="flex items-center justify-center gap-2">
                                                 <div class="qty-btn" @click="decrement('{{ $s->id }}')">
                                                     <svg class="w-4 h-4"
                                                          style="width: 16px; height: 16px; min-width: 16px; display: inline-block;"
                                                          fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                         <path stroke-linecap="round" stroke-linejoin="round" d="M18 12H6" />
                                                     </svg>
                                                 </div>
                                                 <input type="text" class="qty-input" x-model="$wire.cantidades['{{ $s->id }}']"
                                                        @input="updateSuggestedAmount('{{ $s->id }}')"
                                                        placeholder="0" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')" />
                                                 <div class="qty-btn" @click="increment('{{ $s->id }}')">
                                                     <svg class="w-4 h-4"
                                                          style="width: 16px; height: 16px; min-width: 16px; display: inline-block;"
                                                          fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                         <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" />
                                                     </svg>
                                                 </div>
                                             </div>
                                         </td>

                                         <!-- Control Importe Internacional (solo si aplica) -->
                                         @if($isInternational)
                                             <td>
                                                 <div class="flex items-center justify-center gap-1">
                                                     <span class="text-xs text-slate-500 dark:text-slate-400 font-mono font-bold mr-1">
                                                         Bs.
                                                     </span>
                                                     <input type="text" class="qty-input" x-model="$wire.importes_internacional['{{ $s->id }}']"
                                                            placeholder="0.00" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')" style="width: 85px; text-align: right; border: 1px solid #c084fc; border-radius: 4px; padding: 2px 6px; font-weight: 700;" />
                                                 </div>
                                             </td>
                                         @endif

                                         <!-- Control Importe Directo / Facturado -->
                                         <td>
                                             <div class="flex items-center justify-center gap-1">
                                                 <span class="text-xs text-blue-600 dark:text-blue-400 font-mono font-bold mr-1">
                                                     {{ $s->currency === 'USD' ? '$' : 'Bs.' }}
                                                 </span>
                                                 <input type="text" class="qty-input" 
                                                        x-model="$wire.importes_manuales['{{ $s->id }}']"
                                                        placeholder="0.00" 
                                                        oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1')" 
                                                        style="width: 95px; text-align: right; border: 1px solid #3b82f6; border-radius: 4px; padding: 2px 6px; font-weight: 700; color: #1d4ed8;" />
                                             </div>
                                         </td>

                                        <!-- Observaciones -->
                                        <td>
                                            <input type="text" class="obs-input" x-model="$wire.observaciones['{{ $s->id }}']"
                                                   placeholder="Escribir nota del servicio..." />
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Campo de Observaciones Generales a nivel de Cabecera -->
                <div class="px-5 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Observaciones Generales</label>
                    <textarea class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 p-3 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500" 
                              rows="3" 
                              x-model="$wire.observacionesGeneral" 
                              placeholder="Escriba comentarios generales para este registro..."></textarea>
                </div>

                <!-- Panel de Totales y Guardado -->
                <div class="footer-panel">
                    <div class="text-right" style="display: flex; flex-direction: column; gap: 0.15rem; align-items: flex-end; line-height: 1.2;">
                        <span class="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1">Total Estimado</span>
                        <span class="text-xl font-black text-slate-800 dark:text-slate-100 font-mono">
                            $ <span x-text="getTotals().usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">0.00</span> <span class="text-[10px] font-bold text-slate-400">USD</span>
                        </span>
                        <span class="text-sm font-bold text-slate-500 dark:text-slate-400 font-mono">
                            Bs. <span x-text="getTotals().bob.toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">0.00</span> <span class="text-[10px] font-bold text-slate-400">BOB</span>
                        </span>
                    </div>

                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        @if($this->exists)
                            <button @click="confirmDelete" style="display: inline-flex; align-items: center; gap: 0.5rem; background-color: #dc2626; color: white; font-weight: 700; padding: 0.625rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 4px 6px -1px rgba(220, 38, 38, 0.3); transition: all 0.15s ease-in-out; cursor: pointer; border: none;">
                                <svg class="w-5 h-5" style="width: 20px; height: 20px; min-width: 20px; display: inline-block;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>Eliminar Registro</span>
                            </button>
                        @endif

                        <button @click="confirmSave" class="btn-save">
                            <svg class="w-5 h-5" style="width: 20px; height: 20px; min-width: 20px; display: inline-block;"
                                 fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Guardar Registro SAT</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Script de SweetAlert2 Integrado con Temas Claro/Oscuro y Eventos de Livewire -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.addEventListener('swal', event => {
            const data = Array.isArray(event.detail) ? event.detail[0] : event.detail;
            Swal.fire({
                title: data.title || 'Información',
                text: data.text || '',
                icon: data.icon || 'info',
                confirmButtonColor: data.confirmButtonColor || '#1d4ed8',
                confirmButtonText: 'Aceptar',
                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#1e293b'
            });
        });
    </script>
</x-filament-panels::page>