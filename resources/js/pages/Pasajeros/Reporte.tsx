import { Fragment, useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Bar,
    BarChart,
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
    Banknote,
    BarChart3,
    Calendar,
    ChevronLeft,
    ChevronRight,
    Edit3,
    Plane,
    RotateCcw,
    Search,
    Table2,
    TrendingUp,
    Users,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface TimeChartPoint {
    key: string;
    label: string;
    vuelos: number;
    pax: number;
    sin_dua: number;
    con_dua: number;
}

interface GroupChartPoint {
    nombre: string;
    pax: number;
    sin_dua: number;
    con_dua: number;
    share_pax: number;
    share_bs: number;
}

interface MatrixGroup {
    id: number;
    nombre: string;
    clases: {
        id: number;
        letra: string;
        cols: { col_key: string; codigo: string; tipo_ids: number[] }[];
    }[];
}

interface FlightReportRow {
    id: number;
    numero_vuelo: string;
    fecha: string;
    fecha_fmt: string;
    hora: string;
    ruta_label: string;
    es_virtual: boolean;
    pax: number;
    inf: number;
    transito: number;
    sin_dua: number;
    con_dua: number;
    cells: Record<string, number>;
}

interface ReportePasajerosProps {
    filters: {
        modo: 'day' | 'week' | 'month' | 'year' | 'range';
        dia: string;
        semana: string;
        mes: string;
        anio: number;
        desde: string;
        hasta: string;
        ruta: string;
        vuelo: string;
        years: number[];
    };
    rangeLabel: {
        start: string;
        end: string;
        group_monthly: boolean;
    };
    kpis: {
        total_pax: number;
        total_inf: number;
        total_flights: number;
        avg_pax_flight: number;
        total_sin_dua: number;
        total_con_dua: number;
        dua_diff: number;
    };
    timeChart: TimeChartPoint[];
    groupChart: GroupChartPoint[];
    matrixGroups: MatrixGroup[];
    flights: FlightReportRow[];
    rutas: { id: number; label: string }[];
}

const MODE_LABELS: { key: ReportePasajerosProps['filters']['modo']; label: string }[] = [
    { key: 'month', label: 'Por Mes' },
    { key: 'year', label: 'Año Completo' },
    { key: 'week', label: 'Por Semana' },
    { key: 'day', label: 'Por Día' },
    { key: 'range', label: 'Rango' },
];

function groupHeaderBg(nombre: string): string {
    const n = nombre.toLowerCase();
    if (n.includes('gold')) return 'bg-amber-800 text-amber-50';
    if (n.includes('silver')) return 'bg-slate-700 text-slate-50';
    if (n.includes('copper')) return 'bg-orange-900 text-orange-50';
    return 'bg-emerald-800 text-emerald-50';
}

export default function PasajerosReporte(props: ReportePasajerosProps) {
    const { filters, rangeLabel, kpis, timeChart, groupChart, matrixGroups, flights, rutas } = props;
    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [vueloInput, setVueloInput] = useState(filters.vuelo);
    const [groupMetric, setGroupMetric] = useState<'pax' | 'sin_dua'>('pax');
    const [tableMode, setTableMode] = useState<'resumen' | 'matriz'>('resumen');
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(25);

    const applyFilter = (patch: Partial<ReportePasajerosProps['filters']>) => {
        const merged = { ...filters, ...patch };
        const params: Record<string, string | number> = { modo: merged.modo };
        if (merged.modo === 'day') params.dia = merged.dia;
        if (merged.modo === 'week') params.semana = merged.semana;
        if (merged.modo === 'month') params.mes = merged.mes;
        if (merged.modo === 'year') params.anio = merged.anio;
        if (merged.modo === 'range') {
            params.desde = merged.desde;
            params.hasta = merged.hasta;
        }
        if (merged.ruta) params.ruta = merged.ruta;
        if (merged.vuelo) params.vuelo = merged.vuelo;

        setPage(1);
        router.get('/app/pasajeros/reporte', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const normalizedGroups = useMemo(() => {
        const sorted = [...groupChart].sort((a, b) =>
            groupMetric === 'pax' ? b.pax - a.pax : b.sin_dua - a.sin_dua,
        );
        return sorted.map((g) => ({
            ...g,
            value: groupMetric === 'pax' ? g.pax : g.sin_dua,
        }));
    }, [groupChart, groupMetric]);

    const totalPages = Math.max(1, Math.ceil(flights.length / perPage));
    const safePage = Math.min(page, totalPages);
    const pagedFlights = useMemo(() => {
        const start = (safePage - 1) * perPage;
        return flights.slice(start, start + perPage);
    }, [flights, safePage, perPage]);

    return (
        <AppLayout
            title="Control de Pasajeros · Reporte y Movimiento"
            subtitle={`Movimiento comercial con y sin DUA del ${rangeLabel.start} al ${rangeLabel.end}`}
        >
            <Head title="Reporte Pasajeros" />

            {/* Sub-navigation */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/pasajeros/registro"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Users className="h-3.5 w-3.5" />
                        Registro Pasajeros
                    </Link>
                    <Link
                        href="/app/pasajeros/reporte"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <BarChart3 className="h-3.5 w-3.5" />
                        Reporte Pasajeros
                    </Link>
                </div>

                <div className="inline-flex items-center gap-2 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <Calendar className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                    <span>
                        {rangeLabel.start} — {rangeLabel.end}
                    </span>
                </div>
            </div>

            {/* Filter Card */}
            <Card className="mb-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <div className="flex flex-wrap items-center gap-1.5">
                        {MODE_LABELS.map((m) => (
                            <button
                                key={m.key}
                                type="button"
                                onClick={() => applyFilter({ modo: m.key })}
                                className={cn(
                                    'rounded-xl border px-3 py-1.5 text-xs font-bold transition-all',
                                    filters.modo === m.key
                                        ? 'border-sky-600 bg-sky-600 text-white shadow-xs'
                                        : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                )}
                            >
                                {m.label}
                            </button>
                        ))}
                    </div>
                    <button
                        type="button"
                        onClick={() => {
                            setVueloInput('');
                            setPage(1);
                            router.get('/app/pasajeros/reporte', {}, { replace: true });
                        }}
                        className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <RotateCcw className="h-3 w-3" />
                        Restablecer
                    </button>
                </div>

                <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            {filters.modo === 'month' && 'Mes'}
                            {filters.modo === 'year' && 'Gestión / Año'}
                            {filters.modo === 'day' && 'Día'}
                            {filters.modo === 'week' && 'Semana (inicio)'}
                            {filters.modo === 'range' && 'Desde'}
                        </label>
                        {filters.modo === 'month' && (
                            <input
                                type="month"
                                value={filters.mes}
                                onChange={(e) => applyFilter({ mes: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                        {filters.modo === 'year' && (
                            <select
                                value={filters.anio}
                                onChange={(e) => applyFilter({ anio: Number(e.target.value) })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                {filters.years.map((y) => (
                                    <option key={y} value={y}>
                                        Gestión {y}
                                    </option>
                                ))}
                            </select>
                        )}
                        {filters.modo === 'day' && (
                            <input
                                type="date"
                                value={filters.dia}
                                onChange={(e) => applyFilter({ dia: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                        {filters.modo === 'week' && (
                            <input
                                type="date"
                                value={filters.semana}
                                onChange={(e) => applyFilter({ semana: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                        {filters.modo === 'range' && (
                            <input
                                type="date"
                                value={filters.desde}
                                onChange={(e) => applyFilter({ desde: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                    </div>

                    {filters.modo === 'range' && (
                        <div>
                            <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Hasta
                            </label>
                            <input
                                type="date"
                                value={filters.hasta}
                                onChange={(e) => applyFilter({ hasta: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    )}

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Ruta
                        </label>
                        <select
                            value={filters.ruta}
                            onChange={(e) => applyFilter({ ruta: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="">Todas las rutas</option>
                            {rutas.map((r) => (
                                <option key={r.id} value={String(r.id)}>
                                    {r.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            N° Vuelo
                        </label>
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={vueloInput}
                                onChange={(e) => setVueloInput(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilter({ vuelo: vueloInput })}
                                onBlur={() => vueloInput !== filters.vuelo && applyFilter({ vuelo: vueloInput })}
                                placeholder="Buscar vuelo..."
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>
            </Card>

            {/* 4 KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Total Pasajeros (PAX)"
                    value={formatNumber(kpis.total_pax)}
                    subtext={`Incl. ${formatNumber(kpis.total_inf)} INF · Prom. ${kpis.avg_pax_flight} PAX/vlo`}
                    tone="sky"
                    icon={<Users className="h-5 w-5" />}
                />
                <KpiCard
                    label="Vuelos Comerciales"
                    value={formatNumber(kpis.total_flights)}
                    subtext={`${rangeLabel.start} — ${rangeLabel.end}`}
                    tone="indigo"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ingresos Sin DUA (Neto)"
                    value={formatBs(kpis.total_sin_dua)}
                    subtext="Tarifa neta congelada por boleto"
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ingresos Con DUA"
                    value={formatBs(kpis.total_con_dua)}
                    subtext={`DUA (+Bs. 15 no-INF): +${formatBs(kpis.dua_diff)}`}
                    tone="amber"
                    icon={<Banknote className="h-5 w-5" />}
                />
            </section>

            {/* 2 Interactive Recharts Charts */}
            <section className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                <Card className="xl:col-span-7">
                    <CardHeader
                        title={
                            rangeLabel.group_monthly
                                ? 'Evolución Mensual de Pasajeros e Ingresos'
                                : 'Evolución Diaria de Pasajeros e Ingresos'
                        }
                        subtitle="Ingresos Sin DUA (barras) vs. Total Pasajeros (línea)"
                        icon={<TrendingUp className="h-4 w-4" />}
                    />
                    {timeChart.length === 0 ? (
                        <div className="p-12 text-center text-sm text-slate-500">Sin movimiento en este período.</div>
                    ) : (
                        <div className="h-[330px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <ComposedChart data={timeChart} margin={{ top: 10, right: 16, left: 4, bottom: 0 }}>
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
                                        width={58}
                                    />
                                    <YAxis
                                        yAxisId="right"
                                        orientation="right"
                                        tick={{ fill: '#0284c7', fontSize: 11 }}
                                        axisLine={false}
                                        tickLine={false}
                                        width={44}
                                    />
                                    <Tooltip
                                        content={({ active, payload }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as TimeChartPoint;
                                            return (
                                                <div className="min-w-[205px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                    <div className="mb-2 border-b border-slate-100 pb-1.5 font-extrabold text-slate-900 dark:border-slate-800 dark:text-white">
                                                        {pt.label} ({pt.key})
                                                    </div>
                                                    <div className="space-y-1 tabular-nums">
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-sky-600 dark:text-sky-400">PAX</span>
                                                            <span className="font-bold">{formatNumber(pt.pax)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-emerald-600 dark:text-emerald-400">
                                                                Sin DUA
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.sin_dua)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-amber-600 dark:text-amber-400">
                                                                Con DUA
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.con_dua)}</span>
                                                        </div>
                                                        <div className="border-t border-slate-100 pt-1 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                            {pt.vuelos} vuelos comerciales
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        }}
                                    />
                                    <Legend wrapperStyle={{ fontSize: '12px', paddingTop: '6px' }} />
                                    <Bar
                                        yAxisId="left"
                                        dataKey="sin_dua"
                                        name="Ingresos Sin DUA (Bs.)"
                                        fill="#10b981"
                                        radius={[6, 6, 0, 0]}
                                        maxBarSize={34}
                                    />
                                    <Line
                                        yAxisId="right"
                                        type="monotone"
                                        dataKey="pax"
                                        name="Pasajeros (PAX)"
                                        stroke="#0284c7"
                                        strokeWidth={2.5}
                                        dot={{ r: 3.5, fill: '#0284c7' }}
                                        activeDot={{ r: 6 }}
                                    />
                                </ComposedChart>
                            </ResponsiveContainer>
                        </div>
                    )}
                </Card>

                <Card className="xl:col-span-5">
                    <CardHeader
                        title="Distribución por Grupo Tarifario"
                        subtitle="Participación de familias tarifarias en el período"
                        icon={<BarChart3 className="h-4 w-4" />}
                        action={
                            <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setGroupMetric('pax')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        groupMetric === 'pax'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    PAX
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setGroupMetric('sin_dua')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        groupMetric === 'sin_dua'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Ingresos
                                </button>
                            </div>
                        }
                    />
                    {normalizedGroups.length === 0 ? (
                        <div className="p-12 text-center text-sm text-slate-500">Sin datos por grupo tarifario.</div>
                    ) : (
                        <div className="h-[330px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart
                                    data={normalizedGroups}
                                    layout="vertical"
                                    margin={{ top: 4, right: 16, left: 6, bottom: 4 }}
                                >
                                    <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} horizontal={false} />
                                    <XAxis
                                        type="number"
                                        tick={{ fill: axisStroke, fontSize: 11 }}
                                        axisLine={false}
                                        tickLine={false}
                                        tickFormatter={(v) =>
                                            groupMetric === 'sin_dua'
                                                ? formatBs(v, true).replace('Bs. ', '')
                                                : formatNumber(v)
                                        }
                                    />
                                    <YAxis
                                        type="category"
                                        dataKey="nombre"
                                        width={118}
                                        tick={{ fill: axisStroke, fontSize: 11, fontWeight: 700 }}
                                        axisLine={false}
                                        tickLine={false}
                                    />
                                    <Tooltip
                                        content={({ active, payload }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as GroupChartPoint;
                                            return (
                                                <div className="min-w-[205px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                    <div className="mb-2 border-b border-slate-100 pb-1.5 font-extrabold text-slate-900 dark:border-slate-800 dark:text-white">
                                                        {pt.nombre}
                                                    </div>
                                                    <div className="space-y-1 tabular-nums">
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-sky-600 dark:text-sky-400">
                                                                PAX ({pt.share_pax}%)
                                                            </span>
                                                            <span className="font-bold">{formatNumber(pt.pax)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-emerald-600 dark:text-emerald-400">
                                                                Sin DUA ({pt.share_bs}%)
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.sin_dua)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-amber-600 dark:text-amber-400">
                                                                Con DUA
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.con_dua)}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        }}
                                    />
                                    <Bar
                                        dataKey="value"
                                        name={groupMetric === 'pax' ? 'PAX' : 'Ingresos Sin DUA (Bs.)'}
                                        fill={groupMetric === 'pax' ? '#0284c7' : '#10b981'}
                                        radius={[0, 6, 6, 0]}
                                        barSize={18}
                                    />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    )}
                </Card>
            </section>

            {/* Detail / Matrix Table Card */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Detalle de Movimiento de Pasajeros por Vuelo"
                    subtitle={`${formatNumber(flights.length)} vuelos comerciales en el período`}
                    icon={<Table2 className="h-4 w-4" />}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setTableMode('resumen')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        tableMode === 'resumen'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Resumen por Vuelo
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setTableMode('matriz')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        tableMode === 'matriz'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Matriz Completa Clases
                                </button>
                            </div>
                            <select
                                value={perPage}
                                onChange={(e) => {
                                    setPerPage(Number(e.target.value));
                                    setPage(1);
                                }}
                                className="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value={25}>25 / pág</option>
                                <option value={50}>50 / pág</option>
                                <option value={100}>100 / pág</option>
                            </select>
                        </div>
                    }
                />

                {pagedFlights.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500">
                        No se encontraron vuelos comerciales en el período seleccionado.
                    </div>
                ) : tableMode === 'resumen' ? (
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3">N° Vuelo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Fecha / Hora</th>
                                    <th className="whitespace-nowrap px-3 py-3">Ruta</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">PAX Propios</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">INF</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Tránsito</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Total Con DUA</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Total Sin DUA</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {pagedFlights.map((f) => (
                                    <tr
                                        key={f.id}
                                        className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                    >
                                        <td className="whitespace-nowrap px-4 py-2.5 font-extrabold text-sky-700 dark:text-sky-400">
                                            {f.numero_vuelo}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-slate-700 dark:text-slate-300">
                                            <span className="font-semibold">{f.fecha_fmt}</span>
                                            {f.hora && <span className="ml-1.5 text-[10px] text-slate-400">{f.hora}</span>}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-bold text-slate-800 dark:text-slate-200">
                                            {f.ruta_label}
                                            {f.es_virtual && (
                                                <span className="ml-1.5 rounded bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                                    Virtual
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-extrabold text-slate-900 dark:text-white">
                                            {f.pax}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right text-indigo-600 dark:text-indigo-400">
                                            {f.inf > 0 ? f.inf : '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right text-amber-600 dark:text-amber-400">
                                            {f.transito > 0 ? f.transito : '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-bold text-teal-700 dark:text-teal-400">
                                            {formatBs(f.con_dua)}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-2.5 text-right font-extrabold text-emerald-700 dark:text-emerald-400">
                                            {formatBs(f.sin_dua)}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                            {!f.es_virtual && (
                                                <Link
                                                    href={`/app/pasajeros/registro?fecha=${f.fecha}&vuelo=${f.id}`}
                                                    className="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 hover:bg-sky-100 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300"
                                                >
                                                    <Edit3 className="h-3 w-3" />
                                                    Detalle
                                                </Link>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="border-t-2 border-slate-200 bg-slate-50 font-black tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800/80 dark:text-white">
                                <tr>
                                    <td colSpan={3} className="px-4 py-3 uppercase">
                                        Total Período ({formatNumber(kpis.total_flights)} vuelos)
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-3 text-right">
                                        {formatNumber(kpis.total_pax)}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-3 text-right text-indigo-600 dark:text-indigo-400">
                                        {formatNumber(kpis.total_inf)}
                                    </td>
                                    <td className="px-3 py-3 text-right">—</td>
                                    <td className="whitespace-nowrap px-3 py-3 text-right text-teal-700 dark:text-teal-400">
                                        {formatBs(kpis.total_con_dua)}
                                    </td>
                                    <td className="whitespace-nowrap px-4 py-3 text-right text-emerald-700 dark:text-emerald-400">
                                        {formatBs(kpis.total_sin_dua)}
                                    </td>
                                    <td />
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                ) : (
                    /* Matriz Completa de 3 Niveles (Grupo -> Clase -> Tipo) */
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-center text-[11px]">
                            <thead>
                                <tr className="bg-slate-900 text-[10px] font-extrabold uppercase text-white">
                                    <th
                                        rowSpan={3}
                                        className="sticky left-0 z-20 min-w-[230px] whitespace-nowrap border-r border-slate-700 bg-slate-900 px-3 py-2.5 text-left"
                                    >
                                        Vuelo · Fecha · Ruta
                                    </th>
                                    {matrixGroups.map((mg) => {
                                        const colSpan = mg.clases.reduce((acc, c) => acc + c.cols.length, 0);
                                        return (
                                            <th
                                                key={mg.id}
                                                colSpan={colSpan}
                                                className={cn(
                                                    'whitespace-nowrap border-l-2 border-slate-400 px-2 py-2',
                                                    groupHeaderBg(mg.nombre),
                                                )}
                                            >
                                                {mg.nombre}
                                            </th>
                                        );
                                    })}
                                    <th
                                        colSpan={3}
                                        className="whitespace-nowrap border-l-2 border-slate-400 bg-slate-900 px-3 py-2"
                                    >
                                        Resumen Vuelo
                                    </th>
                                </tr>
                                <tr className="border-t border-slate-200 bg-slate-100 text-[10px] font-extrabold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    {matrixGroups.map((mg) =>
                                        mg.clases.map((cl, cIdx) => (
                                            <th
                                                key={cl.id}
                                                colSpan={cl.cols.length}
                                                className={cn(
                                                    'whitespace-nowrap border-r border-slate-200 px-2 py-1.5 dark:border-slate-700',
                                                    cIdx === 0 && 'border-l-2 border-l-slate-400',
                                                )}
                                            >
                                                {cl.letra}
                                            </th>
                                        )),
                                    )}
                                    <th className="whitespace-nowrap border-l-2 border-l-slate-400 px-2.5 py-1.5">
                                        PAX
                                    </th>
                                    <th className="whitespace-nowrap px-2.5 py-1.5 text-teal-700 dark:text-teal-400">
                                        Con DUA
                                    </th>
                                    <th className="whitespace-nowrap px-2.5 py-1.5 text-emerald-700 dark:text-emerald-400">
                                        Sin DUA
                                    </th>
                                </tr>
                                <tr className="border-y border-slate-200 bg-slate-50 text-[9px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                    {matrixGroups.map((mg) =>
                                        mg.clases.map((cl, cIdx) =>
                                            cl.cols.map((col, tIdx) => (
                                                <th
                                                    key={col.col_key}
                                                    className={cn(
                                                        'min-w-[44px] whitespace-nowrap border-r border-slate-200 px-1.5 py-1 dark:border-slate-800',
                                                        cIdx === 0 && tIdx === 0 && 'border-l-2 border-l-slate-400',
                                                    )}
                                                >
                                                    {col.codigo}
                                                </th>
                                            )),
                                        ),
                                    )}
                                    <th className="min-w-[58px] border-l-2 border-l-slate-400 px-2 py-1">Tot.</th>
                                    <th className="min-w-[104px] px-2 py-1">Bs.</th>
                                    <th className="min-w-[104px] px-2 py-1">Bs.</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {pagedFlights.map((f) => (
                                    <tr key={f.id} className="hover:bg-sky-50/40 dark:hover:bg-sky-950/20">
                                        <td className="sticky left-0 z-10 whitespace-nowrap border-r border-slate-200 bg-white px-3 py-2 text-left dark:border-slate-800 dark:bg-slate-900">
                                            <span className="font-extrabold text-sky-700 dark:text-sky-400">
                                                {f.numero_vuelo}
                                            </span>
                                            <span className="mx-1.5 text-slate-400">·</span>
                                            <span className="text-slate-600 dark:text-slate-300">{f.fecha_fmt}</span>
                                            <span className="mx-1.5 text-slate-400">·</span>
                                            <span className="font-bold text-slate-800 dark:text-slate-100">
                                                {f.ruta_label}
                                            </span>
                                        </td>
                                        {matrixGroups.map((mg) =>
                                            mg.clases.map((cl, cIdx) =>
                                                cl.cols.map((col, tIdx) => {
                                                    const val = f.cells[col.col_key] ?? 0;
                                                    return (
                                                        <td
                                                            key={col.col_key}
                                                            className={cn(
                                                                'whitespace-nowrap border-r border-slate-100 px-1.5 py-2 dark:border-slate-800/60',
                                                                cIdx === 0 &&
                                                                    tIdx === 0 &&
                                                                    'border-l-2 border-l-slate-300 dark:border-l-slate-600',
                                                                val > 0
                                                                    ? 'bg-emerald-50/80 font-extrabold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                    : 'text-slate-300 dark:text-slate-700',
                                                            )}
                                                        >
                                                            {val > 0 ? val : '·'}
                                                        </td>
                                                    );
                                                }),
                                            ),
                                        )}
                                        <td className="whitespace-nowrap border-l-2 border-l-slate-300 bg-slate-50 px-2.5 py-2 font-black text-slate-900 dark:border-l-slate-600 dark:bg-slate-800 dark:text-white">
                                            {f.pax}
                                        </td>
                                        <td className="whitespace-nowrap bg-teal-50/50 px-2.5 py-2 text-right font-bold text-teal-700 dark:bg-teal-950/20 dark:text-teal-300">
                                            {formatBs(f.con_dua)}
                                        </td>
                                        <td className="whitespace-nowrap bg-emerald-50/50 px-2.5 py-2 text-right font-extrabold text-emerald-700 dark:bg-emerald-950/20 dark:text-emerald-300">
                                            {formatBs(f.sin_dua)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {totalPages > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs dark:border-slate-800">
                        <span className="text-slate-500 dark:text-slate-400">
                            Página <strong>{safePage}</strong> de <strong>{totalPages}</strong> ·{' '}
                            {formatNumber(flights.length)} vuelos totales
                        </span>
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                disabled={safePage <= 1}
                                onClick={() => setPage((p) => Math.max(1, p - 1))}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                                Anterior
                            </button>
                            <button
                                type="button"
                                disabled={safePage >= totalPages}
                                onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200"
                            >
                                Siguiente
                                <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}
