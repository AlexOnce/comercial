import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Area,
    AreaChart,
    Bar,
    BarChart,
    CartesianGrid,
    ComposedChart,
    Legend,
    Line,
    ReferenceLine,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    Banknote,
    Briefcase,
    Building2,
    Calendar,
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
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { ChartTooltip } from '@/components/charts/ChartTooltip';
import { cn, formatBs, formatNumber, formatPct } from '@/lib/format';

interface RegionalStat {
    id: number;
    name: string;
    code: string | null;
    bob: number;
    usd: number;
}

interface ArrAirportStat {
    id: number;
    codigo: string;
    nombre: string;
    pagado: number;
    pendiente: number;
    total: number;
}

interface MonthlyFinancePoint {
    mes: number;
    label: string;
    ingresos_pasajes: number;
    ingresos_carga: number;
    ingresos_charter: number;
    ingresos_total: number;
    egreso_combustible: number;
    egreso_sat: number;
    egresos_total: number;
    utilidad: number;
}

interface MonthlyOccupancyPoint {
    mes: number;
    label: string;
    vuelos_fisicos: number;
    asientos_ocupados: number;
    capacidad: number;
    ocupacion_pct: number;
}

interface SatBlockPoint {
    mes: number;
    label: string;
    plataforma: number;
    ruta: number;
    carga: number;
    total: number;
}

