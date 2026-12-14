<div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-4 py-3 bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-xl shadow-sm mt-3">
    <!-- Texto descriptivo y Selector por Página -->
    <div class="flex flex-wrap items-center gap-3 text-xs text-gray-600 dark:text-gray-400">
        @if ($paginator->total() > 0)
            <div>
                Mostrando 
                <strong class="font-bold text-gray-900 dark:text-white">{{ $paginator->firstItem() }}</strong> 
                al 
                <strong class="font-bold text-gray-900 dark:text-white">{{ $paginator->lastItem() }}</strong> 
                de 
                <strong class="font-bold text-blue-600 dark:text-blue-400">{{ number_format($paginator->total()) }}</strong> 
                registros
            </div>
        @else
            <div>Sin registros para mostrar</div>
        @endif

        <div class="flex items-center gap-1.5 pl-3 sm:border-l sm:border-gray-200 dark:sm:border-slate-700">
            <label for="perPageSelect" class="text-gray-500 dark:text-gray-400">Filas por pág:</label>
            <select id="perPageSelect" wire:model.live="perPage" class="text-xs bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-md py-1 px-2 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-1 focus:ring-blue-500 cursor-pointer">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
    </div>

    <!-- Botones de Paginación -->
    @if ($paginator->hasPages())
        <div class="flex items-center gap-1">
            {{-- Botón Primera Página --}}
            @if ($paginator->onFirstPage())
                <button type="button" disabled class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-300 dark:text-gray-700 cursor-not-allowed bg-gray-50 dark:bg-slate-800/40" title="Primera página">
                    <span style="font-size: 11px; font-weight: bold; line-height: 1;">«</span>
                </button>
            @else
                <button type="button" wire:click="gotoPage(1)" wire:loading.attr="disabled" class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors border border-gray-200 dark:border-slate-700 cursor-pointer" title="Primera página">
                    <span style="font-size: 11px; font-weight: bold; line-height: 1;">«</span>
                </button>
            @endif

            {{-- Botón Anterior --}}
            @if ($paginator->onFirstPage())
                <button type="button" disabled class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-300 dark:text-gray-700 cursor-not-allowed bg-gray-50 dark:bg-slate-800/40" title="Página anterior">
                    <svg style="width: 13px !important; height: 13px !important;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </button>
            @else
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors border border-gray-200 dark:border-slate-700 cursor-pointer" title="Página anterior">
                    <svg style="width: 13px !important; height: 13px !important;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </button>
            @endif

            {{-- Elementos de Página --}}
            @foreach ($elements as $element)
                {{-- Separador "..." --}}
                @if (is_string($element))
                    <span class="px-1.5 text-gray-400 dark:text-gray-600 text-xs font-bold">{{ $element }}</span>
                @endif

                {{-- Array de Enlaces --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <button type="button" disabled class="flex items-center justify-center min-w-8 h-8 px-2.5 rounded-lg text-xs font-bold text-white bg-blue-600 shadow-sm">
                                {{ $page }}
                            </button>
                        @else
                            <button type="button" wire:click="gotoPage({{ $page }})" class="flex items-center justify-center min-w-8 h-8 px-2.5 rounded-lg text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors border border-gray-200 dark:border-slate-700 cursor-pointer">
                                {{ $page }}
                            </button>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Botón Siguiente --}}
            @if ($paginator->hasMorePages())
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors border border-gray-200 dark:border-slate-700 cursor-pointer" title="Página siguiente">
                    <svg style="width: 13px !important; height: 13px !important;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            @else
                <button type="button" disabled class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-300 dark:text-gray-700 cursor-not-allowed bg-gray-50 dark:bg-slate-800/40" title="Página siguiente">
                    <svg style="width: 13px !important; height: 13px !important;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            @endif

            {{-- Botón Última Página --}}
            @if ($paginator->currentPage() < $paginator->lastPage())
                <button type="button" wire:click="gotoPage({{ $paginator->lastPage() }})" wire:loading.attr="disabled" class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors border border-gray-200 dark:border-slate-700 cursor-pointer" title="Última página">
                    <span style="font-size: 11px; font-weight: bold; line-height: 1;">»</span>
                </button>
            @else
                <button type="button" disabled class="flex items-center justify-center w-8 h-8 rounded-lg text-gray-300 dark:text-gray-700 cursor-not-allowed bg-gray-50 dark:bg-slate-800/40" title="Última página">
                    <span style="font-size: 11px; font-weight: bold; line-height: 1;">»</span>
                </button>
            @endif
        </div>
    @endif
</div>
