import { useState, type FormEvent } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Eye, EyeOff, Lock, LogIn, Mail } from 'lucide-react';
import type { SharedPageProps } from '@/types';

interface LoginPageProps {
    loginBackground: string;
}

export default function AuthLogin({ loginBackground }: LoginPageProps) {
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
        <div className="grid min-h-screen w-full grid-cols-1 overflow-hidden bg-[#0b0f19] text-white lg:grid-cols-[1fr_1.22fr]">
            <Head title="Iniciar Sesión · TAMep Comercial" />

            {/* Left Side: Glassmorphic Login Form */}
            <div className="relative flex items-center justify-center overflow-hidden px-5 py-10 sm:px-8">
                {/* Ambient background on mobile + radial glows */}
                <div
                    className="pointer-events-none absolute inset-0 bg-cover bg-center opacity-20 lg:hidden"
                    style={{ backgroundImage: `url('${loginBackground}')` }}
                />
                <div className="pointer-events-none absolute -top-28 -left-28 h-80 w-80 rounded-full bg-sky-500/15 blur-3xl" />
                <div className="pointer-events-none absolute -right-32 -bottom-32 h-96 w-96 rounded-full bg-indigo-600/15 blur-3xl" />

                <div className="relative z-10 w-full max-w-[430px] rounded-3xl border border-white/10 bg-[#161e31]/80 p-8 shadow-2xl backdrop-blur-xl transition-all hover:border-sky-400/25 sm:p-10">
                    {/* Brand Logo (always light-on-dark logo on dark login canvas) */}
                    <div className="mb-7 text-center">
                        <img
                            src={assets.logoDark}
                            alt="Logo TAMep"
                            className="mx-auto mb-5 h-12 w-auto object-contain drop-shadow-[0_0_14px_rgba(59,130,246,0.35)]"
                        />
                        <h1 className="text-2xl font-extrabold tracking-tight text-white">Iniciar sesión</h1>
                        <p className="mt-1.5 text-sm text-slate-400">
                            Accede al Panel Ejecutivo Comercial TAMep
                        </p>
                    </div>

                    {flash?.info && (
                        <div className="mb-5 rounded-xl border border-sky-500/30 bg-sky-500/10 px-3.5 py-2.5 text-xs font-semibold text-sky-200">
                            {flash.info}
                        </div>
                    )}

                    {flash?.error && (
                        <div className="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs font-semibold text-rose-200">
                            {flash.error}
                        </div>
                    )}

                    <form onSubmit={handleSubmit} className="space-y-5">
                        <div>
                            <label htmlFor="email" className="mb-1.5 block text-xs font-semibold text-slate-200">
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
                                    placeholder="usuario@tamep.bo"
                                    className="w-full rounded-xl border border-white/12 bg-[#0b0f19]/75 py-3 pr-4 pl-10 text-sm text-white placeholder-slate-500 shadow-inner transition-all focus:border-sky-500 focus:bg-[#0b0f19]/95 focus:ring-3 focus:ring-sky-500/25 focus:outline-none"
                                />
                            </div>
                            {errors.email && (
                                <p className="mt-1.5 text-xs font-medium text-rose-400">{errors.email}</p>
                            )}
                        </div>

                        <div>
                            <label htmlFor="password" className="mb-1.5 block text-xs font-semibold text-slate-200">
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
                                    placeholder="••••••••"
                                    className="w-full rounded-xl border border-white/12 bg-[#0b0f19]/75 py-3 pr-11 pl-10 text-sm text-white placeholder-slate-500 shadow-inner transition-all focus:border-sky-500 focus:bg-[#0b0f19]/95 focus:ring-3 focus:ring-sky-500/25 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((v) => !v)}
                                    tabIndex={-1}
                                    aria-label={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                                    className="absolute top-1/2 right-3 -translate-y-1/2 rounded-lg p-1 text-slate-400 transition-colors hover:text-white"
                                >
                                    {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                                </button>
                            </div>
                            {errors.password && (
                                <p className="mt-1.5 text-xs font-medium text-rose-400">{errors.password}</p>
                            )}
                        </div>

                        <label className="flex cursor-pointer items-center gap-2.5 text-xs font-medium text-slate-300 select-none">
                            <input
                                type="checkbox"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                                className="h-4 w-4 rounded border-white/20 bg-[#0b0f19]/70 text-sky-500 focus:ring-sky-500"
                            />
                            <span>Mantener sesión iniciada</span>
                        </label>

                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-blue-700 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/30 transition-all hover:-translate-y-0.5 hover:from-sky-400 hover:to-indigo-600 hover:shadow-indigo-600/35 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <LogIn className="h-4 w-4" />
                            <span>{processing ? 'Ingresando...' : 'Ingresar al Sistema'}</span>
                        </button>
                    </form>

                    <div className="mt-7 border-t border-white/10 pt-6 text-center">
                        <Link
                            href="/"
                            className="group inline-flex items-center gap-2 text-xs font-semibold text-sky-400 transition-colors hover:text-sky-300"
                        >
                            <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-1" />
                            <span>Volver al Portal Público</span>
                        </Link>
                    </div>
                </div>
            </div>

            {/* Right Side: Hero Image & Executive Branding */}
            <div
                className="relative hidden flex-col justify-end border-l border-white/5 bg-cover bg-center p-14 lg:flex xl:p-18"
                style={{ backgroundImage: `url('${loginBackground}')` }}
            >
                <div className="absolute inset-0 bg-gradient-to-br from-[#0b0f19]/75 via-[#0b0f19]/25 to-[#0b0f19]/90" />
                <div className="relative z-10 max-w-xl">
                    <p className="text-xs font-bold tracking-[0.2em] text-sky-300 uppercase">
                        Sistema Comercial y de Operaciones
                    </p>
                    <div className="my-5 h-1 w-16 rounded-full bg-gradient-to-r from-sky-400 to-indigo-500" />
                    <p className="text-lg leading-relaxed font-light text-slate-100">
                        Plataforma administrativa integral para la gestión comercial, control de vuelos, pasajeros,
                        combustible, carga, servicios SAT, arrendamientos y matriz tarifaria.
                    </p>
                </div>
            </div>
        </div>
    );
}