interface ArrMonthlyPoint {
    mes: number;
    label: string;
    pagado: number;
    pendiente: number;
    total: number;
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
        anio: string;
        search: string;
        route: string;
        dateFrom: string;
        dateTo: string;
        availableYears: number[];
        chartYear: number;
    };
    availableRoutes: { id: number; label: string }[];
    lastUpdates: {
        vuelo: string;
        carga: string;
        charter: string;
        sat: string;
        arrendamientos: string;
    };
    stats: {
        totalFlights: number;
        vuelosComerciales: number;
        vuelosEspeciales: number;
        totalPax: number;
        paxComercial: number;
        paxEspecial: number;
        avgOccupancy: number;
        yieldPerPax: number;
        totalCargoWeight: number;
        totalCargoIncome: number;
        passengerIncome: number;
        totalIncome: number;
        totalFuelLitros: number;
        totalFuelCosto: number;
        totalServices: number;
        netProfit: number;
        profitMargin: number;
        totalCharterContracts: number;
        totalCharterFlights: number;
        totalCharterPax: number;
        totalCharterIncome: number;
        totalCharterFuel: number;
        netProfitCharter: number;
        charterMargin: number;
        totalSatBob: number;
        totalSatUsd: number;
        globalIncome: number;
        globalFuel: number;
        globalExpenses: number;
        globalBalance: number;
        globalMargin: number;
    };
    regionalsStats: RegionalStat[];
    arrendamientos: {
        anio: number;
        total_bs: number;
        pagado_bs: number;
        pendiente_bs: number;
        aeropuertos: ArrAirportStat[];
    };
    charts: {
        monthlyFinance: MonthlyFinancePoint[];
        monthlyOccupancy: MonthlyOccupancyPoint[];
        satMonthlyBlocks: SatBlockPoint[];
        arrendamientosMonthly: ArrMonthlyPoint[];
    };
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
    subtitle,
    icon,
    iconTone,
    lastUpdate,
}: {
    title: string;
    subtitle?: string;
    icon: ReactNode;
    iconTone: string;
    lastUpdate: string;
}) {
    return (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5 dark:border-slate-800">
            <div className="flex items-center gap-2.5">
                <span className={cn('flex h-8 w-8 shrink-0 items-center justify-center rounded-xl', iconTone)}>
                    {icon}
                </span>
                <div>
                    <h2 className="text-base font-extrabold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                        {title}
                    </h2>
                    {subtitle && <p className="text-xs text-slate-500 dark:text-slate-400">{subtitle}</p>}
                </div>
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
    arrendamientos,
    charts,
    vuelos,
}: PortalProps) {
    const { props } = usePage<SharedPageProps>();
    const { auth, assets } = props;
    const { mode, setMode, isDark } = useTheme();

    const [searchInput, setSearchInput] = useState(filters.search);
    const [routeInput, setRouteInput] = useState(filters.route);
    const [dateFromInput, setDateFromInput] = useState(filters.dateFrom);
    const [dateToInput, setDateToInput] = useState(filters.dateTo);
    const [financeMode, setFinanceMode] = useState<'resumen' | 'desglose'>('resumen');
    const [arrChartMode, setArrChartMode] = useState<'aeropuerto' | 'mensual'>('aeropuerto');

    useEffect(() => {
        setSearchInput(filters.search);
        setRouteInput(filters.route);
        setDateFromInput(filters.dateFrom);
        setDateToInput(filters.dateTo);
    }, [filters.search, filters.route, filters.dateFrom, filters.dateTo]);

    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const applyFilter = (
        patch: Partial<Pick<PortalProps['filters'], 'anio' | 'search' | 'route' | 'dateFrom' | 'dateTo'>> & {
            page?: number;
        },
    ) => {
        const merged = { ...filters, ...patch };
        const params: Record<string, string | number> = {};
        if (merged.anio && merged.anio !== 'todos') params.anio = merged.anio;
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

    const handleSearchSubmit = (e: FormEvent) => {
        e.preventDefault();
        const hasCustomDates = Boolean(dateFromInput || dateToInput);
        applyFilter({
            search: searchInput.trim(),
            route: routeInput,
            dateFrom: dateFromInput,
            dateTo: dateToInput,
            anio: hasCustomDates ? 'todos' : filters.anio,
            page: 1,
        });
    };

    const clearFilters = () => {
        setSearchInput('');
        setRouteInput('');
        setDateFromInput('');
        setDateToInput('');
        router.get('/', {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    const hasPendingDraftChanges =
        searchInput.trim() !== filters.search ||
        routeInput !== filters.route ||
        dateFromInput !== filters.dateFrom ||
        dateToInput !== filters.dateTo;

    const hasActiveFilters = Boolean(
        (filters.anio && filters.anio !== 'todos') ||
            filters.search ||
            filters.route ||
            filters.dateFrom ||
            filters.dateTo,
    );

    const occTone = stats.avgOccupancy >= 70 ? 'emerald' : stats.avgOccupancy >= 50 ? 'amber' : 'rose';
    const occBarColor =
        stats.avgOccupancy >= 70 ? 'bg-emerald-500' : stats.avgOccupancy >= 50 ? 'bg-amber-500' : 'bg-rose-500';
    const avgBsPerKg = stats.totalCargoWeight > 0 ? stats.totalCargoIncome / stats.totalCargoWeight : 0;
    const arrPagadoPct =
        arrendamientos.total_bs > 0 ? Math.round((arrendamientos.pagado_bs / arrendamientos.total_bs) * 1000) / 10 : 0;

    return (
        <div className="flex min-h-screen flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title="Portal Comercial TAMep · Transparencia y Operaciones" />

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
                                Monitor Público de Operaciones Aéreas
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

            {/* Executive Hero Banner */}
            <div className="border-b border-slate-200/80 bg-gradient-to-br from-slate-900 via-sky-950 to-slate-900 text-white dark:border-slate-800">
                <div className="mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <div className="inline-flex items-center gap-2 rounded-full border border-sky-400/30 bg-sky-500/15 px-3 py-1 text-[11px] font-bold tracking-wide text-sky-200">
                                <Plane className="h-3.5 w-3.5" />
                                TAMep · Reporte Consolidado en Tiempo Real
                            </div>
                            <h1 className="mt-2.5 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                                Operaciones Aéreas y Desempeño Comercial
                            </h1>
                            <p className="mt-1 max-w-2xl text-xs text-slate-300 sm:text-sm">
                                Consulta pública de vuelos comerciales, chárter, carga aérea, servicios aeroportuarios SAT y arrendamientos NAABOL.
                            </p>
                        </div>

                        {/* Quick Period Pills */}
                        <div className="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                onClick={() => applyFilter({ anio: 'todos', dateFrom: '', dateTo: '', page: 1 })}
                                className={cn(
                                    'rounded-xl px-3 py-1.5 text-xs font-bold transition-all',
                                    filters.anio === 'todos' && !filters.dateFrom && !filters.dateTo
                                        ? 'bg-sky-500 text-white shadow-sm'
                                        : 'bg-white/10 text-slate-200 hover:bg-white/20',
                                )}
                            >
                                Histórico Completo
                            </button>
                            {filters.availableYears.map((y) => (
                                <button
                                    key={y}
                                    type="button"
                                    onClick={() => applyFilter({ anio: String(y), dateFrom: '', dateTo: '', page: 1 })}
                                    className={cn(
                                        'rounded-xl px-3 py-1.5 text-xs font-bold transition-all',
                                        filters.anio === String(y) && !filters.dateFrom && !filters.dateTo
                                            ? 'bg-sky-500 text-white shadow-sm'
                                            : 'bg-white/10 text-slate-200 hover:bg-white/20',
                                    )}
                                >
                                    Gestión {y}
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Date cuts strip */}
                    <div className="mt-5 flex flex-wrap items-center gap-2 text-[11px] text-slate-300">
                        <span className="inline-flex items-center gap-1 rounded-lg bg-white/10 px-2.5 py-1">
                            <Clock className="h-3 w-3 text-sky-300" />
                            Vuelos: <strong className="text-white">{lastUpdates.vuelo}</strong>
                        </span>
                        <span className="inline-flex items-center gap-1 rounded-lg bg-white/10 px-2.5 py-1">
                            Chárter: <strong className="text-white">{lastUpdates.charter}</strong>
                        </span>
                        <span className="inline-flex items-center gap-1 rounded-lg bg-white/10 px-2.5 py-1">
                            Carga: <strong className="text-white">{lastUpdates.carga}</strong>
                        </span>
                        <span className="inline-flex items-center gap-1 rounded-lg bg-white/10 px-2.5 py-1">
                            SAT: <strong className="text-white">{lastUpdates.sat}</strong>
                        </span>
                        <span className="inline-flex items-center gap-1 rounded-lg bg-white/10 px-2.5 py-1">
                            Arrendamientos: <strong className="text-white">{lastUpdates.arrendamientos}</strong>
                        </span>
                    </div>
                </div>
            </div>

            {/* Main Content */}
            <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-7 sm:px-6 lg:px-8">
                {/* Unified Top Filter Bar (explicit Buscar submit) */}
                <Card className="mb-6 p-4">
                    <form onSubmit={handleSearchSubmit} className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
                        <div className="lg:col-span-2">
                            <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Nro. Vuelo
                            </label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={searchInput}
                                    onChange={(e) => setSearchInput(e.target.value)}
                                    placeholder="Ej: 101"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-3 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div className="lg:col-span-3">
                            <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Ruta
                            </label>
                            <select
                                value={routeInput}
                                onChange={(e) => setRouteInput(e.target.value)}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value="">Todas las Rutas</option>
                                {availableRoutes.map((r) => (
                                    <option key={r.id} value={String(r.id)}>
                                        {r.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="lg:col-span-2">
                            <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Desde Fecha
                            </label>
                            <input
                                type="date"
                                value={dateFromInput}
                                onChange={(e) => setDateFromInput(e.target.value)}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-bold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>

                        <div className="lg:col-span-2">
                            <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Hasta Fecha
                            </label>
                            <input
                                type="date"
                                value={dateToInput}
                                onChange={(e) => setDateToInput(e.target.value)}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-bold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>

                        <div className="flex items-end gap-2 sm:col-span-2 lg:col-span-3">
                            <button
                                type="submit"
                                className={cn(
                                    'inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition-all hover:bg-sky-700',
                                    hasPendingDraftChanges && 'ring-2 ring-sky-400/60 ring-offset-1 dark:ring-offset-slate-900',
                                )}
                            >
                                <Search className="h-3.5 w-3.5" />
                                Buscar
                            </button>
                            <button
                                type="button"
                                disabled={!hasActiveFilters && !hasPendingDraftChanges}
                                onClick={clearFilters}
                                title="Limpiar todos los filtros"
                                className="inline-flex items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            >
                                <RotateCcw className="h-3.5 w-3.5" />
                                Limpiar
                            </button>
                        </div>
                    </form>
                </Card>

                {/* 1. HERO GLOBAL KPIs */}
                <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <KpiCard
                        label="Ingresos Globales"
                        value={formatBs(stats.globalIncome)}
                        subtext={`Pasajes ${formatBs(stats.passengerIncome, true)} · Carga ${formatBs(stats.totalCargoIncome, true)} · Chárter ${formatBs(stats.totalCharterIncome, true)}`}
                        tone="emerald"
                        icon={<Banknote className="h-4 w-4" />}
                    />
                    <KpiCard
                        label="Egresos Operativos"
                        value={formatBs(stats.globalExpenses)}
                        subtext={`Combustible ${formatBs(stats.globalFuel, true)} · SAT ${formatBs(stats.totalServices, true)}`}
                        tone="rose"
                        icon={<TrendingDown className="h-4 w-4" />}
                    />
                    <KpiCard
                        label="Balance Operativo"
                        value={formatBs(stats.globalBalance)}
                        subtext={`Margen global: ${formatPct(stats.globalMargin)} (sin arrendamientos)`}
                        badge={formatPct(stats.globalMargin)}
                        tone={stats.globalBalance >= 0 ? 'emerald' : 'rose'}
                        icon={
                            stats.globalBalance >= 0 ? (
                                <TrendingUp className="h-4 w-4" />
                            ) : (
                                <TrendingDown className="h-4 w-4" />
                            )
                        }
                    />
                    <div className="flex h-full flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/90">
                        <div>
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex flex-wrap items-center gap-1.5">
                                    <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        Factor Ocupacional
                                    </p>
                                    <span className="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        Meta 70%
                                    </span>
                                </div>
                                <div
                                    className={cn(
                                        'flex h-8 w-8 shrink-0 items-center justify-center rounded-xl',
                                        occTone === 'emerald'
                                            ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400'
                                            : occTone === 'amber'
                                              ? 'bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400'
                                              : 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400',
                                    )}
                                >
                                    <Gauge className="h-4 w-4" />
                                </div>
                            </div>
                            <p className="mt-2.5 text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white">
                                {formatPct(stats.avgOccupancy)}
                            </p>
                        </div>
                        <div className="mt-3 border-t border-slate-100 pt-2 dark:border-slate-800/80">
                            <div className="mb-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                                <div
                                    className={cn('h-full rounded-full transition-all', occBarColor)}
                                    style={{ width: `${Math.min(100, Math.max(0, stats.avgOccupancy))}%` }}
                                />
                            </div>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                {formatNumber(stats.totalPax)} PAX · {formatNumber(stats.totalFlights)} vuelos
                            </p>
                        </div>
                    </div>
                </section>

                {/* 2. INTERACTIVE RECHARTS: FINANZAS MENSUALES + OCUPACIÓN */}
                <section className="mb-8 grid grid-cols-1 gap-6 xl:grid-cols-12">
                    <Card className="xl:col-span-7">
                        <CardHeader
                            title={`Evolución Financiera Mensual · Gestión ${filters.chartYear}`}
                            subtitle="Ingresos totales vs. egresos operativos y utilidad mensual en Bolivianos"
                            icon={<TrendingUp className="h-4 w-4" />}
                            action={
                                <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                    <button
                                        type="button"
                                        onClick={() => setFinanceMode('resumen')}
                                        className={cn(
                                            'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                            financeMode === 'resumen'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                        )}
                                    >
                                        Resumen
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setFinanceMode('desglose')}
                                        className={cn(
                                            'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                            financeMode === 'desglose'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                        )}
                                    >
                                        Desglose
                                    </button>
                                </div>
                            }
                        />
                        <div className="h-[310px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <ComposedChart data={charts.monthlyFinance} margin={{ top: 10, right: 12, left: 4, bottom: 0 }}>
                                    <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                    <XAxis dataKey="label" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
                                    <YAxis
                                        tick={{ fill: axisStroke, fontSize: 11 }}
                                        axisLine={false}
                                        tickLine={false}
                                        tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                        width={62}
                                    />
                                    <Tooltip content={<ChartTooltip valueType="bs" />} />
                                    <Legend wrapperStyle={{ fontSize: '12px', paddingTop: '6px' }} />

                                    {financeMode === 'resumen' ? (
                                        <>
                                            <Bar dataKey="ingresos_total" name="Ingresos" fill="#10b981" radius={[6, 6, 0, 0]} maxBarSize={26} />
                                            <Bar dataKey="egresos_total" name="Egresos (Comb. + SAT)" fill="#f43f5e" radius={[6, 6, 0, 0]} maxBarSize={26} />
                                            <Line
                                                type="monotone"
                                                dataKey="utilidad"
                                                name="Balance Neto"
                                                stroke="#0284c7"
                                                strokeWidth={2.5}
                                                dot={{ r: 3.5, fill: '#0284c7' }}
                                                activeDot={{ r: 6 }}
                                            />
                                        </>
                                    ) : (
                                        <>
                                            <Bar dataKey="ingresos_pasajes" name="Pasajes" stackId="ing" fill="#0ea5e9" maxBarSize={24} />
                                            <Bar dataKey="ingresos_carga" name="Carga" stackId="ing" fill="#10b981" maxBarSize={24} />
                                            <Bar dataKey="ingresos_charter" name="Chárter" stackId="ing" fill="#6366f1" radius={[5, 5, 0, 0]} maxBarSize={24} />
                                            <Bar dataKey="egreso_combustible" name="Combustible" stackId="egr" fill="#f59e0b" maxBarSize={24} />
                                            <Bar dataKey="egreso_sat" name="Servicios SAT" stackId="egr" fill="#f43f5e" radius={[5, 5, 0, 0]} maxBarSize={24} />
                                        </>
                                    )}
                                </ComposedChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>

                    <Card className="xl:col-span-5">
                        <CardHeader
                            title={`Factor Ocupacional Mensual · ${filters.chartYear}`}
                            subtitle="Asientos ocupados sobre capacidad física (70 asientos/vuelo)"
                            icon={<Gauge className="h-4 w-4" />}
                        />
                        <div className="h-[310px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <AreaChart data={charts.monthlyOccupancy} margin={{ top: 10, right: 16, left: 0, bottom: 0 }}>
                                    <defs>
                                        <linearGradient id="pubOccGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="5%" stopColor="#0284c7" stopOpacity={0.35} />
                                            <stop offset="95%" stopColor="#0284c7" stopOpacity={0.02} />
                                        </linearGradient>
                                    </defs>
                                    <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                    <XAxis dataKey="label" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
                                    <YAxis
                                        domain={[0, 100]}
                                        tick={{ fill: axisStroke, fontSize: 11 }}
                                        axisLine={false}
                                        tickLine={false}
                                        tickFormatter={(v) => `${v}%`}
                                        width={40}
                                    />
                                    <Tooltip
                                        content={({ active, payload, label }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as MonthlyOccupancyPoint;
                                            return (
                                                <ChartTooltip
                                                    active={active}
                                                    payload={payload as never}
                                                    label={label}
                                                    valueType="pct"
                                                    extraLines={() => [
                                                        `Vuelos físicos: ${formatNumber(pt.vuelos_fisicos)}`,
                                                        `Asientos: ${formatNumber(pt.asientos_ocupados)} / ${formatNumber(pt.capacidad)}`,
                                                    ]}
                                                />
                                            );
                                        }}
                                    />
                                    <ReferenceLine
                                        y={70}
                                        stroke="#10b981"
                                        strokeDasharray="5 5"
                                        label={{
                                            value: 'Meta 70%',
                                            position: 'insideTopRight',
                                            fill: '#10b981',
                                            fontSize: 11,
                                            fontWeight: 700,
                                        }}
                                    />
                                    <Area
                                        type="monotone"
                                        dataKey="ocupacion_pct"
                                        name="Ocupación"
                                        stroke="#0284c7"
                                        strokeWidth={2.5}
                                        fill="url(#pubOccGrad)"
                                        dot={{ r: 3.5, fill: '#0284c7' }}
                                        activeDot={{ r: 6 }}
                                    />
                                </AreaChart>
                            </ResponsiveContainer>
                        </div>
                    </Card>
                </section>

                {/* 3. DETALLE POR UNIDADES DE NEGOCIO */}
                <div className="mb-9 space-y-9">
                    {/* A. Vuelos Comerciales (Volumen y Finanzas) */}
                    <section>
                        <SectionHeading
                            title="Vuelos Comerciales · Operación y Finanzas"
                            subtitle="Tráfico de pasajeros, ingresos de boletería + carga, combustible y margen comercial"
                            icon={<Plane className="h-4 w-4" />}
                            iconTone="bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400"
                            lastUpdate={lastUpdates.vuelo}
                        />
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                                subtext={`Comercial: ${formatNumber(stats.paxComercial)} · Yield: ${formatBs(stats.yieldPerPax)} / PAX`}
                                tone="indigo"
                                icon={<Users className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Ingresos Comerciales"
                                value={formatBs(stats.totalIncome)}
                                subtext={`Pasajes: ${formatBs(stats.passengerIncome)} · Carga: ${formatBs(stats.totalCargoIncome)}`}
                                tone="emerald"
                                icon={<Banknote className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Consumo de Combustible"
                                value={formatBs(stats.totalFuelCosto)}
                                subtext={`Volumen suministrado: ${formatNumber(stats.totalFuelLitros, 2)} Lts`}
                                tone="amber"
                                icon={<Flame className="h-4 w-4" />}
                            />
                            <KpiCard
                                label="Servicios SAT (Egreso)"
                                value={formatBs(stats.totalServices)}
                                subtext={`Equivalente: $ ${formatNumber(stats.totalSatUsd, 2)} USD en ${regionalsStats.length} regionales`}
                                tone="rose"
                                icon={<Wrench className="h-4 w-4" />}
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

                    {/* B. Vuelos Chárter y Carga */}
                    <div className="grid grid-cols-1 gap-8 lg:grid-cols-12">
                        <section className="lg:col-span-7">
                            <SectionHeading
                                title="Vuelos Chárter"
                                subtitle="Contratos chárter y balance operativo independiente"
                                icon={<Briefcase className="h-4 w-4" />}
                                iconTone="bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400"
                                lastUpdate={lastUpdates.charter}
                            />
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <KpiCard
                                    label="Ingresos Chárter"
                                    value={formatBs(stats.totalCharterIncome)}
                                    subtext={`${formatNumber(stats.totalCharterContracts)} contratos · ${formatNumber(stats.totalCharterFlights)} vuelos`}
                                    tone="emerald"
                                    icon={<Banknote className="h-4 w-4" />}
                                />
                                <KpiCard
                                    label="Combustible Chárter"
                                    value={formatBs(stats.totalCharterFuel)}
                                    subtext="Costo combustible vuelos chárter"
                                    tone="amber"
                                    icon={<Flame className="h-4 w-4" />}
                                />
                                <KpiCard
                                    label="Rentabilidad Chárter"
                                    value={formatBs(stats.netProfitCharter)}
                                    subtext={`Margen: ${formatPct(stats.charterMargin)}`}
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

                        <section className="lg:col-span-5">
                            <SectionHeading
                                title="Carga Transportada"
                                subtitle="Ingresos y volumen por tramos origen-destino"
                                icon={<Package className="h-4 w-4" />}
                                iconTone="bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400"
                                lastUpdate={lastUpdates.carga}
                            />
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <KpiCard
                                    label="Ingresos por Carga"
                                    value={formatBs(stats.totalCargoIncome)}
                                    subtext={`Tarifa prom.: ${formatBs(avgBsPerKg)} / Kg`}
                                    tone="emerald"
                                    icon={<Package className="h-4 w-4" />}
                                />
                                <KpiCard
                                    label="Peso Total"
                                    value={`${formatNumber(stats.totalCargoWeight, 2)} Kg`}
                                    subtext="Carga aérea transportada"
                                    tone="slate"
                                    icon={<Package className="h-4 w-4" />}
                                />
                            </div>
                        </section>
                    </div>

                    {/* C. Servicios SAT por Regionales + Gráfico NAABOL */}
                    <section>
                        <SectionHeading
                            title="Servicios de Asistencia en Tierra (SAT) por Regionales"
                            subtitle="Desglose por regional NAABOL y evolución mensual por bloque contable"
                            icon={<Wrench className="h-4 w-4" />}
                            iconTone="bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400"
                            lastUpdate={lastUpdates.sat}
                        />
                        <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:col-span-7">
                                {regionalsStats.map((reg) => {
                                    const share = stats.totalSatBob > 0 ? (reg.bob / stats.totalSatBob) * 100 : 0;
                                    return (
                                        <div
                                            key={reg.id}
                                            className="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/90"
                                        >
                                            <div>
                                                <div className="flex items-start justify-between gap-2">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                            SAT · {reg.name}
                                                        </span>
                                                        {reg.code && (
                                                            <span className="rounded-md bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                                                {reg.code}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <span className="text-[11px] font-extrabold text-rose-600 tabular-nums dark:text-rose-400">
                                                        {formatPct(share)}
                                                    </span>
                                                </div>
                                                <div className="mt-2 text-lg font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white">
                                                    {formatBs(reg.bob)}
                                                </div>
                                                <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                    <div
                                                        className="h-full rounded-full bg-rose-500"
                                                        style={{ width: `${Math.max(2, Math.min(100, share))}%` }}
                                                    />
                                                </div>
                                            </div>
                                            <p className="mt-2.5 text-xs text-slate-500 dark:text-slate-400">
                                                Equivalente: <strong className="text-slate-700 dark:text-slate-200">$ {formatNumber(reg.usd, 2)} USD</strong>
                                            </p>
                                        </div>
                                    );
                                })}

                                {/* Total Consolidado SAT */}
                                <div className="flex flex-col justify-between rounded-2xl border-2 border-slate-300 bg-slate-100/90 p-4 shadow-sm sm:col-span-2 dark:border-slate-700 dark:bg-slate-800/80">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p className="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                                TOTAL SAT CONSOLIDADO
                                            </p>
                                            <p className="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white">
                                                {formatBs(stats.totalSatBob)}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <span className="inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-xs dark:bg-slate-900 dark:text-slate-200">
                                                <FileSpreadsheet className="h-3.5 w-3.5 text-rose-500" />
                                                $ {formatNumber(stats.totalSatUsd, 2)} USD
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Gráfico SAT por bloque */}
                            <Card className="xl:col-span-5">
                                <CardHeader
                                    title={`SAT Mensual por Bloque · ${filters.chartYear}`}
                                    subtitle="Plataforma, Ruta Nacional e Inspección de Carga"
                                    icon={<Wrench className="h-4 w-4" />}
                                />
                                <div className="h-[315px] w-full p-4">
                                    <ResponsiveContainer width="100%" height="100%">
                                        <BarChart data={charts.satMonthlyBlocks} margin={{ top: 8, right: 12, left: 4, bottom: 0 }}>
                                            <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                            <XAxis dataKey="label" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
                                            <YAxis
                                                tick={{ fill: axisStroke, fontSize: 11 }}
                                                axisLine={false}
                                                tickLine={false}
                                                tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                                width={56}
                                            />
                                            <Tooltip content={<ChartTooltip valueType="bs" />} />
                                            <Legend wrapperStyle={{ fontSize: '11px' }} />
                                            <Bar dataKey="plataforma" name="Plataforma" stackId="sat" fill="#ef4444" maxBarSize={28} />
                                            <Bar dataKey="ruta" name="Ruta Nacional" stackId="sat" fill="#f59e0b" maxBarSize={28} />
                                            <Bar dataKey="carga" name="Inspección Carga" stackId="sat" fill="#0ea5e9" radius={[5, 5, 0, 0]} maxBarSize={28} />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </div>
                            </Card>
                        </div>
                    </section>

                    {/* D. ARRENDAMIENTOS NAABOL (SECCIÓN INDEPENDIENTE) */}
                    <section>
                        <SectionHeading
                            title={`Arrendamientos NAABOL · Gestión ${arrendamientos.anio} (Independiente)`}
                            subtitle={`Total: ${formatBs(arrendamientos.total_bs)} · Ejecutado/Pagado: ${formatBs(arrendamientos.pagado_bs)} (${formatPct(arrPagadoPct)}) · Pendiente: ${formatBs(arrendamientos.pendiente_bs)}`}
                            icon={<Building2 className="h-4 w-4" />}
                            iconTone="bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400"
                            lastUpdate={lastUpdates.arrendamientos}
                        />
                        <Card className="overflow-hidden">
                            {/* Tarjetas independientes por aeropuerto + Total */}
                            <div className="grid grid-cols-1 gap-3.5 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-slate-800">
                                {arrendamientos.aeropuertos.map((a) => {
                                    const pct = a.total > 0 ? Math.round((a.pagado / a.total) * 1000) / 10 : 0;
                                    return (
                                        <div
                                            key={a.id}
                                            className="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 dark:border-slate-800 dark:bg-slate-800/30"
                                        >
                                            <div>
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="truncate text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                                        {a.nombre}
                                                    </span>
                                                    <span className="shrink-0 rounded-md bg-sky-100 px-1.5 py-0.5 text-[10px] font-extrabold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                                        {a.codigo}
                                                    </span>
                                                </div>
                                                <div className="mt-1.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                                                    {formatBs(a.total)}
                                                </div>
                                                <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-amber-200/70 dark:bg-amber-950/70">
                                                    <div
                                                        className="h-full rounded-full bg-emerald-500"
                                                        style={{ width: `${Math.min(100, Math.max(0, pct))}%` }}
                                                    />
                                                </div>
                                            </div>
                                            <div className="mt-2 flex flex-wrap items-center justify-between gap-1 text-[11px] font-semibold">
                                                <span className="text-emerald-600 dark:text-emerald-400">
                                                    Pag: {formatBs(a.pagado)}
                                                </span>
                                                <span className="text-amber-600 dark:text-amber-400">
                                                    Pend: {formatBs(a.pendiente)}
                                                </span>
                                            </div>
                                        </div>
                                    );
                                })}

                                {/* Total Arrendamientos */}
                                <div className="flex flex-col justify-between rounded-xl border-2 border-slate-300 bg-slate-100/90 p-3.5 dark:border-slate-700 dark:bg-slate-800/80">
                                    <div>
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-[11px] font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                                TOTAL ARRENDAMIENTOS
                                            </span>
                                            <span className="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] font-extrabold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                                {formatPct(arrPagadoPct)}
                                            </span>
                                        </div>
                                        <div className="mt-1.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                                            {formatBs(arrendamientos.total_bs)}
                                        </div>
                                        <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-amber-200/70 dark:bg-amber-950/70">
                                            <div
                                                className="h-full rounded-full bg-emerald-500"
                                                style={{ width: `${Math.min(100, Math.max(0, arrPagadoPct))}%` }}
                                            />
                                        </div>
                                    </div>
                                    <div className="mt-2 flex flex-wrap items-center justify-between gap-1 text-[11px] font-bold">
                                        <span className="text-emerald-600 dark:text-emerald-400">
                                            Pag: {formatBs(arrendamientos.pagado_bs)}
                                        </span>
                                        <span className="text-amber-600 dark:text-amber-400">
                                            Pend: {formatBs(arrendamientos.pendiente_bs)}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {/* Gráfico Arrendamientos */}
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5 dark:border-slate-800">
                                <span className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Distribución de pagos ejecutados y saldos proyectados (Bs.)
                                </span>
                                <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                    <button
                                        type="button"
                                        onClick={() => setArrChartMode('aeropuerto')}
                                        className={cn(
                                            'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                            arrChartMode === 'aeropuerto'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                        )}
                                    >
                                        Por Aeropuerto
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setArrChartMode('mensual')}
                                        className={cn(
                                            'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                            arrChartMode === 'mensual'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                        )}
                                    >
                                        Mensual (Ene–Dic)
                                    </button>
                                </div>
                            </div>

                            <div className="h-[250px] w-full p-4">
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart
                                        data={
                                            arrChartMode === 'aeropuerto'
                                                ? arrendamientos.aeropuertos.map((a) => ({
                                                      name: a.nombre,
                                                      pagado: a.pagado,
                                                      pendiente: a.pendiente,
                                                  }))
                                                : charts.arrendamientosMonthly.map((m) => ({
                                                      name: m.label,
                                                      pagado: m.pagado,
                                                      pendiente: m.pendiente,
                                                  }))
                                        }
                                        margin={{ top: 8, right: 16, left: 4, bottom: 0 }}
                                    >
                                        <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                        <XAxis dataKey="name" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
                                        <YAxis
                                            tick={{ fill: axisStroke, fontSize: 11 }}
                                            axisLine={false}
                                            tickLine={false}
                                            tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                            width={58}
                                        />
                                        <Tooltip content={<ChartTooltip valueType="bs" />} />
                                        <Legend wrapperStyle={{ fontSize: '12px' }} />
                                        <Bar dataKey="pagado" name="Pagado / Ejecutado" stackId="arr" fill="#10b981" maxBarSize={38} />
                                        <Bar dataKey="pendiente" name="Pendiente / Proyectado" stackId="arr" fill="#f59e0b" radius={[6, 6, 0, 0]} maxBarSize={38} />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        </Card>
                    </section>
                </div>

                {/* 4. REGISTRO DETALLADO DE VUELOS (TABLA PAGINADA) */}
                <Card className="overflow-hidden">
                    <CardHeader
                        title="Registro Detallado de Vuelos"
                        subtitle={`Mostrando ${vuelos.from}–${vuelos.to} de ${formatNumber(vuelos.total)} operaciones registradas`}
                        icon={<Calendar className="h-4 w-4" />}
                    />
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
