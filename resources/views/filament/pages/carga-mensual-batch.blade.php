<x-filament-panels::page>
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

        .table-container-v2 {
            border-radius: 1rem;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            background: white;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .dark .table-container-v2 {
            background: #0f172a;
            border-color: #1e293b;
        }

        .table-header {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
        }

        .dark .table-header {
            background: linear-gradient(135deg, #020617 0%, #0f172a 100%);
        }

        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.875rem;
        }

        .report-table thead th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.075em;
            padding: 0.875rem 1.25rem;
            text-align: center;
            border-bottom: 2px solid #e2e8f0;
        }

        .dark .report-table thead th {
            background: #1e293b;
            color: #94a3b8;
            border-bottom-color: #334155;
        }

        .report-table tbody td {
            padding: 0.75rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        .dark .report-table tbody td {
            border-bottom-color: #1e293b;
            color: #cbd5e1;
        }

        .report-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .dark .report-table tbody tr:hover td {
            background-color: #1e293b;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 700;
            border-radius: 0.5rem;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #ffffff;
            cursor: pointer;
            border: none;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
            transition: all 0.15s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            box-shadow: 0 6px 16px rgba(29, 78, 216, 0.45);
            transform: translateY(-1px);
        }

        .btn-primary svg {
            width: 1.125rem !important;
            height: 1.125rem !important;
            flex-shrink: 0;
            display: inline-block;
        }

        .input-number-cell {
            width: 100%;
            border-radius: 0.5rem;
            border: 1px solid #cbd5e1;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            font-family: monospace;
            font-weight: 600;
            text-align: right;
            background-color: #ffffff;
            color: #0f172a;
            transition: all 0.15s ease;
        }

        .input-number-cell:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
            background-color: #f8fafc;
        }

        .dark .input-number-cell {
            background-color: #0f172a;
            border-color: #475569;
            color: #f8fafc;
        }

        .dark .input-number-cell:focus {
            background-color: #1e293b;
            border-color: #3b82f6;
        }
        .batch-filter-row {
            display: flex !important;
            flex-direction: row !important;
            align-items: flex-end !important;
            justify-content: space-between !important;
            gap: 1.25rem !important;
            width: 100% !important;
        }

        .batch-filter-item {
            flex: 1 1 0% !important;
            min-width: 0 !important;
        }

        .batch-filter-actions {
            flex: 0 0 auto !important;
            display: flex !important;
            align-items: center !important;
        }
    </style>

    @php
        $monthsNames = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];
        $selectedMonthName = $monthsNames[intval($selectedMonth)] ?? $selectedMonth;
    @endphp

    <!-- Panel de Selección de Mes y Año -->
    <div class="filter-panel">
        <div class="batch-filter-row">
            <!-- 1. Campo Año -->
            <div class="batch-filter-item">
                <label class="filter-label">Año</label>
                <select wire:model.live="selectedYear" class="filter-input select-premium" style="height: 2.375rem; font-size: 0.875rem;">
                    @foreach(range(2025, 2035) as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <!-- 2. Campo Mes -->
            <div class="batch-filter-item">
                <label class="filter-label">Mes</label>
                <select wire:model.live="selectedMonth" class="filter-input select-premium" style="height: 2.375rem; font-size: 0.875rem;">
                    @foreach($monthsNames as $num => $name)
                        <option value="{{ $num }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- 3. Botón de Guardado -->
            <div class="batch-filter-actions">
                <button type="button" wire:click="save" class="btn-primary" style="height: 2.375rem;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                    </svg>
                    Guardar Carga del Mes
                </button>
            </div>
        </div>

        <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500 dark:text-gray-400">
            Mostrando registros de: <strong class="text-blue-600 dark:text-blue-400 font-bold text-sm">{{ $selectedMonthName }} {{ $selectedYear }}</strong>
        </div>
    </div>

    <!-- Tabla de Edición de Carga por Ruta -->
    <div class="table-container-v2">
        <div class="table-header flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold flex items-center gap-2">
                    📦 Matriz de Carga — {{ $selectedMonthName }} {{ $selectedYear }}
                </h3>
                <p class="text-xs mt-0.5 text-gray-300">Modifique los valores de peso (Kg) e ingresos (Bs.) por cada ruta y guarde los cambios</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-white/10 text-white text-xs font-bold">{{ count($cargoData) }} rutas</span>
        </div>

        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="text-align: left; padding-left: 1.5rem; width: 35%;">Ruta Comercial</th>
                        <th style="text-align: right; width: 30%;">Peso de Carga (Kg)</th>
                        <th style="text-align: right; width: 35%;">Ingresos Generados (Bs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cargoData as $rutaId => $data)
                        <tr>
                            <td style="text-align: left; padding-left: 1.5rem;">
                                <span class="font-bold text-gray-900 dark:text-white block">{{ $data['ruta_label'] }}</span>
                            </td>
                            <td>
                                <div class="relative">
                                    <input type="number" 
                                        step="0.01" 
                                        min="0"
                                        wire:model="cargoData.{{ $rutaId }}.peso_kg" 
                                        class="input-number-cell" 
                                        placeholder="0.00" />
                                </div>
                            </td>
                            <td>
                                <div class="relative">
                                    <input type="number" 
                                        step="0.01" 
                                        min="0"
                                        wire:model="cargoData.{{ $rutaId }}.ingresos_bs" 
                                        class="input-number-cell" 
                                        placeholder="0.00" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-800 flex justify-end">
            <button type="button" wire:click="save" class="btn-primary">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                </svg>
                Guardar Carga del Mes
            </button>
        </div>
    </div>
</x-filament-panels::page>
