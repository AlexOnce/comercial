import { Fragment, useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Bar,
    CartesianGrid,
    ComposedChart,
    Legend,
    Line,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    BarChart3,
    Calendar,
    DollarSign,
    Edit3,
    FileSpreadsheet,
    Layers,
    Package,
    Plane,
    Route as RouteIcon,
    Search,
    Settings,
    Wrench,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface RegionalMonthlyPill {
    id: number;
    name: string;
    dias_mes: number;
    total_mes_bob: number;
}

interface ReportServiceRow {
    id: number;
    name: string;
    unit_price: number;
    currency: 'USD' | 'BOB';
    has_movement: boolean;
    total_cant: number;
    total_usd: number;
    total_bob: number;
    by_day_qty: Record<string, number>;
    by_day_bob: Record<string, number>;
}

interface ReportCategory {
    id: number;
    name: string;
    total_bob: number;
    services: ReportServiceRow[];
}

interface DailyChartPoint {
    day: number;
    label: string;
    fecha: string;
    plataforma: number;
    ruta: number;
    carga: number;
    total: number;
    tc: number;
}

interface ReporteMensualProps {
    filters: {
        year: number;
        month: number;
        regionalId: number;
        years: number[];
    };
    regionals: RegionalMonthlyPill[];
    diasConDatos: number[];
    fechasPorDia: Record<string, string>;
    tcPorDia: Record<string, number>;
    tcMin: number | null;
    tcMax: number | null;
    totalesDiaBob: Record<string, number>;
    bloquesContables: {
        plataforma: number;
        ruta: number;
        carga: number;
        total: number;
    };
    categorias: ReportCategory[];
    dailyChart: DailyChartPoint[];
}

const MESES = [
    { value: 1, label: 'Enero' },
    { value: 2, label: 'Febrero' },
    { value: 3, label: 'Marzo' },
    { value: 4, label: 'Abril' },
    { value: 5, label: 'Mayo' },
    { value: 6, label: 'Junio' },
    { value: 7, label: 'Julio' },
    { value: 8, label: 'Agosto' },
    { value: 9, label: 'Septiembre' },
    { value: 10, label: 'Octubre' },
    { value: 11, label: 'Noviembre' },
    { value: 12, label: 'Diciembre' },
];

export default function SatReporteMensual(props: ReporteMensualProps) {
    const {
        filters,
        regionals,
        diasConDatos,
        fechasPorDia,
        tcPorDia,
        tcMin,
        tcMax,
        totalesDiaBob,
        bloquesContables,
        categorias,
        dailyChart,
    } = props;

    const { isDark } = useTheme();
    const [onlyMovement, setOnlyMovement] = useState<boolean>(true);
    const [cellMode, setCellMode] = useState<'qty' | 'bob'>('qty');
    const [search, setSearch] = useState<string>('');

    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const currentRegional = useMemo(
        () => regionals.find((r) => r.id === filters.regionalId),
        [regionals, filters.regionalId],
    );

    const monthLabel = MESES.find((m) => m.value === filters.month)?.label ?? String(filters.month);

    const totalMesTodasRegionales = useMemo(
        () => regionals.reduce((acc, r) => acc + Math.round(r.total_mes_bob * 100), 0) / 100,
        [regionals],
    );

    const applyFilter = (nextReg: number, nextYear: number, nextMonth: number) => {
        router.get(
            '/app/sat/reporte-mensual',
            { regional: nextReg, ano: nextYear, mes: nextMonth },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const visibleCategorias = useMemo(() => {
        const q = search.trim().toLowerCase();
        return categorias
            .map((cat) => {
                const svcs = cat.services.filter((s) => {
                    if (onlyMovement && !s.has_movement) return false;
                    if (q && !s.name.toLowerCase().includes(q) && !cat.name.toLowerCase().includes(q)) {
                        return false;
                    }
                    return true;
                });
                return { ...cat, services: svcs };
            })
            .filter((cat) => cat.services.length > 0);
    }, [categorias, onlyMovement, search]);

    const firstDateOfMonth = `${filters.year}-${String(filters.month).padStart(2, '0')}-01`;
    const lastDayWithData = diasConDatos.length > 0 ? diasConDatos[diasConDatos.length - 1] : null;
    const quickEditFecha = lastDayWithData ? fechasPorDia[String(lastDayWithData)] ?? firstDateOfMonth : firstDateOfMonth;

    const totalUsdMensual = useMemo(() => {
        let cents = 0;
        for (const cat of categorias) {
            for (const s of cat.services) {
                cents += Math.round(s.total_usd * 100);
            }
        }
        return cents / 100;
    }, [categorias]);

    return (
        <AppLayout
            title="Servicios SAT · Reporte Mensual"
            subtitle={`${currentRegional?.name ?? ''} · ${monthLabel} ${filters.year} · Consolidado Nacional del mes: ${formatBs(totalMesTodasRegionales)}`}
        >
            <Head title="SAT Reporte Mensual" />

            {/* Sub-navigation pills */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href={`/app/sat/registro-diario?regional=${filters.regionalId}&fecha=${quickEditFecha}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Wrench className="h-3.5 w-3.5" />
                        Registro Diario
                    </Link>
                    <Link
                        href={`/app/sat/reporte-mensual?regional=${filters.regionalId}&ano=${filters.year}&mes=${filters.month}`}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <FileSpreadsheet className="h-3.5 w-3.5" />
                        Reporte Mensual
                    </Link>
                    <Link
                        href={`/app/sat/configuracion?regional=${filters.regionalId}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Settings className="h-3.5 w-3.5" />
                        Configuración SAT
                    </Link>
                </div>

                <Link
                    href={`/app/sat/registro-diario?regional=${filters.regionalId}&fecha=${quickEditFecha}`}
                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-sky-700"
                >
                    <Edit3 className="h-3.5 w-3.5" />
                    Cargar / Editar Día
                </Link>
            </div>

            {/* Period selector + Regional cards */}
            <Card className="mb-6">
                <div className="space-y-4 p-4 sm:p-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2.5">
                            <span className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 dark:text-slate-400">
                                <Calendar className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                                Período:
                            </span>
                            <select
                                value={filters.year}
                                onChange={(e) => applyFilter(filters.regionalId, Number(e.target.value), filters.month)}
                                className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-800 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                {filters.years.map((y) => (
                                    <option key={y} value={y}>
                                        Gestión {y}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={filters.month}
                                onChange={(e) => applyFilter(filters.regionalId, filters.year, Number(e.target.value))}
                                className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-800 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                {MESES.map((m) => (
                                    <option key={m.value} value={m.value}>
                                        {m.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="flex flex-wrap items-center gap-2 text-xs">
                            {tcMin !== null && tcMax !== null && (
                                <span className="inline-flex items-center gap-1.5 rounded-xl border border-violet-200 bg-violet-50 px-3 py-1 font-bold text-violet-700 dark:border-violet-900 dark:bg-violet-950/60 dark:text-violet-300">
                                    <DollarSign className="h-3.5 w-3.5" />
                                    {tcMin === tcMax
                                        ? `TC: Bs. ${tcMin.toFixed(4)}`
                                        : `TC: ${tcMin.toFixed(4)} – ${tcMax.toFixed(4)}`}
                                </span>
                            )}
                            <span className="rounded-xl bg-slate-100 px-3 py-1 font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                Nacional {monthLabel}:{' '}
                                <strong className="text-slate-900 dark:text-white">
                                    {formatBs(totalMesTodasRegionales)}
                                </strong>
                            </span>
                        </div>
                    </div>

                    {/* Regional Pills with monthly totals */}
                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
                        {regionals.map((reg) => {
                            const active = reg.id === filters.regionalId;
                            return (
                                <button
                                    key={reg.id}
                                    type="button"
                                    onClick={() => applyFilter(reg.id, filters.year, filters.month)}
                                    className={cn(
                                        'flex flex-col rounded-xl border p-3 text-left transition-all',
                                        active
                                            ? 'border-sky-600 bg-sky-600 text-white shadow-md shadow-sky-600/20'
                                            : reg.total_mes_bob > 0
                                              ? 'border-slate-200 bg-slate-50/70 text-slate-800 hover:border-sky-300 hover:bg-white dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-100 dark:hover:border-sky-800'
                                              : 'border-slate-200/60 bg-slate-50/30 text-slate-400 hover:border-slate-300 dark:border-slate-800/60 dark:bg-slate-900/40 dark:text-slate-500',
                                    )}
                                >
                                    <div className="flex items-center justify-between gap-1">
                                        <span className="truncate text-[10px] font-extrabold uppercase tracking-wider">
                                            {reg.name}
                                        </span>
                                        <span
                                            className={cn(
                                                'rounded px-1.5 py-0.5 text-[9px] font-bold',
                                                active
                                                    ? 'bg-white/20 text-white'
                                                    : 'bg-slate-200/80 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                            )}
                                        >
                                            {reg.dias_mes}d
                                        </span>
                                    </div>
                                    <div className="mt-1.5 text-sm font-black tabular-nums">
                                        {formatBs(reg.total_mes_bob)}
                                    </div>
                                </button>
                            );
                        })}
                    </div>
                </div>
            </Card>

            {/* 4 NAABOL Accounting Blocks */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Plataforma (SAT + Ater. + Roy.)"
                    value={formatBs(bloquesContables.plataforma)}
                    subtext={
                        bloquesContables.total > 0
                            ? `${((bloquesContables.plataforma / bloquesContables.total) * 100).toFixed(1)}% del mes`
                            : 'Sin movimiento'
                    }
                    tone="rose"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Servicio en Ruta Nacional"
                    value={formatBs(bloquesContables.ruta)}
                    subtext={
                        bloquesContables.total > 0
                            ? `${((bloquesContables.ruta / bloquesContables.total) * 100).toFixed(1)}% del mes`
                            : 'Sin movimiento'
                    }
                    tone="amber"
                    icon={<RouteIcon className="h-5 w-5" />}
                />
                <KpiCard
                    label="Inspección de Carga"
                    value={formatBs(bloquesContables.carga)}
                    subtext={
                        bloquesContables.total > 0
                            ? `${((bloquesContables.carga / bloquesContables.total) * 100).toFixed(1)}% del mes`
                            : 'Sin movimiento'
                    }
                    tone="sky"
                    icon={<Package className="h-5 w-5" />}
                />
                <KpiCard
                    label={`Total ${currentRegional?.name ?? ''}`}
                    value={formatBs(bloquesContables.total)}
                    subtext={`${diasConDatos.length} días operativos · Ref. USD ${formatNumber(totalUsdMensual, 2)}`}
                    tone="emerald"
                    icon={<Layers className="h-5 w-5" />}
                />
            </section>

            {/* Daily Stacked Bar + FX Line Chart */}
            <Card className="mb-6">
                <CardHeader
                    title={`Evolución Diaria por Bloque NAABOL y Tipo de Cambio · ${monthLabel} ${filters.year}`}
                    subtitle="Barras apiladas en Bolivianos (eje izquierdo) vs. Tipo de Cambio diario aplicado (eje derecho)"
                    icon={<BarChart3 className="h-4 w-4" />}
                />
                {dailyChart.length === 0 ? (
                    <div className="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        No existen registros diarios cargados para <strong>{currentRegional?.name}</strong> en{' '}
                        <strong>
                            {monthLabel} {filters.year}
                        </strong>
                        .
                    </div>
                ) : (
                    <div className="h-[320px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <ComposedChart data={dailyChart} margin={{ top: 10, right: 16, left: 4, bottom: 0 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                <XAxis
                                    dataKey="label"
                                    tick={{ fill: axisStroke, fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                />
                                <YAxis
                                    yAxisId="left"
                                    tick={{ fill: axisStroke, fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                    tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                    width={56}
                                />
                                <YAxis
                                    yAxisId="right"
                                    orientation="right"
                                    domain={['dataMin - 0.3', 'dataMax + 0.3']}
                                    tick={{ fill: '#8b5cf6', fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                    tickFormatter={(v) => Number(v).toFixed(2)}
                                    width={44}
                                />
                                <Tooltip
                                    content={({ active, payload }) => {
                                        if (!active || !payload?.length) return null;
                                        const pt = payload[0].payload as DailyChartPoint;
                                        return (
                                            <div className="min-w-[210px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95">
                                                <div className="mb-2 flex items-center justify-between border-b border-slate-100 pb-1.5 font-bold text-slate-900 dark:border-slate-800 dark:text-white">
                                                    <span>Día {pt.fecha}</span>
                                                    <span className="rounded bg-violet-100 px-1.5 py-0.5 text-[10px] text-violet-700 dark:bg-violet-950 dark:text-violet-300">
                                                        TC {pt.tc.toFixed(4)}
                                                    </span>
                                                </div>
                                                <div className="space-y-1 tabular-nums">
                                                    <div className="flex justify-between gap-4">
                                                        <span className="text-rose-600 dark:text-rose-400">
                                                            Plataforma
                                                        </span>
                                                        <span className="font-bold">{formatBs(pt.plataforma)}</span>
                                                    </div>
                                                    <div className="flex justify-between gap-4">
                                                        <span className="text-amber-600 dark:text-amber-400">
                                                            Ruta Nacional
                                                        </span>
                                                        <span className="font-bold">{formatBs(pt.ruta)}</span>
                                                    </div>
                                                    <div className="flex justify-between gap-4">
                                                        <span className="text-sky-600 dark:text-sky-400">
                                                            Inspección Carga
                                                        </span>
                                                        <span className="font-bold">{formatBs(pt.carga)}</span>
                                                    </div>
                                                    <div className="mt-1.5 flex justify-between gap-4 border-t border-slate-100 pt-1.5 font-extrabold text-slate-900 dark:border-slate-800 dark:text-white">
                                                        <span>Total Día</span>
                                                        <span>{formatBs(pt.total)}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    }}
                                />
                                <Legend wrapperStyle={{ fontSize: '12px', paddingTop: '6px' }} />
                                <Bar
                                    yAxisId="left"
                                    dataKey="plataforma"
                                    name="Plataforma"
                                    stackId="sat"
                                    fill="#ef4444"
                                    maxBarSize={28}
                                />
                                <Bar
                                    yAxisId="left"
                                    dataKey="ruta"
                                    name="Ruta Nacional"
                                    stackId="sat"
                                    fill="#f59e0b"
                                    maxBarSize={28}
                                />
                                <Bar
                                    yAxisId="left"
                                    dataKey="carga"
                                    name="Inspección Carga"
                                    stackId="sat"
                                    fill="#0ea5e9"
                                    radius={[5, 5, 0, 0]}
                                    maxBarSize={28}
                                />
                                <Line
                                    yAxisId="right"
                                    type="monotone"
                                    dataKey="tc"
                                    name="TC Diario (Bs./USD)"
                                    stroke="#8b5cf6"
                                    strokeWidth={2.25}
                                    dot={{ r: 3, fill: '#8b5cf6' }}
                                    activeDot={{ r: 5 }}
                                />
                            </ComposedChart>
                        </ResponsiveContainer>
                    </div>
                )}
            </Card>

            {/* Full Monthly Matrix */}
            <Card className="overflow-hidden">
                <CardHeader
                    title={`Matriz Mensual Detallada · ${currentRegional?.name ?? ''} (${monthLabel} ${filters.year})`}
                    subtitle="Haz clic en el encabezado de cualquier día para abrir y editar ese registro diario"
                    icon={<FileSpreadsheet className="h-4 w-4" />}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Filtrar servicio..."
                                    className="w-40 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                />
                            </div>
                            <button
                                type="button"
                                onClick={() => setOnlyMovement((v) => !v)}
                                className={cn(
                                    'rounded-xl border px-2.5 py-1.5 text-xs font-semibold transition-colors',
                                    onlyMovement
                                        ? 'border-emerald-600 bg-emerald-600 text-white'
                                        : 'border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                )}
                            >
                                Solo con mov.
                            </button>
                            <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setCellMode('qty')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                        cellMode === 'qty'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Cantidades
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setCellMode('bob')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                        cellMode === 'bob'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Importes (Bs.)
                                </button>
                            </div>
                        </div>
                    }
                />

                {diasConDatos.length === 0 ? (
                    <div className="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                        Sin días cargados en este mes. Usa el botón{' '}
                        <Link
                            href={`/app/sat/registro-diario?regional=${filters.regionalId}&fecha=${firstDateOfMonth}`}
                            className="font-bold text-sky-600 underline dark:text-sky-400"
                        >
                            Cargar / Editar Día
                        </Link>{' '}
                        para iniciar el registro.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-left text-[11px]">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/80 dark:text-slate-400">
                                <tr>
                                    <th className="sticky left-0 z-20 min-w-[230px] border-r border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-800 dark:bg-slate-800">
                                        Servicio
                                    </th>
                                    <th className="w-20 border-r border-slate-200 px-2 py-2.5 text-right dark:border-slate-800">
                                        Tarifa
                                    </th>
                                    {diasConDatos.map((d) => {
                                        const f = fechasPorDia[String(d)];
                                        const tc = tcPorDia[String(d)];
                                        return (
                                            <th
                                                key={d}
                                                className="min-w-[54px] border-r border-slate-100 px-1.5 py-2 text-center dark:border-slate-800/70"
                                            >
                                                <Link
                                                    href={`/app/sat/registro-diario?regional=${filters.regionalId}&fecha=${f}`}
                                                    title={`Editar ${f}${tc ? ` · TC ${tc.toFixed(4)}` : ''}`}
                                                    className="inline-flex flex-col items-center rounded-md px-1 py-0.5 text-sky-700 transition-colors hover:bg-sky-100 dark:text-sky-400 dark:hover:bg-sky-950"
                                                >
                                                    <span className="text-[11px] font-extrabold">
                                                        {String(d).padStart(2, '0')}
                                                    </span>
                                                    {tc !== undefined && (
                                                        <span className="text-[9px] font-medium text-violet-600 dark:text-violet-400">
                                                            {tc.toFixed(2)}
                                                        </span>
                                                    )}
                                                </Link>
                                            </th>
                                        );
                                    })}
                                    <th className="min-w-[68px] border-l border-slate-200 bg-slate-100/80 px-2 py-2.5 text-right dark:border-slate-700 dark:bg-slate-800">
                                        Cant.
                                    </th>
                                    <th className="min-w-[82px] bg-slate-100/80 px-2 py-2.5 text-right dark:bg-slate-800">
                                        Total USD
                                    </th>
                                    <th className="sticky right-0 z-20 min-w-[100px] border-l border-slate-200 bg-slate-100 px-3 py-2.5 text-right text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        Total Bs.
                                    </th>
                                </tr>
                            </thead>

                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {visibleCategorias.map((cat) => (
                                    <Fragment key={`cat-${cat.id}`}>
                                        <tr
                                            className="bg-slate-100/70 font-extrabold text-slate-700 dark:bg-slate-800/50 dark:text-slate-200"
                                        >
                                            <td
                                                colSpan={2 + diasConDatos.length + 2}
                                                className="sticky left-0 px-3 py-2 text-[10px] uppercase tracking-wider"
                                            >
                                                {cat.name}
                                            </td>
                                            <td className="sticky right-0 border-l border-slate-200 bg-slate-100 px-3 py-2 text-right font-extrabold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                {formatNumber(cat.total_bob, 2)}
                                            </td>
                                        </tr>
                                        {cat.services.map((srv) => (
                                            <tr
                                                key={srv.id}
                                                className="hover:bg-sky-50/40 dark:hover:bg-sky-950/20"
                                            >
                                                <td className="sticky left-0 z-10 border-r border-slate-200 bg-white px-3 py-2 font-medium text-slate-800 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                                                    {srv.name}
                                                </td>
                                                <td className="border-r border-slate-200 px-2 py-2 text-right text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                    {formatNumber(srv.unit_price, 2)}{' '}
                                                    <span className="text-[9px] font-bold">{srv.currency}</span>
                                                </td>
                                                {diasConDatos.map((d) => {
                                                    const val =
                                                        cellMode === 'qty'
                                                            ? srv.by_day_qty[String(d)] ?? 0
                                                            : srv.by_day_bob[String(d)] ?? 0;
                                                    return (
                                                        <td
                                                            key={d}
                                                            className={cn(
                                                                'border-r border-slate-100 px-1.5 py-2 text-right dark:border-slate-800/60',
                                                                val > 0
                                                                    ? 'font-semibold text-slate-900 dark:text-slate-100'
                                                                    : 'text-slate-300 dark:text-slate-700',
                                                            )}
                                                        >
                                                            {val > 0
                                                                ? cellMode === 'qty'
                                                                    ? Number.isInteger(val)
                                                                        ? val
                                                                        : formatNumber(val, 2)
                                                                    : formatNumber(val, 2)
                                                                : '·'}
                                                        </td>
                                                    );
                                                })}
                                                <td className="border-l border-slate-200 bg-slate-50/70 px-2 py-2 text-right font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800/40 dark:text-slate-300">
                                                    {srv.total_cant > 0 ? formatNumber(srv.total_cant, 2) : '—'}
                                                </td>
                                                <td className="bg-slate-50/70 px-2 py-2 text-right text-slate-600 dark:bg-slate-800/40 dark:text-slate-400">
                                                    {srv.total_usd > 0 ? formatNumber(srv.total_usd, 2) : '—'}
                                                </td>
                                                <td className="sticky right-0 z-10 border-l border-slate-200 bg-white px-3 py-2 text-right font-extrabold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                                    {formatNumber(srv.total_bob, 2)}
                                                </td>
                                            </tr>
                                        ))}
                                    </Fragment>
                                ))}
                            </tbody>

                            <tfoot className="border-t-2 border-slate-300 bg-slate-100 font-black text-slate-900 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                <tr>
                                    <td
                                        colSpan={2}
                                        className="sticky left-0 z-20 border-r border-slate-300 bg-slate-100 px-3 py-3 text-xs uppercase dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        Total Diario (Bs.)
                                    </td>
                                    {diasConDatos.map((d) => (
                                        <td
                                            key={d}
                                            className="border-r border-slate-200 px-1.5 py-3 text-right text-[10px] dark:border-slate-700"
                                        >
                                            {formatNumber(totalesDiaBob[String(d)] ?? 0, 2)}
                                        </td>
                                    ))}
                                    <td className="border-l border-slate-300 px-2 py-3 text-right dark:border-slate-700">
                                        —
                                    </td>
                                    <td className="px-2 py-3 text-right">{formatNumber(totalUsdMensual, 2)}</td>
                                    <td className="sticky right-0 z-20 border-l border-slate-300 bg-emerald-600 px-3 py-3 text-right text-xs text-white dark:border-slate-700">
                                        {formatBs(bloquesContables.total)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}
