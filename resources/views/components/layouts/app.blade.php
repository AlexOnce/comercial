<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title ?? 'Portal Público - Registro' }}</title>

    <!-- Cargar Tailwind CSS desde CDN para desarrollo rápido (en prod debería usarse Vite) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    @livewireStyles
</head>

<body class="bg-gray-50 dark:bg-slate-950 min-h-screen font-sans text-gray-900 dark:text-slate-100 antialiased selection:bg-blue-500 selection:text-white flex flex-col">

    <!-- Navbar -->
    <nav class="bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-800 shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center gap-2.5">
                        <img src="{{ asset('logotam-light.png') }}" alt="Logo TAMep" class="h-8 w-auto object-contain dark:hidden">
                        <img src="{{ asset('logotam.png') }}" alt="Logo TAMep" class="h-8 w-auto object-contain hidden dark:block">
                        <span class="font-bold text-xl text-gray-800 dark:text-slate-100 tracking-tight">Portal Comercial TAMep</span>
                    </div>
                </div>
                <div class="flex items-center">
                    <a href="{{ url('/admin') }}"
                        class="text-sm font-medium text-gray-500 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1">
                            </path>
                        </svg>
                        Iniciar Sesion
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="py-8 flex-grow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{ $slot }}
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white dark:bg-slate-900 border-t border-gray-200 dark:border-slate-800 mt-auto">
        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
            <p class="text-center text-sm text-gray-500 dark:text-slate-400">
                &copy; {{ date('Y') }} Sistema de Registro. Todos los derechos reservados.
            </p>
        </div>
    </footer>

    @livewireScripts
</body>

</html>