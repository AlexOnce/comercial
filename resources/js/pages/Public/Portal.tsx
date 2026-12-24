import { useState, type ReactNode } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Banknote,
    Briefcase,
    ChevronLeft,
    ChevronRight,
    Clock,
    FileSpreadsheet,
    Flame,
    Gauge,
    LayoutDashboard,
    LogIn,
    Monitor,
    Moon,
    Package,
    Plane,
    RotateCcw,
    Search,
    Sun,
    TrendingDown,
    TrendingUp,
    Users,
    Wrench,
} from 'lucide-react';
import type { SharedPageProps } from '@/types';
import { useTheme } from '@/hooks/useTheme';
import { Card, KpiCard } from '@/components/ui/Card';
import { cn, formatBs, formatNumber, formatPct } from '@/lib/format';

interface RegionalStat {
    id: number;
    name: string;
    code: string | null;
    bob: number;
    usd: number;
}

interface VueloPublicRow {
    id: number;
    fecha_fmt: string;
    numero_vuelo: string;
    tipo_vuelo: string;
    ruta_label: string;
    total_pax: number | null;
    ingreso_total: number;
    costo_combustible: number;
    rentabilidad: number;
}

interface PortalProps {
    filters: {
        search: string;
        route: string;
        dateFrom: string;
        dateTo: string;
    };
    availableRoutes: { id: number; label: string }[];
    lastUpdates: {
        vuelo: string;
        carga: string;
        charter: string;
        sat: string;
    };
    stats: {
        totalFlights: number;
        vuelosComerciales: number;
        vuelosEspeciales: number;
        totalPax: number;
        paxComercial: number;
        paxEspecial: number;
        avgOccupancy: number;
        totalCargoWeight: number;
        totalCargoIncome: number;
        passengerIncome: number;
        totalIncome: number;
        totalFuelLitros: number;
        totalFuelCosto: number;
        totalServices: number;
        netProfit: number;
        profitMargin: number;
        totalCharterFlights: number;
        totalCharterPax: number;
        totalCharterIncome: number;
        totalCharterFuel: number;
        netProfitCharter: number;
        charterMargin: number;
        totalSatBob: number;
        totalSatUsd: number;
    };
    regionalsStats: RegionalStat[];
    vuelos: {
        data: VueloPublicRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
}

function SectionHeading({
    title,
    icon,
    iconTone,
    lastUpdate,
}: {
    title: string;
    icon: ReactNode;
    iconTone: string;
    lastUpdate: string;
}) {
    return (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5 dark:border-slate-800">
            <div className="flex items-center gap-2.5">
                <span className={cn('flex h-8 w-8 items-center justify-center rounded-xl', iconTone)}>{icon}</span>
                <h2 className="text-base font-extrabold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                    {title}
                </h2>
            </div>
            <span className="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-semibold text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
                <Clock className="h-3.5 w-3.5 text-slate-400" />
                Datos hasta: {lastUpdate}
            </span>
        </div>
    );
}

export default function PublicPortal({
    filters,
    availableRoutes,
    lastUpdates,
    stats,
    regionalsStats,
    vuelos,
}: PortalProps) {
    const { props } = usePage<SharedPageProps>();
    const { auth, assets } = props;
    const { mode, setMode, isDark } = useTheme();

    const [searchInput, setSearchInput] = useState(filters.search);

    const applyFilter = (patch: Partial<PortalProps['filters']> & { page?: number }) => {
        const merged = { ...filters, ...patch };
        const params: Record<string, string | number> = {};
        if (merged.search) params.search = merged.search;
        if (merged.route) params.route = merged.route;
        if (merged.dateFrom) params.dateFrom = merged.dateFrom;
        if (merged.dateTo) params.dateTo = merged.dateTo;
        if (patch.page && patch.page > 1) params.page = patch.page;

        router.get('/', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        setSearchInput('');
        router.get('/', {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    const hasActiveFilters = Boolean(filters.search || filters.route || filters.dateFrom || filters.dateTo);
    const occBarColor =
        stats.avgOccupancy >= 70 ? 'bg-emerald-500' : stats.avgOccupancy >= 50 ? 'bg-amber-500' : 'bg-rose-500';
    const avgBsPerKg = stats.totalCargoWeight > 0 ? stats.totalCargoIncome / stats.totalCargoWeight : 0;

    return (
        <div className="flex min-h-screen flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title="Portal Comercial TAMep · Registro de Vuelos" />

            {/* Sticky Public Navbar */}
            <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-md dark:border-slate-800/80 dark:bg-slate-900/85">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <Link href="/" className="flex items-center gap-3 overflow-hidden">
                        <img
                            src={isDark ? assets.logoDark : assets.logoLight}
                            alt="Logo TAMep"
                            className="h-8 w-auto shrink-0 object-contain"
                        />
                        <div className="min-w-0 leading-tight">
                            <span className="block truncate text-sm font-extrabold tracking-tight text-slate-900 sm:text-base dark:text-white">
                                Portal Comercial TAMep
                            </span>
                            <span className="hidden text-[11px] font-medium text-sky-600 sm:block dark:text-sky-400">
                                Consulta Pública de Operaciones
                            </span>
                        </div>
                    </Link>

                    <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                        {/* Theme Switcher */}
                        <div className="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 dark:border-slate-700 dark:bg-slate-800/80">
                            <button
                                type="button"
                                onClick={() => setMode('light')}
                                title="Modo claro"
                                className={cn(
                                    'rounded-lg p-1.5 transition-colors',
                                    mode === 'light'
                                        ? 'bg-white text-amber-500 shadow-xs dark:bg-slate-700'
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
                                        ? 'bg-slate-900 text-sky-400 shadow-xs'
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
                                        ? 'bg-white text-sky-600 shadow-xs dark:bg-slate-700 dark:text-sky-400'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                )}
                            >
                                <Monitor className="h-3.5 w-3.5" />
                            </button>
                        </div>

                        {auth.user ? (
                            <Link
                                href="/app"
                                className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-sky-700"
                            >
                                <LayoutDashboard className="h-3.5 w-3.5" />
                                <span>Panel Ejecutivo</span>
                            </Link>
                        ) : (
                            <Link
                                href="/login"
                                className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-sky-700"
                            >
                                <LogIn className="h-3.5 w-3.5" />
                                <span>Iniciar Sesión</span>
                            </Link>
                        )}
                    </div>
                </div>
            </header>

            {/* Main Content */}
            <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
                {/* Page Header */}
                <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
                            Registro de Vuelos
                        </h1>
                        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            Resumen operativo consolidado de vuelos comerciales, chárter, carga y servicios SAT.
                        </p>
                    </div>
                    {hasActiveFilters && (
                        <button
                            type="button"
                            onClick={clearFilters}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-100 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300"
                        >
                            <RotateCcw className="h-3.5 w-3.5" />
                            Filtros activos · Ver todo
                        </button>
                    )}
                </div>

                {/* KPI Sections */}
                <div className="mb-10 space-y-9">
                    {/* 1. Vuelos Comerciales (Volumen) */}
                    <section>
                        <SectionHeading
                            title="Vuelos Comerciales"
                            icon={<Plane className="h-4 w-4" />}
                            iconTone="bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400"
                            lastUpdate={lastUpdates.vuelo}
                        />
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            <KpiCard
                                label="Vuelos Operados"
                                value={formatNumber(stats.totalFlights)}
                                subtext={`Comercial: ${formatNumber(stats.vuelosComerciales)} · Especiales: ${formatNumber(stats.vuelosEspeciales)}`}
                                tone="sky"
                                icon={<Plane className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Pasajeros Transportados"
                                value={`${formatNumber(stats.totalPax)} PAX`}
                                subtext={`Comercial: ${formatNumber(stats.paxComercial)} · Especiales: ${formatNumber(stats.paxEspecial)}`}
                                tone="indigo"
                                icon={<Users className="h-4 w-4" />}
                            />
                            <div className="flex h-full flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/90">
                                <div>
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Factor Ocupacional Promedio
                                        </p>
                                        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                                            <Gauge className="h-4 w-4" />
                                        </div>
                                    </div>
                                    <p className="mt-2.5 text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white">
                                        {formatPct(stats.avgOccupancy)}
                                    </p>
                                </div>
                                <div className="mt-3 border-t border-slate-100 pt-2.5 dark:border-slate-800/80">
                                    <div className="flex items-center gap-2.5">
                                        <div className="h-2 flex-1 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                                            <div
                                                className={cn('h-full rounded-full transition-all', occBarColor)}
                                                style={{ width: `${Math.min(100, Math.max(0, stats.avgOccupancy))}%` }}
                                            />
                                        </div>
                                        <span className="shrink-0 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                            Comercial
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {/* 2. Vuelos Comerciales (Finanzas) */}
                    <section>
                        <SectionHeading
                            title="Vuelos Comerciales (Ingresos, Combustible y Rentabilidad)"
                            icon={<Banknote className="h-4 w-4" />}
                            iconTone="bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400"
                            lastUpdate={lastUpdates.vuelo}
                        />
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            <KpiCard
                                label="Ingresos Totales"
                                value={formatBs(stats.totalIncome)}
                                subtext={`Pasajes: ${formatBs(stats.passengerIncome)} · Carga: ${formatBs(stats.totalCargoIncome)}`}
                                tone="emerald"
                                icon={<Banknote className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Consumo de Combustible"
                                value={formatBs(stats.totalFuelCosto)}
                                subtext={`Cantidad total: ${formatNumber(stats.totalFuelLitros, 2)} Lts`}
                                tone="amber"
                                icon={<Flame className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Rentabilidad Comercial"
                                value={formatBs(stats.netProfit)}
                                subtext={`Margen comercial general: ${formatPct(stats.profitMargin)} (desc. Comb. y SAT)`}
                                badge={formatPct(stats.profitMargin)}
                                tone={stats.netProfit >= 0 ? 'emerald' : 'rose'}
                                icon={
                                    stats.netProfit >= 0 ? (
                                        <TrendingUp className="h-4 w-4" />
                                    ) : (
                                        <TrendingDown className="h-4 w-4" />
                                    )
                                }
                            />
                        </div>
                    </section>

                    {/* 3. Vuelos Chárter */}
                    <section>
                        <SectionHeading
                            title="Vuelos Chárter"
                            icon={<Briefcase className="h-4 w-4" />}
                            iconTone="bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400"
                            lastUpdate={lastUpdates.charter}
                        />
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            <KpiCard
                                label="Ingresos Chárter"
                                value={formatBs(stats.totalCharterIncome)}
                                subtext={`Vuelos operados: ${formatNumber(stats.totalCharterFlights)}`}
                                tone="emerald"
                                icon={<Banknote className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Combustible Chárter"
                                value={formatBs(stats.totalCharterFuel)}
                                subtext="Costo total de combustible en vuelos chárter"
                                tone="amber"
                                icon={<Flame className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Rentabilidad Chárter"
                                value={formatBs(stats.netProfitCharter)}
                                subtext={`Margen de rentabilidad: ${formatPct(stats.charterMargin)}`}
                                badge={formatPct(stats.charterMargin)}
                                tone={stats.netProfitCharter >= 0 ? 'emerald' : 'rose'}
                                icon={
                                    stats.netProfitCharter >= 0 ? (
                                        <TrendingUp className="h-4 w-4" />
                                    ) : (
                                        <TrendingDown className="h-4 w-4" />
                                    )
                                }
                            />
                        </div>
                    </section>

                    {/* 4. Carga Transportada */}
                    <section>
                        <SectionHeading
                            title="Carga Transportada"
                            icon={<Package className="h-4 w-4" />}
                            iconTone="bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                            lastUpdate={lastUpdates.carga}
                        />
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            <KpiCard
                                label="Ingresos por Carga"
                                value={formatBs(stats.totalCargoIncome)}
                                subtext={`Peso total: ${formatNumber(stats.totalCargoWeight, 2)} Kg`}
                                tone="emerald"
                                icon={<Package className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Peso Total Transportado"
                                value={`${formatNumber(stats.totalCargoWeight, 2)} Kg`}
                                subtext={`Tarifa promedio: ${formatBs(avgBsPerKg)} / Kg`}
                                tone="slate"
                                icon={<Package className="h-4 w-4" />}
                            />
                        </div>
                    </section>

                    {/* 5. Servicios SAT por Regionales */}
                    <section>
                        <SectionHeading
                            title="Servicios de Asistencia en Tierra (SAT) por Regionales"
                            icon={<Wrench className="h-4 w-4" />}
                            iconTone="bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400"
                            lastUpdate={lastUpdates.sat}
                        />
                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {regionalsStats.map((reg) => (
                                <KpiCard
                                    key={reg.id}
                                    label={`SAT: ${reg.name}`}
                                    value={formatBs(reg.bob)}
                                    subtext={`Equivalente: $ ${formatNumber(reg.usd, 2)} USD`}
                                    badge={reg.code ?? undefined}
                                    tone="rose"
                                    icon={<Wrench className="h-4 w-4" />}
                                />
                            ))}

                            <div className="flex h-full flex-col justify-between rounded-2xl border-2 border-slate-300 bg-slate-100/90 p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800/80">
                                <div>
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="text-[11px] font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                            TOTAL SAT CONSOLIDADO
                                        </p>
                                        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                            <FileSpreadsheet className="h-4 w-4" />
                                        </div>
                                    </div>
                                    <p className="mt-2.5 text-xl font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white">
                                        {formatBs(stats.totalSatBob)}
                                    </p>
                                </div>
                                <p className="mt-3 border-t border-slate-200 pt-2 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                    Equivalente: <strong>$ {formatNumber(stats.totalSatUsd, 2)} USD</strong>
                                </p>
                            </div>
                        </div>
                    </section>
                </div>

                {/* Filters Card */}
                <Card className="mb-6 p-5">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label className="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Nro. Vuelo
                            </label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={searchInput}
                                    onChange={(e) => setSearchInput(e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && applyFilter({ search: searchInput, page: 1 })}
                                    onBlur={() => searchInput !== filters.search && applyFilter({ search: searchInput, page: 1 })}
                                    placeholder="Ej: 101"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-3 pl-9 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Ruta
                            </label>
                            <select
                                value={filters.route}
                                onChange={(e) => applyFilter({ route: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value="">Todas las Rutas</option>
                                {availableRoutes.map((r) => (
                                    <option key={r.id} value={String(r.id)}>
                                        {r.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Desde Fecha
                            </label>
                            <input
                                type="date"
                                value={filters.dateFrom}
                                onChange={(e) => applyFilter({ dateFrom: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>

                        <div>
                            <label className="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Hasta Fecha
                            </label>
                            <input
                                type="date"
                                value={filters.dateTo}
                                onChange={(e) => applyFilter({ dateTo: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    </div>

                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <span className="text-xs text-slate-500 dark:text-slate-400">
                            Mostrando <strong className="text-slate-800 dark:text-slate-200">{vuelos.from}–{vuelos.to}</strong> de{' '}
                            <strong className="text-slate-800 dark:text-slate-200">{formatNumber(vuelos.total)}</strong> vuelos
                        </span>
                        <button
                            type="button"
                            onClick={clearFilters}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        >
                            <RotateCcw className="h-3.5 w-3.5" />
                            Limpiar Filtros
                        </button>
                    </div>
                </Card>

                {/* Flights Table */}
                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-5 py-3.5">Fecha</th>
                                    <th className="whitespace-nowrap px-4 py-3.5">Nro Vuelo</th>
                                    <th className="whitespace-nowrap px-4 py-3.5">Ruta</th>
                                    <th className="whitespace-nowrap px-4 py-3.5 text-center">PAX</th>
                                    <th className="whitespace-nowrap px-4 py-3.5 text-right">Ingresos PAX (Bs)</th>
                                    <th className="whitespace-nowrap px-4 py-3.5 text-right">Combustible (Bs)</th>
                                    <th className="whitespace-nowrap border-l border-slate-200 bg-slate-100/70 px-5 py-3.5 text-right text-slate-800 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                        Rentabilidad (Bs)
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/80">
                                {vuelos.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-6 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                            No se encontraron vuelos con los filtros aplicados.
                                        </td>
                                    </tr>
                                ) : (
                                    vuelos.data.map((v) => (
                                        <tr
                                            key={v.id}
                                            className="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-800/40"
                                        >
                                            <td className="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-medium text-slate-700 dark:text-slate-200">
                                                {v.fecha_fmt}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3.5">
                                                <span className="inline-flex rounded-full bg-sky-100 px-2.5 py-0.5 font-mono text-xs font-extrabold text-sky-800 dark:bg-sky-950/70 dark:text-sky-300">
                                                    {v.numero_vuelo}
                                                </span>
                                                {v.tipo_vuelo === 'charter' && (
                                                    <span className="ml-1.5 rounded-md bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                        Chárter
                                                    </span>
                                                )}
                                                {v.tipo_vuelo === 'especial' && (
                                                    <span className="ml-1.5 rounded-md bg-violet-50 px-1.5 py-0.5 text-[10px] font-bold text-violet-700 dark:bg-violet-950/60 dark:text-violet-300">
                                                        Especial
                                                    </span>
                                                )}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-900 dark:text-slate-100">
                                                {v.ruta_label}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3.5 text-center font-bold text-amber-600 dark:text-amber-400">
                                                {v.total_pax === null ? '—' : formatNumber(v.total_pax)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3.5 text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                                {formatNumber(v.ingreso_total, 2)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3.5 text-right font-mono text-rose-600 dark:text-rose-400">
                                                {formatNumber(v.costo_combustible, 2)}
                                            </td>
                                            <td
                                                className={cn(
                                                    'whitespace-nowrap border-l border-slate-100 bg-slate-50/70 px-5 py-3.5 text-right font-extrabold dark:border-slate-800 dark:bg-slate-800/30',
                                                    v.rentabilidad >= 0
                                                        ? 'text-emerald-600 dark:text-emerald-400'
                                                        : 'text-rose-600 dark:text-rose-400',
                                                )}
                                            >
                                                {v.rentabilidad >= 0 ? '+' : ''}
                                                {formatNumber(v.rentabilidad, 2)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {vuelos.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3.5 text-xs dark:border-slate-800">
                            <span className="text-slate-500 dark:text-slate-400">
                                Página <strong className="text-slate-800 dark:text-white">{vuelos.current_page}</strong> de{' '}
                                <strong className="text-slate-800 dark:text-white">{vuelos.last_page}</strong>
                            </span>
                            <div className="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    disabled={vuelos.current_page <= 1}
                                    onClick={() => applyFilter({ page: vuelos.current_page - 1 })}
                                    className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    <ChevronLeft className="h-3.5 w-3.5" />
                                    Anterior
                                </button>
                                <button
                                    type="button"
                                    disabled={vuelos.current_page >= vuelos.last_page}
                                    onClick={() => applyFilter({ page: vuelos.current_page + 1 })}
                                    className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Siguiente
                                    <ChevronRight className="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    )}
                </Card>
            </main>

            {/* Footer */}
            <footer className="mt-auto border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div className="mx-auto max-w-7xl px-4 py-5 text-center text-xs text-slate-500 sm:px-6 lg:px-8 dark:text-slate-400">
                    &copy; {new Date().getFullYear()} TAMep · Sistema Comercial y de Operaciones. Todos los derechos reservados.
                </div>
            </footer>
        </div>
    );
}
