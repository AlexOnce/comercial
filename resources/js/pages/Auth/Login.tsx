import { useState, type FormEvent } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    ArrowRight,
    Eye,
    EyeOff,
    Loader2,
    Lock,
    Mail,
    Monitor,
    Moon,
    ShieldCheck,
    Sun,
} from 'lucide-react';
import type { SharedPageProps } from '@/types';
import { useTheme } from '@/hooks/useTheme';
import { cn } from '@/lib/format';

interface LoginPageProps {
    loginBackground: string;
}

export default function AuthLogin({ loginBackground }: LoginPageProps) {
    const { props } = usePage<SharedPageProps>();
    const { assets, flash } = props;
    const { mode, setMode, isDark } = useTheme();
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post('/login', {
            onFinish: () => setData('password', ''),
        });
    };

    return (
        <div className="min-h-screen w-full bg-white text-slate-900 lg:grid lg:grid-cols-[minmax(440px,46%)_1fr] dark:bg-[#070d1b] dark:text-slate-100">
            <Head title="Iniciar Sesión · TAMep Comercial" />

            {/* Mobile panoramic aviation header */}
            <div className="relative h-44 w-full overflow-hidden sm:h-56 lg:hidden">
                <img
                    src={loginBackground}
                    alt="TAMep Aeronave"
                    className="h-full w-full object-cover object-center"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-white via-slate-950/35 to-slate-950/50 dark:from-[#070d1b]" />
                <div className="absolute top-4 right-4 left-4 flex items-center justify-between">
                    <Link
                        href="/"
                        className="inline-flex items-center gap-1.5 rounded-full bg-slate-950/55 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-md transition-colors hover:bg-slate-950/75"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Portal Público
                    </Link>
                    <div className="inline-flex items-center rounded-full bg-slate-950/55 p-0.5 backdrop-blur-md">
                        <button
                            type="button"
                            onClick={() => setMode('light')}
                            aria-label="Modo claro"
                            className={cn(
                                'rounded-full p-1.5 transition-colors',
                                mode === 'light' ? 'bg-white text-amber-500' : 'text-slate-300 hover:text-white',
                            )}
                        >
                            <Sun className="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            onClick={() => setMode('dark')}
                            aria-label="Modo oscuro"
                            className={cn(
                                'rounded-full p-1.5 transition-colors',
                                mode === 'dark' ? 'bg-slate-800 text-sky-400' : 'text-slate-300 hover:text-white',
                            )}
                        >
                            <Moon className="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>

            {/* Left Column: Clean Executive Form Workspace */}
            <div className="relative flex flex-col justify-between px-6 py-6 sm:px-10 lg:px-12 lg:py-8 xl:px-16">
                {/* Desktop Top Navigation */}
                <div className="hidden items-center justify-between lg:flex">
                    <Link
                        href="/"
                        className="group inline-flex items-center gap-2 rounded-xl border border-slate-200/90 bg-slate-50/70 px-3 py-1.5 text-xs font-semibold text-slate-600 transition-all hover:border-sky-300 hover:bg-sky-50/70 hover:text-sky-700 dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-300 dark:hover:border-sky-800 dark:hover:text-sky-300"
                    >
                        <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" />
                        <span>Portal Público</span>
                    </Link>

                    {/* Theme Switcher */}
                    <div className="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 dark:border-slate-800 dark:bg-slate-900">
                        <button
                            type="button"
                            onClick={() => setMode('light')}
                            title="Modo claro"
                            className={cn(
                                'rounded-lg p-1.5 transition-colors',
                                mode === 'light'
                                    ? 'bg-white text-amber-500 shadow-xs dark:bg-slate-800'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                            )}
                        >
                            <Sun className="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            onClick={() => setMode('dark')}
                            title="Modo oscuro"
                            className={cn(
                                'rounded-lg p-1.5 transition-colors',
                                mode === 'dark'
                                    ? 'bg-slate-800 text-sky-400 shadow-xs'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                            )}
                        >
                            <Moon className="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            onClick={() => setMode('system')}
                            title="Tema del sistema"
                            className={cn(
                                'rounded-lg p-1.5 transition-colors',
                                mode === 'system'
                                    ? 'bg-white text-sky-600 shadow-xs dark:bg-slate-800 dark:text-sky-400'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                            )}
                        >
                            <Monitor className="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                {/* Centered Login Form */}
                <div className="mx-auto my-auto w-full max-w-[390px] py-6 lg:py-10">
                    {/* Brand Identity */}
                    <div className="mb-8">
                        <img
                            src={isDark ? assets.logoDark : assets.logoLight}
                            alt="Logo TAMep"
                            className="h-11 w-auto object-contain"
                        />
                        <div className="mt-5 h-1 w-14 rounded-full bg-gradient-to-r from-amber-400 via-sky-500 to-blue-800" />
                        <h1 className="mt-5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-[28px] dark:text-white">
                            Iniciar sesión
                        </h1>
                        <p className="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                            Ingresa tus credenciales para acceder al sistema comercial y operativo.
                        </p>
                    </div>

                    {/* Flash Notifications */}
                    {flash?.info && (
                        <div className="mb-5 flex items-center gap-2.5 rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs font-semibold text-sky-800 dark:border-sky-900/80 dark:bg-sky-950/50 dark:text-sky-200">
                            <ShieldCheck className="h-4 w-4 shrink-0 text-sky-600 dark:text-sky-400" />
                            <span>{flash.info}</span>
                        </div>
                    )}

                    {(flash?.error || errors.email) && (
                        <div className="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs font-semibold text-rose-700 dark:border-rose-900/80 dark:bg-rose-950/50 dark:text-rose-200">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" />
                            <span>{errors.email || flash?.error}</span>
                        </div>
                    )}

                    <form onSubmit={handleSubmit} className="space-y-5">
                        {/* Email Field */}
                        <div>
                            <label
                                htmlFor="email"
                                className="mb-1.5 block text-xs font-bold tracking-wide text-slate-700 uppercase dark:text-slate-300"
                            >
                                Correo electrónico
                            </label>
                            <div className="relative">
                                <Mail className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="email"
                                    type="email"
                                    required
                                    autoFocus
                                    autoComplete="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    placeholder="nombre@tamep.bo"
                                    className={cn(
                                        'w-full rounded-xl border bg-slate-50/70 py-3 pr-4 pl-10 text-sm font-medium text-slate-900 placeholder-slate-400 transition-all focus:bg-white focus:ring-4 focus:outline-none dark:bg-slate-900/80 dark:text-white dark:placeholder-slate-500 dark:focus:bg-slate-900',
                                        errors.email
                                            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/15 dark:border-rose-700'
                                            : 'border-slate-200 focus:border-sky-600 focus:ring-sky-500/15 dark:border-slate-800 dark:focus:border-sky-500',
                                    )}
                                />
                            </div>
                        </div>

                        {/* Password Field */}
                        <div>
                            <label
                                htmlFor="password"
                                className="mb-1.5 block text-xs font-bold tracking-wide text-slate-700 uppercase dark:text-slate-300"
                            >
                                Contraseña
                            </label>
                            <div className="relative">
                                <Lock className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    required
                                    autoComplete="current-password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder="Ingresa tu contraseña"
                                    className={cn(
                                        'w-full rounded-xl border bg-slate-50/70 py-3 pr-11 pl-10 text-sm font-medium text-slate-900 placeholder-slate-400 transition-all focus:bg-white focus:ring-4 focus:outline-none dark:bg-slate-900/80 dark:text-white dark:placeholder-slate-500 dark:focus:bg-slate-900',
                                        errors.password
                                            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/15 dark:border-rose-700'
                                            : 'border-slate-200 focus:border-sky-600 focus:ring-sky-500/15 dark:border-slate-800 dark:focus:border-sky-500',
                                    )}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((v) => !v)}
                                    tabIndex={-1}
                                    aria-label={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                                    className="absolute top-1/2 right-3 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-200/60 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                >
                                    {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                </button>
                            </div>
                            {errors.password && (
                                <p className="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">
                                    {errors.password}
                                </p>
                            )}
                        </div>

                        {/* Remember Row */}
                        <div className="flex items-center justify-between gap-2 pt-0.5">
                            <label className="flex cursor-pointer items-center gap-2.5 text-xs font-medium text-slate-600 select-none dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-700 dark:bg-slate-900"
                                />
                                <span>Mantener sesión iniciada</span>
                            </label>

                            <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                <ShieldCheck className="h-3.5 w-3.5" />
                                Acceso seguro
                            </span>
                        </div>

                        {/* Primary CTA */}
                        <button
                            type="submit"
                            disabled={processing}
                            className="group relative inline-flex w-full cursor-pointer items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-[#0f2966] via-[#15459e] to-[#0284c7] px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-900/20 transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-sky-600/25 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-65"
                        >
                            {processing ? (
                                <>
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                    <span>Verificando acceso...</span>
                                </>
                            ) : (
                                <>
                                    <span>Ingresar al Panel</span>
                                    <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
                                </>
                            )}
                        </button>
                    </form>
                </div>

                {/* Clean Institutional Footer */}
                <div className="border-t border-slate-100 pt-5 text-center text-[11px] text-slate-400 lg:text-left dark:border-slate-800/80 dark:text-slate-500">
                    &copy; {new Date().getFullYear()} TAMep · Transporte Aéreo Militar · Empresa Pública
                </div>
            </div>

            {/* Right Column: Framed Panoramic TAMep Aviation Showcase */}
            <div className="hidden bg-slate-100 p-4 lg:flex dark:bg-[#050a14]">
                <div className="relative flex h-full w-full overflow-hidden rounded-3xl shadow-2xl ring-1 ring-slate-900/10 dark:ring-white/10">
                    <img
                        src={loginBackground}
                        alt="TAMep Transporte Aéreo Militar"
                        className="h-full w-full object-cover object-center"
                    />

                    {/* Subtle top vignette only — keeps aircraft, logo and 5 institutional values 100% unobstructed */}
                    <div className="pointer-events-none absolute inset-x-0 top-0 h-36 bg-gradient-to-b from-slate-950/65 via-slate-950/20 to-transparent" />

                    {/* Compact glass pill in top-left corner */}
                    <div className="absolute top-6 left-6 z-10">
                        <div className="inline-flex items-center gap-2.5 rounded-2xl border border-white/15 bg-slate-950/45 px-4 py-2 text-xs font-semibold text-white backdrop-blur-md">
                            <span className="h-2 w-2 rounded-full bg-amber-400 shadow-[0_0_8px_rgba(251,191,36,0.9)]" />
                            <span>Sistema Comercial y de Operaciones</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
