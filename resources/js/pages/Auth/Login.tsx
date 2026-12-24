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
    Radio,
    ShieldCheck,
} from 'lucide-react';
import type { SharedPageProps } from '@/types';
import { BoliviaFlightCanvas } from '@/components/auth/BoliviaFlightCanvas';
import { SpotlightCard } from '@/components/auth/SpotlightCard';
import { FloatingField } from '@/components/auth/FloatingField';

export default function AuthLogin() {
    const { props } = usePage<SharedPageProps>();
    const { assets, flash } = props;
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
        <div className="relative flex min-h-screen w-full flex-col justify-between overflow-hidden bg-[#040917] text-white selection:bg-sky-500 selection:text-white">
            <Head title="Iniciar Sesión · TAMep Comercial" />

            {/* Interactive Bolivia Airspace + Dual Spotlight Canvas */}
            <BoliviaFlightCanvas />

            {/* Top Floating Bar */}
            <header className="relative z-20 mx-auto flex w-full max-w-7xl items-center justify-between px-5 pt-5 sm:px-8 sm:pt-6">
                <Link
                    href="/"
                    className="group inline-flex items-center gap-2 rounded-full border border-white/10 bg-[#091326]/70 px-3.5 py-2 text-xs font-semibold text-slate-300 backdrop-blur-md transition-all hover:border-sky-400/40 hover:bg-[#0d1c38]/90 hover:text-white"
                >
                    <ArrowLeft className="h-3.5 w-3.5 text-sky-400 transition-transform group-hover:-translate-x-0.5" />
                    <span>Portal Público</span>
                </Link>

                <div className="hidden items-center gap-2 rounded-full border border-white/10 bg-[#091326]/70 px-3.5 py-1.5 text-[11px] font-semibold text-slate-300 backdrop-blur-md sm:inline-flex">
                    <span className="relative flex h-2 w-2">
                        <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                        <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-400" />
                    </span>
                    <Radio className="h-3.5 w-3.5 text-sky-400" />
                    <span className="font-mono tracking-wide text-slate-200">
                        LPB · CBB · VVI · CIJ · TDD · GYA
                    </span>
                </div>
            </header>

            {/* Centered Floating Glassmorphic Card */}
            <main className="relative z-20 flex flex-1 items-center justify-center px-4 py-8 sm:px-6">
                <div className="w-full max-w-[425px]">
                    <SpotlightCard>
                        {/* Brand Header */}
                        <div className="mb-7 text-center">
                            <div className="relative mx-auto mb-5 inline-flex items-center justify-center">
                                <div
                                    aria-hidden="true"
                                    className="absolute -inset-4 rounded-full bg-sky-500/15 blur-xl"
                                />
                                <img
                                    src={assets.logoDark}
                                    alt="Logo TAMep"
                                    className="relative h-12 w-auto object-contain drop-shadow-[0_0_16px_rgba(56,189,248,0.28)]"
                                />
                            </div>

                            <h1 className="bg-gradient-to-b from-white via-white to-slate-300 bg-clip-text text-2xl font-extrabold tracking-tight text-transparent sm:text-[26px]">
                                Acceso al Sistema
                            </h1>
                            <p className="mt-1.5 text-xs font-medium text-slate-400 sm:text-[13px]">
                                Plataforma Comercial y de Operaciones · TAMep
                            </p>
                        </div>

                        {/* Flash / Auth Feedback */}
                        {flash?.info && (
                            <div className="mb-5 flex items-center gap-2.5 rounded-xl border border-sky-400/25 bg-sky-500/10 px-3.5 py-2.5 text-xs font-semibold text-sky-200">
                                <ShieldCheck className="h-4 w-4 shrink-0 text-sky-400" />
                                <span>{flash.info}</span>
                            </div>
                        )}

                        {(flash?.error || errors.email) && (
                            <div className="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs font-semibold text-rose-200">
                                <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-400" />
                                <span>{errors.email || flash?.error}</span>
                            </div>
                        )}

                        {/* Form */}
                        <form onSubmit={handleSubmit} className="space-y-5">
                            <FloatingField
                                id="email"
                                label="Correo Electrónico"
                                type="email"
                                required
                                autoFocus
                                autoComplete="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                placeholder="usuario@tamep.bo"
                                icon={<Mail className="h-4 w-4" />}
                            />

                            <FloatingField
                                id="password"
                                label="Contraseña"
                                type={showPassword ? 'text' : 'password'}
                                required
                                autoComplete="current-password"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                placeholder="••••••••••••"
                                icon={<Lock className="h-4 w-4" />}
                                error={errors.password}
                                rightElement={
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((v) => !v)}
                                        tabIndex={-1}
                                        aria-label={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                                        className="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-white/10 hover:text-white"
                                    >
                                        {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                    </button>
                                }
                            />

                            <div className="flex items-center justify-between gap-2 pt-0.5">
                                <label className="flex cursor-pointer items-center gap-2.5 text-xs font-medium text-slate-300 select-none">
                                    <input
                                        type="checkbox"
                                        checked={data.remember}
                                        onChange={(e) => setData('remember', e.target.checked)}
                                        className="h-4 w-4 rounded border-white/20 bg-[#040a17] text-sky-500 focus:ring-sky-500 focus:ring-offset-0"
                                    />
                                    <span>Mantener sesión iniciada</span>
                                </label>

                                <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-400/90">
                                    <ShieldCheck className="h-3.5 w-3.5" />
                                    Sesión cifrada
                                </span>
                            </div>

                            {/* Aceternity Shimmer CTA Button */}
                            <button
                                type="submit"
                                disabled={processing}
                                className="group/btn relative inline-flex w-full cursor-pointer items-center justify-center gap-2 overflow-hidden rounded-xl border border-sky-400/35 bg-gradient-to-r from-[#113178] via-[#1750b5] to-[#0284c7] px-5 py-3.5 text-sm font-bold text-white shadow-[0_12px_32px_-8px_rgba(14,165,233,0.45)] transition-all duration-200 hover:-translate-y-0.5 hover:border-amber-300/45 hover:shadow-[0_16px_40px_-8px_rgba(14,165,233,0.6)] active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {/* Shimmer Light Sweep */}
                                <span
                                    aria-hidden="true"
                                    className="animate-auth-shimmer pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/25 to-transparent skew-x-[-20deg]"
                                />
                                {/* Subtle top highlight */}
                                <span
                                    aria-hidden="true"
                                    className="pointer-events-none absolute inset-x-6 top-0 h-px bg-gradient-to-r from-transparent via-amber-200/70 to-transparent"
                                />

                                <span className="relative z-10 inline-flex items-center gap-2">
                                    {processing ? (
                                        <>
                                            <Loader2 className="h-4 w-4 animate-spin" />
                                            <span>Verificando credenciales...</span>
                                        </>
                                    ) : (
                                        <>
                                            <span>Ingresar al Sistema</span>
                                            <ArrowRight className="h-4 w-4 transition-transform group-hover/btn:translate-x-1" />
                                        </>
                                    )}
                                </span>
                            </button>
                        </form>

                        {/* Institutional Security Footer inside Card */}
                        <div className="mt-7 flex items-center justify-between border-t border-white/[0.08] pt-4 text-[11px] text-slate-400">
                            <span className="inline-flex items-center gap-1.5">
                                <span className="h-1.5 w-1.5 rounded-full bg-amber-400" />
                                Auditoría activa
                            </span>
                            <span className="font-mono text-[10px] tracking-wider text-slate-500">
                                EPTAM · BOLIVIA
                            </span>
                        </div>
                    </SpotlightCard>
                </div>
            </main>

            {/* Minimal Bottom Institutional Copyright */}
            <footer className="relative z-20 px-5 pb-5 text-center text-[11px] font-medium text-slate-500">
                &copy; {new Date().getFullYear()} TAMep · Transporte Aéreo Militar · Empresa Pública
            </footer>
        </div>
    );
}
