import { useMemo, useState } from 'react';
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
    Flame,
    Fuel,
    Gauge,
    Plane,
    RotateCcw,
    Search,
    Settings,
    TrendingUp,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface TimeChartPoint {
    key: string;
    label: string;
    vuelos: number;
    litros: number;
    costo: number;
}

interface RouteChartPoint {
    ruta: string;
    vuelos: number;
    litros: number;
    costo: number;
    avg_litros: number;
    share_costo: number;
}

interface TipoPoint {
    tipo: string;
    label: string;
    vuelos: number;
    litros: number;
    costo: number;
    share: number;
}

interface ReportRow {
    id: number;
    numero_vuelo: string;
    fecha_fmt: string;
    hora_despegue: string;
    tipo_vuelo: string;
    ruta_label: string;
    recarga_icao: string;
    litros: number;
    precio_por_litro: number;
    total_combustible: number;
}

interface RutaOption {
    id: number;
    label: string;
}

interface ReporteCombustibleProps {
    filters: {
        modo: 'day' | 'week' | 'month' | 'year' | 'range';
        dia: string;
        semana: string;
        mes: string;
        anio: number;
        desde: string;
        hasta: string;
        vuelo: string;
        ruta: string;
        tipo: string;
        per_page: number;
        years: number[];
    };
    rangeLabel: {
        start: string;
        end: string;
        group_monthly: boolean;
    };
    kpis: {
        total_litros: number;
        total_costo: number;
        total_vuelos: number;
        promedio_litros: number;
        promedio_costo_vuelo: number;
        promedio_precio_litro: number;
    };
    timeChart: TimeChartPoint[];
    routeChart: RouteChartPoint[];
    tipoBreakdown: TipoPoint[];
    registros: {
        data: ReportRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    rutas: RutaOption[];
}

const MODE_LABELS: { key: ReporteCombustibleProps['filters']['modo']; label: string }[] = [
    { key: 'month', label: 'Por Mes' },
    { key: 'year', label: 'Año Completo' },
    { key: 'week', label: 'Por Semana' },
    { key: 'day', label: 'Por Día' },
    { key: 'range', label: 'Rango' },
];

const TIPO_BADGE: Record<string, string> = {
    comercial: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
    charter: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
    especial: 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
};

export default function CombustibleReporte(props: ReporteCombustibleProps) {
    const { filters, rangeLabel, kpis, timeChart, routeChart, tipoBreakdown, registros, rutas } = props;
    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [vueloInput, setVueloInput] = useState(filters.vuelo);
    const [routeMetric, setRouteMetric] = useState<'costo' | 'litros'>('costo');

    const applyFilter = (patch: Partial<ReporteCombustibleProps['filters'] & { page: number }>) => {
        const merged = { ...filters, ...patch };
        const params: Record<string, string | number> = {
            modo: merged.modo,
            per_page: merged.per_page,
        };
        if (merged.modo === 'day') params.dia = merged.dia;
        if (merged.modo === 'week') params.semana = merged.semana;
        if (merged.modo === 'month') params.mes = merged.mes;
        if (merged.modo === 'year') params.anio = merged.anio;
        if (merged.modo === 'range') {
            params.desde = merged.desde;
            params.hasta = merged.hasta;
        }
        if (merged.vuelo) params.vuelo = merged.vuelo;
        if (merged.ruta) params.ruta = merged.ruta;
        if (merged.tipo && merged.tipo !== 'all') params.tipo = merged.tipo;
        if (patch.page && patch.page > 1) params.page = patch.page;

        router.get('/app/combustible/reporte', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const normalizedRoutes = useMemo(() => {
        const sorted = [...routeChart].sort((a, b) =>
            routeMetric === 'costo' ? b.costo - a.costo : b.litros - a.litros,
        );
        return sorted.map((r) => ({
            ...r,
            value: routeMetric === 'costo' ? r.costo : r.litros,
        }));
    }, [routeChart, routeMetric]);

    return (
        <AppLayout
            title="Control de Combustible · Reporte Analítico"
            subtitle={`Consumo y costo operativo del ${rangeLabel.start} al ${rangeLabel.end}`}
        >
            <Head title="Reporte Combustible" />

            {/* Sub-navigation */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/combustible/registro"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Flame className="h-3.5 w-3.5" />
                        Registro Combustible
                    </Link>
                    <Link
                        href="/app/combustible/tarifas"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Settings className="h-3.5 w-3.5" />
                        Tarifas Combustible
                    </Link>
                    <Link
                        href="/app/combustible/reporte"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <BarChart3 className="h-3.5 w-3.5" />
                        Reporte Combustible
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
                                onClick={() => applyFilter({ modo: m.key, page: 1 })}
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
                            router.get('/app/combustible/reporte', {}, { replace: true });
                        }}
                        className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <RotateCcw className="h-3 w-3" />
                        Restablecer
                    </button>
                </div>

                <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    {/* Contextual date input */}
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            {filters.modo === 'month' && 'Mes'}
                            {filters.modo === 'year' && 'Gestión / Año'}
                            {filters.modo === 'day' && 'Día'}
                            {filters.modo === 'week' && 'Semana (fecha inicio)'}
                            {filters.modo === 'range' && 'Desde'}
                        </label>
                        {filters.modo === 'month' && (
                            <input
                                type="month"
                                value={filters.mes}
                                onChange={(e) => applyFilter({ mes: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                        {filters.modo === 'year' && (
                            <select
                                value={filters.anio}
                                onChange={(e) => applyFilter({ anio: Number(e.target.value), page: 1 })}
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
                                onChange={(e) => applyFilter({ dia: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                        {filters.modo === 'week' && (
                            <input
                                type="date"
                                value={filters.semana}
                                onChange={(e) => applyFilter({ semana: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                        {filters.modo === 'range' && (
                            <input
                                type="date"
                                value={filters.desde}
                                onChange={(e) => applyFilter({ desde: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        )}
                    </div>

                    {filters.modo === 'range' && (
                        <div>
                            <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Hasta
                            </label>
                            <input
                                type="date"
                                value={filters.hasta}
                                onChange={(e) => applyFilter({ hasta: e.target.value, page: 1 })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    )}

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Ruta
                        </label>
                        <select
                            value={filters.ruta}
                            onChange={(e) => applyFilter({ ruta: e.target.value, page: 1 })}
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
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Tipo de Vuelo
                        </label>
                        <select
                            value={filters.tipo}
                            onChange={(e) => applyFilter({ tipo: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="all">Todos</option>
                            <option value="comercial">Comercial</option>
                            <option value="charter">Chárter</option>
                            <option value="especial">Especial</option>
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            N° Vuelo
                        </label>
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={vueloInput}
                                onChange={(e) => setVueloInput(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilter({ vuelo: vueloInput, page: 1 })}
                                onBlur={() => vueloInput !== filters.vuelo && applyFilter({ vuelo: vueloInput, page: 1 })}
                                placeholder="Buscar vuelo..."
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>
            </Card>

            {/* 4 Executive KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Litros Suministrados"
                    value={`${formatNumber(kpis.total_litros, 2)} Lts`}
                    subtext={`Tarifa media: Bs. ${formatNumber(kpis.promedio_precio_litro, 2)} / Lt`}
                    tone="amber"
                    icon={<Fuel className="h-5 w-5" />}
                />
                <KpiCard
                    label="Costo Total Combustible"
                    value={formatBs(kpis.total_costo)}
                    subtext={`Costo medio: ${formatBs(kpis.promedio_costo_vuelo)} / vuelo`}
                    tone="rose"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Vuelos con Recarga"
                    value={formatNumber(kpis.total_vuelos)}
                    subtext={`${rangeLabel.start} — ${rangeLabel.end}`}
                    tone="sky"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Consumo Medio / Vuelo"
                    value={`${formatNumber(kpis.promedio_litros, 1)} Lts`}
                    subtext="Litros promedio por operación"
                    tone="indigo"
                    icon={<Gauge className="h-5 w-5" />}
                />
            </section>

            {/* Tipo de Vuelo Breakdown Strip */}
            <section className="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                {tipoBreakdown.map((tb) => (
                    <Card key={tb.tipo} className="p-3.5">
                        <div className="flex items-center justify-between gap-2">
                            <span
                                className={cn(
                                    'rounded-lg px-2.5 py-0.5 text-[11px] font-extrabold',
                                    TIPO_BADGE[tb.tipo] ?? 'bg-slate-100 text-slate-700',
                                )}
                            >
                                {tb.label}
                            </span>
                            <span className="text-xs font-extrabold tabular-nums text-slate-500 dark:text-slate-400">
                                {tb.share}% del costo
                            </span>
                        </div>
                        <div className="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                            <span className="text-base font-black text-slate-900 dark:text-white">
                                {formatBs(tb.costo)}
                            </span>
                            <span className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                {formatNumber(tb.litros, 0)} Lts · {formatNumber(tb.vuelos)} vuelos
                            </span>
                        </div>
                        <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div
                                className={cn(
                                    'h-full rounded-full',
                                    tb.tipo === 'comercial'
                                        ? 'bg-sky-500'
                                        : tb.tipo === 'charter'
                                          ? 'bg-indigo-500'
                                          : 'bg-amber-500',
                                )}
                                style={{ width: `${Math.min(100, Math.max(tb.costo > 0 ? 2 : 0, tb.share))}%` }}
                            />
                        </div>
                    </Card>
                ))}
            </section>

            {/* 2 Interactive Recharts Charts */}
            <section className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                {/* Time Evolution ComposedChart */}
                <Card className="xl:col-span-7">
                    <CardHeader
                        title={
                            rangeLabel.group_monthly
                                ? 'Evolución Mensual de Combustible'
                                : 'Evolución Diaria de Combustible'
                        }
                        subtitle="Costo en Bolivianos (barras) vs. Litros suministrados (línea)"
                        icon={<TrendingUp className="h-4 w-4" />}
                    />
                    {timeChart.length === 0 ? (
                        <div className="p-12 text-center text-sm text-slate-500 dark:text-slate-400">
                            Sin registros en el rango seleccionado.
                        </div>
                    ) : (
                        <div className="h-[340px] w-full p-4">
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
                                        tickFormatter={(v) =>
                                            Number(v) >= 1000 ? `${(Number(v) / 1000).toFixed(0)}k` : String(v)
                                        }
                                        width={46}
                                    />
                                    <Tooltip
                                        content={({ active, payload }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as TimeChartPoint;
                                            return (
                                                <div className="min-w-[200px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95">
                                                    <div className="mb-2 border-b border-slate-100 pb-1.5 font-extrabold text-slate-900 dark:border-slate-800 dark:text-white">
                                                        {pt.label} ({pt.key})
                                                    </div>
                                                    <div className="space-y-1 tabular-nums">
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-amber-600 dark:text-amber-400">
                                                                Costo
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.costo)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-sky-600 dark:text-sky-400">
                                                                Litros
                                                            </span>
                                                            <span className="font-bold">
                                                                {formatNumber(pt.litros, 2)} Lts
                                                            </span>
                                                        </div>
                                                        <div className="border-t border-slate-100 pt-1 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                            {formatNumber(pt.vuelos)} vuelos con recarga
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        }}
                                    />
                                    <Legend wrapperStyle={{ fontSize: '12px', paddingTop: '6px' }} />
                                    <Bar
                                        yAxisId="left"
                                        dataKey="costo"
                                        name="Costo (Bs.)"
                                        fill="#f59e0b"
                                        radius={[6, 6, 0, 0]}
                                        maxBarSize={34}
                                    />
                                    <Line
                                        yAxisId="right"
                                        type="monotone"
                                        dataKey="litros"
                                        name="Litros"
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

                {/* Top Routes Horizontal BarChart */}
                <Card className="xl:col-span-5">
                    <CardHeader
                        title="Top Rutas por Combustible"
                        subtitle={`${normalizedRoutes.length} rutas principales del período`}
                        icon={<BarChart3 className="h-4 w-4" />}
                        action={
                            <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setRouteMetric('costo')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        routeMetric === 'costo'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Costo (Bs.)
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setRouteMetric('litros')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        routeMetric === 'litros'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Litros
                                </button>
                            </div>
                        }
                    />
                    {normalizedRoutes.length === 0 ? (
                        <div className="p-12 text-center text-sm text-slate-500 dark:text-slate-400">
                            Sin rutas con movimiento en este rango.
                        </div>
                    ) : (
                        <div className="h-[340px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart
                                    data={normalizedRoutes}
                                    layout="vertical"
                                    margin={{ top: 4, right: 16, left: 4, bottom: 4 }}
                                >
                                    <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} horizontal={false} />
                                    <XAxis
                                        type="number"
                                        tick={{ fill: axisStroke, fontSize: 11 }}
                                        axisLine={false}
                                        tickLine={false}
                                        tickFormatter={(v) =>
                                            routeMetric === 'costo'
                                                ? formatBs(v, true).replace('Bs. ', '')
                                                : Number(v) >= 1000
                                                  ? `${(Number(v) / 1000).toFixed(0)}k`
                                                  : String(v)
                                        }
                                    />
                                    <YAxis
                                        type="category"
                                        dataKey="ruta"
                                        width={106}
                                        tick={{ fill: axisStroke, fontSize: 11, fontWeight: 700 }}
                                        axisLine={false}
                                        tickLine={false}
                                    />
                                    <Tooltip
                                        content={({ active, payload }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as RouteChartPoint;
                                            return (
                                                <div className="min-w-[205px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95">
                                                    <div className="mb-2 border-b border-slate-100 pb-1.5 font-extrabold text-slate-900 dark:border-slate-800 dark:text-white">
                                                        {pt.ruta}
                                                    </div>
                                                    <div className="space-y-1 tabular-nums">
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-amber-600 dark:text-amber-400">
                                                                Costo ({pt.share_costo}%)
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.costo)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-sky-600 dark:text-sky-400">
                                                                Litros
                                                            </span>
                                                            <span className="font-bold">
                                                                {formatNumber(pt.litros, 2)} Lts
                                                            </span>
                                                        </div>
                                                        <div className="flex justify-between gap-4 border-t border-slate-100 pt-1 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                            <span>{formatNumber(pt.vuelos)} vuelos</span>
                                                            <span>{formatNumber(pt.avg_litros, 1)} Lts/vlo</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        }}
                                    />
                                    <Bar
                                        dataKey="value"
                                        name={routeMetric === 'costo' ? 'Costo (Bs.)' : 'Litros'}
                                        fill={routeMetric === 'costo' ? '#f59e0b' : '#0284c7'}
                                        radius={[0, 6, 6, 0]}
                                        barSize={15}
                                    />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    )}
                </Card>
            </section>

            {/* Detailed Paginated Table */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Detalle de Recargas por Vuelo"
                    subtitle={`${formatNumber(registros.total)} registros en el período seleccionado`}
                    icon={<Flame className="h-4 w-4" />}
                    action={
                        <select
                            value={filters.per_page}
                            onChange={(e) => applyFilter({ per_page: Number(e.target.value), page: 1 })}
                            className="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value={15}>15 / pág</option>
                            <option value={25}>25 / pág</option>
                            <option value={50}>50 / pág</option>
                            <option value={100}>100 / pág</option>
                        </select>
                    }
                />

                {registros.data.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                        Sin registros de combustible para los filtros actuales.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3">N° Vuelo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Fecha / Hora</th>
                                    <th className="whitespace-nowrap px-3 py-3">Tipo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Ruta</th>
                                    <th className="whitespace-nowrap px-3 py-3">Recarga (ICAO)</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Litros</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Precio / Lt</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Total (Bs.)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {registros.data.map((r) => (
                                    <tr
                                        key={r.id}
                                        className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                    >
                                        <td className="whitespace-nowrap px-4 py-2.5 font-extrabold text-slate-900 dark:text-white">
                                            {r.numero_vuelo}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-slate-700 dark:text-slate-300">
                                            <span className="font-semibold">{r.fecha_fmt}</span>
                                            {r.hora_despegue && (
                                                <span className="ml-1.5 text-[10px] text-slate-400">
                                                    {r.hora_despegue}
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            <span
                                                className={cn(
                                                    'rounded-md px-2 py-0.5 text-[10px] font-bold capitalize',
                                                    TIPO_BADGE[r.tipo_vuelo] ??
                                                        'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                                )}
                                            >
                                                {r.tipo_vuelo}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-bold text-slate-800 dark:text-slate-200">
                                            {r.ruta_label}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            <span className="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                {r.recarga_icao}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-200">
                                            {formatNumber(r.litros, 2)} Lts
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right text-slate-500 dark:text-slate-400">
                                            Bs. {formatNumber(r.precio_por_litro, 2)}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-2.5 text-right font-extrabold text-amber-700 dark:text-amber-400">
                                            {formatBs(r.total_combustible)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {registros.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs dark:border-slate-800">
                        <span className="text-slate-500 dark:text-slate-400">
                            Página <strong>{registros.current_page}</strong> de <strong>{registros.last_page}</strong> ·{' '}
                            {registros.from}–{registros.to} de {formatNumber(registros.total)}
                        </span>
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                disabled={registros.current_page <= 1}
                                onClick={() => applyFilter({ page: registros.current_page - 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                                Anterior
                            </button>
                            <button
                                type="button"
                                disabled={registros.current_page >= registros.last_page}
                                onClick={() => applyFilter({ page: registros.current_page + 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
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
