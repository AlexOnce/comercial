<div>
    <!-- Header Section -->
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-slate-100 tracking-tight">Registro de Vuelos</h1>

    </div>

    <!-- KPIs Section Grouped by Business Area and Regionals -->
    <div class="space-y-10 mb-10">
        <!-- 1. Volumen Vuelos Comerciales y Especiales -->
        <div>
            <h2
                class="text-xl font-bold text-gray-800 dark:text-slate-100 flex items-center justify-between gap-2 mb-4 border-b pb-2 border-gray-200 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                    </span>
                    Vuelos Comerciales
                </div>
                <span
                    class="text-[10px] sm:text-xs font-normal text-gray-500 dark:text-slate-400 font-mono bg-gray-100 dark:bg-slate-800/80 px-2 py-0.5 rounded flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Datos hasta: {{ $lastUpdateVuelo }}
                </span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Card 1: Vuelos Operados -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Vuelos Operados</p>
                        <p class="text-3xl font-extrabold text-gray-900 dark:text-white mt-2">
                            {{ number_format($totalFlights) }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Comercial: <strong
                                class="text-gray-800 dark:text-slate-200">{{ number_format($vuelosComerciales) }}</strong>
                        </p>
                    </div>
                    <div class="p-3 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                    </div>
                </div>

                <!-- Card 2: Pasajeros Transportados -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Pasajeros Transportados</p>
                        <p class="text-3xl font-extrabold text-gray-900 dark:text-white mt-2">
                            {{ number_format($totalPax) }} <span
                                class="text-sm font-semibold text-gray-500 dark:text-slate-400">PAX</span>
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Comercial: <strong
                                class="text-gray-800 dark:text-slate-200">{{ number_format($paxComercial) }}</strong>
                        </p>
                    </div>
                    <div class="p-3 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                            </path>
                        </svg>
                    </div>
                </div>

                <!-- Card 3: Factor Ocupacional -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Factor Ocupacional Promedio</p>
                        <p class="text-3xl font-extrabold text-gray-900 dark:text-white mt-2">{{ $avgOccupancy }}%</p>
                        <div class="mt-2 flex items-center gap-2">
                            <div class="w-24 bg-gray-200 dark:bg-slate-700 rounded-full h-1.5 overflow-hidden">
                                @php
                                    $colorClass = $avgOccupancy >= 70 ? 'bg-emerald-500' : ($avgOccupancy >= 50 ? 'bg-amber-500' : 'bg-red-500');
                                @endphp
                                <div class="h-1.5 rounded-full {{ $colorClass }}"
                                    style="width: {{ min(100, max(0, $avgOccupancy)) }}%"></div>
                            </div>
                            <span class="text-xs text-gray-500 dark:text-slate-400">Comercial</span>
                        </div>
                    </div>
                    <div class="p-3 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 002 2h2a2 2 0 002-2z">
                            </path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Comerciales Financieros (Ingresos, Combustible y Rentabilidad) -->
        <div>
            <h2
                class="text-xl font-bold text-gray-800 dark:text-slate-100 flex items-center justify-between gap-2 mb-4 border-b pb-2 border-gray-200 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <span
                        class="p-1.5 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M12 16v1M10 21h4a2 2 0 002-2V7a2 2 0 00-2-2h-4a2 2 0 00-2 2v12a2 2 0 002 2z">
                            </path>
                        </svg>
                    </span>
                    Vuelos Comerciales (Ingresos, Combustible y Rentabilidad)
                </div>
                <span
                    class="text-[10px] sm:text-xs font-normal text-gray-500 dark:text-slate-400 font-mono bg-gray-100 dark:bg-slate-800/80 px-2 py-0.5 rounded flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Datos hasta: {{ $lastUpdateVuelo }}
                </span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Card 5: Ingresos Totales -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Ingresos Totales</p>
                        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">Bs.
                            {{ number_format($totalIncome, 2) }}
                        </p>
                    </div>
                    <div
                        class="p-3 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M12 16v1M10 21h4a2 2 0 002-2V7a2 2 0 00-2-2h-4a2 2 0 00-2 2v12a2 2 0 002 2z">
                            </path>
                        </svg>
                    </div>
                </div>

                <!-- Card 6: Consumo de Combustible -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Consumo de Combustible</p>
                        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2"><span
                                class="text-lg font-bold text-gray-900 dark:text-slate-200">Bs.
                            </span>{{ number_format($totalFuelCosto, 2) }}</p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Cantidad Total: <strong
                                class="text-gray-800 dark:text-slate-200">{{ number_format($totalFuelLitros, 2) }}
                                Lts</strong></p>
                    </div>
                    <div class="p-3 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z">
                            </path>
                        </svg>
                    </div>
                </div>

                <!-- Card 8: Rentabilidad Comercial -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Rentabilidad Comercial</p>
                        <p
                            class="text-2xl font-extrabold mt-2 {{ $netProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-650 dark:text-red-400' }}">
                            Bs. {{ number_format($netProfit, 2) }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Margen de rentabilidad comercial
                            general: <strong class="text-gray-800 dark:text-slate-200">{{ $profitMargin }}%</strong></p>
                    </div>
                    <div
                        class="p-3 {{ $netProfit >= 0 ? 'bg-emerald-50 dark:bg-emerald-900/30' : 'bg-red-50 dark:bg-red-900/30' }} {{ $netProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Vuelos Charter (Ingresos, Combustible y Rentabilidad) -->
        <div>
            <h2
                class="text-xl font-bold text-gray-800 dark:text-slate-100 flex items-center justify-between gap-2 mb-4 border-b pb-2 border-gray-200 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <span
                        class="p-1.5 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                            </path>
                        </svg>
                    </span>
                    Vuelos Chárter
                </div>
                <span
                    class="text-[10px] sm:text-xs font-normal text-gray-500 dark:text-slate-400 font-mono bg-gray-100 dark:bg-slate-800/80 px-2 py-0.5 rounded flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Datos hasta: {{ $lastUpdateCharter }}
                </span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Card 8: Ingresos Chárter -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Ingresos Chárter</p>
                        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">Bs.
                            {{ number_format($totalCharterIncome, 2) }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Vuelos: <strong
                                class="text-gray-800 dark:text-slate-200">{{ number_format($totalCharterFlights) }}</strong>
                        </p>
                    </div>
                    <div
                        class="p-3 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M12 16v1M10 21h4a2 2 0 002-2V7a2 2 0 00-2-2h-4a2 2 0 00-2 2v12a2 2 0 002 2z">
                            </path>
                        </svg>
                    </div>
                </div>

                <!-- Card 9: Consumo Combustible Chárter -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Consumo de Combustible</p>
                        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">Bs.
                            {{ number_format($totalCharterFuel, 2) }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Costo total de combustible para vuelos
                            chárter</p>
                    </div>
                    <div class="p-3 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z">
                            </path>
                        </svg>
                    </div>
                </div>

                <!-- Card 10: Rentabilidad Chárter -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Rentabilidad Chárter</p>
                        <p
                            class="text-2xl font-extrabold mt-2 {{ $netProfitCharter >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-650 dark:text-red-400' }}">
                            Bs. {{ number_format($netProfitCharter, 2) }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Margen de rentabilidad: <strong
                                class="text-gray-800 dark:text-slate-200">{{ $charterMargin }}%</strong></p>
                    </div>
                    <div
                        class="p-3 {{ $netProfitCharter >= 0 ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400' : 'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400' }} rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Carga -->
        <div>
            <h2
                class="text-xl font-bold text-gray-800 dark:text-slate-100 flex items-center justify-between gap-2 mb-4 border-b pb-2 border-gray-200 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-350 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </span>
                    Carga Transportada
                </div>
                <span
                    class="text-[10px] sm:text-xs font-normal text-gray-500 dark:text-slate-400 font-mono bg-gray-100 dark:bg-slate-800/80 px-2 py-0.5 rounded flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Datos hasta: {{ $lastUpdateCarga }}
                </span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Card 4: Carga Transportada -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Carga Transportada</p>
                        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">Bs.
                            {{ number_format($totalCargoIncome, 2) }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Peso Total: <strong
                                class="text-gray-850 dark:text-slate-200">{{ number_format($totalCargoWeight, 2) }}
                                Kg</strong></p>
                    </div>
                    <div class="p-3 bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-350 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Servicios SAT por Regionales -->
        <div>
            <h2
                class="text-xl font-bold text-gray-800 dark:text-slate-100 flex items-center justify-between gap-2 mb-4 border-b pb-2 border-gray-200 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
                            </path>
                        </svg>
                    </span>
                    Servicios de Asistencia en Tierra (SAT) por Regionales
                </div>
                <span
                    class="text-[10px] sm:text-xs font-normal text-gray-500 dark:text-slate-400 font-mono bg-gray-100 dark:bg-slate-800/80 px-2 py-0.5 rounded flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Datos hasta: {{ $lastUpdateSat }}
                </span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($regionalsStats as $rId => $stat)
                    <div
                        class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">SAT:
                                {{ $stat['name'] }}
                            </p>
                            <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">Bs.
                                {{ number_format($stat['sat']['bob'], 2) }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Equivalente: <strong
                                    class="text-gray-800 dark:text-slate-200">$ {{ number_format($stat['sat']['usd'], 2) }}
                                    USD</strong></p>
                        </div>
                        <div class="p-3 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-lg">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
                                </path>
                            </svg>
                        </div>
                    </div>
                @endforeach

                <!-- Total Consolidado SAT -->
                <div
                    class="bg-slate-50 dark:bg-slate-800/80 rounded-xl shadow-sm border-2 border-slate-300 dark:border-slate-700 p-6 flex items-center justify-between hover:shadow-md transition-shadow">
                    <div>
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">
                            TOTAL SAT CONSOLIDADO
                        </p>
                        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">Bs.
                            {{ number_format($totalSatBob, 2) }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Equivalente: <strong
                                class="text-gray-800 dark:text-slate-200">$ {{ number_format($totalSatUsd, 2) }}
                                USD</strong></p>
                    </div>
                    <div class="p-3 bg-slate-200/70 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                            </path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 p-6 mb-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <!-- Search Nro Vuelo -->
            <div>
                <label for="search" class="block text-sm font-semibold text-gray-700 dark:text-slate-350 mb-1">Nro.
                    Vuelo</label>
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" id="search"
                        class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-10 sm:text-sm border-gray-300 dark:border-slate-700 rounded-lg p-2 border bg-white dark:bg-slate-800 text-gray-900 dark:text-white"
                        placeholder="Ej: OB-123">
                </div>
            </div>

            <!-- Route Filter -->
            <div>
                <label for="route"
                    class="block text-sm font-semibold text-gray-700 dark:text-slate-350 mb-1">Ruta</label>
                <select wire:model.live="routeFilter" id="route"
                    class="focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 dark:border-slate-700 rounded-lg p-2 border bg-white dark:bg-slate-800 text-gray-900 dark:text-white">
                    <option value="">Todas las Rutas</option>
                    @foreach($availableRoutes as $ruta)
                        <option value="{{ $ruta->id }}">{{ $ruta->ruta_completa }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Date From -->
            <div>
                <label for="dateFrom" class="block text-sm font-semibold text-gray-700 dark:text-slate-350 mb-1">Desde
                    Fecha</label>
                <input wire:model.live="dateFrom" type="date" id="dateFrom"
                    class="focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 dark:border-slate-700 rounded-lg p-2 border bg-white dark:bg-slate-800 text-gray-900 dark:text-white">
            </div>

            <!-- Date To -->
            <div>
                <label for="dateTo" class="block text-sm font-semibold text-gray-700 dark:text-slate-350 mb-1">Hasta
                    Fecha</label>
                <input wire:model.live="dateTo" type="date" id="dateTo"
                    class="focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 dark:border-slate-700 rounded-lg p-2 border bg-white dark:bg-slate-800 text-gray-900 dark:text-white">
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <button wire:click="clearFilters"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-slate-700 shadow-sm text-sm font-medium rounded-lg text-gray-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-750 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                <svg class="-ml-1 mr-2 h-5 w-5 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                    </path>
                </svg>
                Limpiar Filtros
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div
        class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-slate-800">
                <thead class="bg-gray-50 dark:bg-slate-800/80">
                    <tr>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Fecha</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Nro Vuelo</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Ruta</th>
                        <th scope="col"
                            class="px-6 py-4 text-center text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            PAX</th>
                        <th scope="col"
                            class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Ingresos PAX (Bs)</th>
                        <th scope="col"
                            class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                            Combustible (Bs)</th>
                        <th scope="col"
                            class="px-6 py-4 text-right text-xs font-bold text-gray-800 dark:text-slate-200 uppercase tracking-wider bg-gray-100 dark:bg-slate-800/40">
                            Rentabilidad (Bs)</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-slate-900 divide-y divide-gray-200 dark:divide-slate-800">
                    @forelse($vuelos as $vuelo)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-slate-100">
                                {{ \Carbon\Carbon::parse($vuelo->fecha_operacion)->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="px-2.5 py-1 text-xs font-bold rounded-full bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300">
                                    {{ $vuelo->numero_vuelo }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-slate-100">
                                {{ $vuelo->ruta ? $vuelo->ruta->ruta_completa : 'N/A' }}
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-center font-semibold text-amber-600 dark:text-amber-400">
                                {{ $vuelo->tipo_vuelo === 'charter' ? '—' : $vuelo->total_pax }}
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                {{ number_format($vuelo->ingreso_total, 2) }}
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-red-500 dark:text-red-400">
                                {{ number_format($vuelo->costo_combustible ?? 0, 2) }}
                            </td>
                            @php
                                $rentabilidad = $vuelo->ingreso_total - ($vuelo->costo_combustible ?? 0) - $vuelo->services->sum('pivot.total_amount');
                            @endphp
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold bg-gray-50 dark:bg-slate-800/40 border-l border-gray-100 dark:border-slate-800 {{ $rentabilidad >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $rentabilidad >= 0 ? '+' : '' }}{{ number_format($rentabilidad, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-slate-400">
                                <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-slate-600 mb-3" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                </svg>
                                No se encontraron vuelos con los filtros aplicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($vuelos->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-slate-800">
                {{ $vuelos->links() }}
            </div>
        @endif
    </div>
</div>