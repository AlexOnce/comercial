<x-filament-panels::layout.base :livewire="$livewire">
    @php
        $renderHookScopes = $livewire?->getRenderHookScopes();
    @endphp

    <style>
        /* General styling resets and layout config */
        html,
        body {
            margin: 0;
            padding: 0;
            height: 100%;
            background-color: #0b0f19 !important;
            font-family: var(--font-family), sans-serif;
        }

        .custom-login-container {
            display: grid;
            grid-template-columns: 1fr;
            min-height: 100vh;
            width: 100%;
            background-color: #0b0f19;
            overflow: hidden;
        }

        @media (min-width: 1024px) {
            .custom-login-container {
                grid-template-columns: 1fr 1.25fr;
            }
        }

        /* Form side (Left on desktop) */
        .login-form-side {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.5rem;
            background: radial-gradient(circle at top left, #1a233a, #0b0f19);
            position: relative;
            overflow: hidden;
        }

        @media (max-width: 1023px) {
            .login-form-side {
                background-image: linear-gradient(rgba(11, 15, 25, 0.88), rgba(11, 15, 25, 0.88)), url('{{ asset('images/login_background.png') }}');
                background-size: cover;
                background-position: center;
            }
        }

        /* Decorative glowing orbs behind login card */
        .login-form-side::before {
            content: '';
            position: absolute;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.12) 0%, transparent 70%);
            top: -100px;
            left: -100px;
            pointer-events: none;
        }

        .login-form-side::after {
            content: '';
            position: absolute;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(147, 51, 234, 0.08) 0%, transparent 70%);
            bottom: -150px;
            right: -150px;
            pointer-events: none;
        }

        .login-form-wrapper {
            width: 100%;
            max-width: 440px;
            z-index: 10;
            background: rgba(22, 30, 49, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 3rem 2.25rem;
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .login-form-wrapper:hover {
            border-color: rgba(59, 130, 246, 0.22);
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.6), 0 0 30px rgba(59, 130, 246, 0.04);
        }

        /* Image side (Right on desktop) */
        .login-image-side {
            display: none;
            background-size: cover;
            background-position: center;
            position: relative;
            padding: 4.5rem;
            flex-direction: column;
            justify-content: flex-end;
            border-left: 1px solid rgba(255, 255, 255, 0.05);
        }

        @media (min-width: 1024px) {
            .login-image-side {
                display: flex;
            }
        }

        .login-image-side .overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(11, 15, 25, 0.75) 0%, rgba(11, 15, 25, 0.2) 50%, rgba(11, 15, 25, 0.85) 100%);
            z-index: 1;
        }

        .branding-content {
            position: relative;
            z-index: 2;
            color: #ffffff;
            max-width: 550px;
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .branding-title {
            font-size: 3.75rem;
            font-weight: 900;
            letter-spacing: -0.05em;
            margin: 0;
            background: linear-gradient(135deg, #ffffff 30%, #93c5fd 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .branding-subtitle {
            font-size: 1.1rem;
            font-weight: 600;
            color: #ffffffff;
            margin: 0.5rem 0 0 0;
            text-transform: uppercase;
            letter-spacing: 0.15em;
        }

        .branding-divider {
            width: 70px;
            height: 4px;
            background: linear-gradient(to right, #3b82f6, #6366f1);
            margin: 1.5rem 0;
            border-radius: 9999px;
        }

        .branding-description {
            font-size: 1.15rem;
            line-height: 1.6;
            color: #ffffffff;
            margin: 0;
            font-weight: 300;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Filament component styling overrides within the card */
        .login-form-wrapper .fi-simple-header {
            margin-bottom: 2rem;
            text-align: center;
        }

        .login-form-wrapper .fi-simple-header-heading {
            color: #ffffff !important;
            font-size: 1.75rem !important;
            font-weight: 800 !important;
            letter-spacing: -0.025em !important;
        }

        .login-form-wrapper .fi-simple-header-subheading {
            color: #94a3b8 !important;
            margin-top: 0.5rem !important;
            font-size: 0.95rem !important;
        }

        /* Form Labels & Fields */
        .login-form-wrapper label {
            color: #e2e8f0 !important;
            font-weight: 500 !important;
            font-size: 0.875rem !important;
        }

        /* Input wrappers styling (so fields and suffixes look integrated and dark) */
        .login-form-wrapper .fi-input-wrp {
            background-color: rgba(11, 15, 25, 0.7) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 0.75rem !important;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2) !important;
            transition: all 0.2s ease !important;
        }

        .login-form-wrapper .fi-input-wrp:focus-within {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25), inset 0 2px 4px rgba(0, 0, 0, 0.2) !important;
            background-color: rgba(11, 15, 25, 0.9) !important;
        }

        /* Inner inputs formatting */
        .login-form-wrapper input[type="text"],
        .login-form-wrapper input[type="email"],
        .login-form-wrapper input[type="password"] {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            color: #ffffff !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.95rem !important;
        }

        .login-form-wrapper input[type="text"]:focus,
        .login-form-wrapper input[type="email"]:focus,
        .login-form-wrapper input[type="password"]:focus {
            outline: none !important;
            box-shadow: none !important;
        }

        /* Suffix icons and actions (like show password button) */
        .login-form-wrapper .fi-input-wrp-suffix button,
        .login-form-wrapper .fi-input-wrp-suffix svg {
            color: #94a3b8 !important;
        }

        .login-form-wrapper .fi-input-wrp-suffix button:hover svg {
            color: #ffffff !important;
        }

        /* Action Buttons */
        .login-form-wrapper button[type="submit"] {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%) !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            font-size: 0.95rem !important;
            padding: 0.8rem 1.5rem !important;
            border-radius: 0.75rem !important;
            border: none !important;
            transition: all 0.2s ease !important;
            box-shadow: 0 4px 14px rgba(59, 130, 246, 0.3) !important;
            width: 100% !important;
            cursor: pointer !important;
        }

        .login-form-wrapper button[type="submit"]:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.35) !important;
        }

        .login-form-wrapper button[type="submit"]:active {
            transform: translateY(1px) !important;
        }

        /* Checkbox overrides */
        .login-form-wrapper input[type="checkbox"] {
            border-radius: 0.375rem !important;
            border-color: rgba(255, 255, 255, 0.2) !important;
            background-color: rgba(11, 15, 25, 0.6) !important;
            color: #3b82f6 !important;
            cursor: pointer !important;
        }

        .login-form-wrapper input[type="checkbox"]:focus {
            ring-color: #3b82f6 !important;
        }

        /* Links & Registration text */
        .login-form-wrapper a {
            color: #60a5fa !important;
            font-weight: 500 !important;
            transition: color 0.15s ease !important;
        }

        .login-form-wrapper a:hover {
            color: #93c5fd !important;
            text-decoration: underline !important;
        }

        .login-form-wrapper span,
        .login-form-wrapper p {
            color: #94a3b8 !important;
        }

        /* Base resets */
        .fi-simple-page {
            width: 100% !important;
            padding: 0 !important;
            background: none !important;
            box-shadow: none !important;
        }

        .fi-simple-page-content {
            width: 100% !important;
        }

        /* Back to Portal Link Micro-interaction */
        .back-portal-link {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.5rem !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            color: #60a5fa !important;
            text-decoration: none !important;
            transition: all 0.2s ease !important;
        }
        
        .back-portal-link:hover {
            color: #93c5fd !important;
            text-decoration: none !important;
        }
        
        .back-portal-link svg {
            transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }
        
        .back-portal-link:hover svg {
            transform: translateX(-4px) !important;
        }

        /* Logo premium sizing and interaction */
        .login-form-wrapper img {
            height: 46px !important;
            max-height: 46px !important;
            width: auto !important;
            transition: transform 0.3s ease !important;
            filter: drop-shadow(0 0 10px rgba(59, 130, 246, 0.35)) !important;
        }

        .login-form-wrapper img:hover {
            transform: scale(1.05) !important;
        }

        /* El login siempre usa fondo oscuro: mantener siempre el logo blanco */
        .login-form-wrapper .tamep-logo-light,
        html.dark .login-form-wrapper .tamep-logo-light {
            display: none !important;
        }

        .login-form-wrapper .tamep-logo-dark,
        html.dark .login-form-wrapper .tamep-logo-dark {
            display: block !important;
        }
    </style>

    <div class="custom-login-container">
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIMPLE_LAYOUT_START, scopes: $renderHookScopes) }}

        <!-- Left Side: Login Form -->
        <div class="login-form-side">
            <div class="login-form-wrapper">
                {{ $slot }}

                <div class="mt-6 border-t border-gray-700/50 pt-6 text-center">
                    <a href="{{ url('/') }}" class="back-portal-link">
                        <svg class="w-4 h-4" style="width: 16px; height: 16px; display: inline-block;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                        Volver al Portal Público
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Side: Beautiful Image & Marketing/Branding Content -->
        <div class="login-image-side" style="background-image: url('{{ asset('images/login_background.png') }}');">
            <div class="overlay"></div>
            <div class="branding-content">
                <p class="branding-subtitle">Sistema Comercial y de Operaciones</p>
                <div class="branding-divider"></div>
                <p class="branding-description">
                    Plataforma administrativa integral para la gestión comercial, control de rutas, matriz tarifaria y
                    operaciones de vuelos.
                </p>
            </div>
        </div>

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIMPLE_LAYOUT_END, scopes: $renderHookScopes) }}
    </div>
</x-filament-panels::layout.base>