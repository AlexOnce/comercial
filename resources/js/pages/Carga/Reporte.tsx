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
    Award,
    Banknote,
    BarChart3,
    Calendar,
    Edit3,
    Package,
    RotateCcw,
    Scale,
    Search,
    Sparkles,
    TrendingUp,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface MonthMeta {
    mes: number;
    short: string;
    name: string;
}

interface MatrixRow {
    origen: string;
    destino: string;
    ori_city: string;
    dst_city: string;
    label: string;
    months: Record<string, { peso: number; ingresos: number }>;
    total_peso: number;
    total_ingresos: number;
    bs_per_kg: number;
}

interface MonthlyChartPoint {
    mes: number;
    label: string;
    name: string;
    peso_kg: number;
    ingresos_bs: number;
    rutas: number;
    bs_per_kg: number;
}

interface TopRoutePoint {
    label: string;
    cities: string;
    peso_kg: number;
    ingresos_bs: number;
    bs_per_kg: number;
    share_bs: number;
    share_kg: number;
}

interface ReporteCargaProps {
    filters: {
        year: number;
        month: string;
        years: number[];
    };
    months: MonthMeta[];
    matrix: MatrixRow[];
    totalsByMonth: Record<string, { peso: number; ingresos: number }>;
    grandTotal: {
        peso: number;
        ingresos: number;
        bs_per_kg: number;
        rutas_count: number;
    };
    bestRoute: {
        label: string;
        cities: string;
        ingresos: number;
        peso: number;
        share_bs: number;
    } | null;
    monthlyChart: MonthlyChartPoint[];
    topRoutesChart: TopRoutePoint[];
}

const MESES_OPT = [
    { value: 'all', label: 'Todos los Meses' },
    { value: '1', label: 'Enero' },
    { value: '2', label: 'Febrero' },
    { value: '3', label: 'Marzo' },
    { value: '4', label: 'Abril' },
    { value: '5', label: 'Mayo' },
    { value: '6', label: 'Junio' },
    { value: '7', label: 'Julio' },
    { value: '8', label: 'Agosto' },
    { value: '9', label: 'Septiembre' },
    { value: '10', label: 'Octubre' },
    { value: '11', label: 'Noviembre' },
    { value: '12', label: 'Diciembre' },
];

export default function CargaReporte(props: ReporteCargaProps) {
    const {
        filters,
        months,
        matrix,
        totalsByMonth,
        grandTotal,
        bestRoute,
        monthlyChart,
        topRoutesChart,
    } = props;

    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [topMetric, setTopMetric] = useState<'ingresos' | 'peso'>('ingresos');
    const [matrixView, setMatrixView] = useState<'both' | 'ingresos' | 'peso'>('both');
    const [search, setSearch] = useState<string>('');

    const applyFilter = (nextYear: number, nextMonth: string) => {
        router.get(
            '/app/carga/reporte',
            { anio: nextYear, mes: nextMonth },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const filteredMatrix = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return matrix;
        return matrix.filter((r) =>
            `${r.origen} ${r.destino} ${r.ori_city} ${r.dst_city}`.toLowerCase().includes(q),
        );
    }, [matrix, search]);

    const normalizedTopRoutes = useMemo(() => {
        const sorted = [...topRoutesChart].sort((a, b) =>
            topMetric === 'ingresos' ? b.ingresos_bs - a.ingresos_bs : b.peso_kg - a.peso_kg,
        );
        return sorted.map((r) => ({
            ...r,
            value: topMetric === 'ingresos' ? r.ingresos_bs : r.peso_kg,
        }));
    }, [topRoutesChart, topMetric]);

    const editMonthLink =
        filters.month !== 'all'
            ? `/app/carga/registro?anio=${filters.year}&mes=${filters.month}`
            : `/app/carga/registro?anio=${filters.year}${months.length ? `&mes=${months[months.length - 1].mes}` : ''}`;

    const monthDisplayLabel = MESES_OPT.find((m) => m.value === filters.month)?.label ?? 'Todos los Meses';

    return (
        <AppLayout
            title="Control de Carga · Reporte Consolidado"
            subtitle={`Análisis por tramo único Origen → Destino · Gestión ${filters.year} (${monthDisplayLabel})`}
        >
            <Head title="Reporte de Carga" />

            {/* Sub-navigation pills */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href={editMonthLink}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Package className="h-3.5 w-3.5" />
                        Registro de Carga
                    </Link>
                    <Link
                        href={`/app/carga/reporte?anio=${filters.year}&mes=${filters.month}`}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <BarChart3 className="h-3.5 w-3.5" />
                        Reporte Carga
                    </Link>
                </div>

                <Link
                    href={editMonthLink}
                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-sky-700"
                >
                    <Edit3 className="h-3.5 w-3.5" />
                    Cargar / Editar Mes
                </Link>
            </div>

            {/* Filter bar */}
            <Card className="mb-6">
                <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                    <div className="flex flex-wrap items-center gap-2.5">
                        <span className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 dark:text-slate-400">
                            <Calendar className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                            Período:
                        </span>
                        <select
                            value={filters.year}
                            onChange={(e) => applyFilter(Number(e.target.value), filters.month)}
                            className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            {filters.years.map((y) => (
                                <option key={y} value={y}>
                                    Gestión {y}
                                </option>
                            ))}
                        </select>
                        <select
                            value={filters.month}
                            onChange={(e) => applyFilter(filters.year, e.target.value)}
                            className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            {MESES_OPT.map((m) => (
                                <option key={m.value} value={m.value}>
                                    {m.label}
                                </option>
                            ))}
                        </select>
                        {filters.month !== 'all' && (
                            <button
                                type="button"
                                onClick={() => applyFilter(filters.year, 'all')}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                <RotateCcw className="h-3 w-3" />
                                Ver todo el año
                            </button>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span className="rounded-lg bg-slate-100 px-2.5 py-1 dark:bg-slate-800">
                            Tramos activos:{' '}
                            <strong className="text-slate-900 dark:text-white">{grandTotal.rutas_count}</strong>
                        </span>
                        <span className="rounded-lg bg-slate-100 px-2.5 py-1 dark:bg-slate-800">
                            Meses con datos:{' '}
                            <strong className="text-slate-900 dark:text-white">{monthlyChart.length}</strong>
                        </span>
                    </div>
                </div>
            </Card>

            {/* 4 Executive KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Carga Total Transportada"
                    value={`${formatNumber(grandTotal.peso, 2)} Kg`}
                    subtext={`En ${grandTotal.rutas_count} tramos Origen → Destino`}
                    tone="sky"
                    icon={<Scale className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ingresos Totales por Carga"
                    value={formatBs(grandTotal.ingresos)}
                    subtext={`Gestión ${filters.year} · ${monthDisplayLabel}`}
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Tarifa Promedio Global"
                    value={`Bs. ${formatNumber(grandTotal.bs_per_kg, 2)} / Kg`}
                    subtext="Ingresos totales / Kilogramos totales"
                    tone="indigo"
                    icon={<Sparkles className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ruta Líder en Carga"
                    value={bestRoute ? bestRoute.label : 'N/A'}
                    subtext={
                        bestRoute
                            ? `${formatBs(bestRoute.ingresos)} (${bestRoute.share_bs}% del total)`
                            : 'Sin datos en el período'
                    }
                    tone="amber"
                    icon={<Award className="h-5 w-5" />}
                />
            </section>

            {/* 2 Interactive Recharts Charts */}
            <section className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                {/* Monthly Evolution ComposedChart */}
                <Card className="xl:col-span-7">
                    <CardHeader
                        title={`Evolución Mensual de Carga · Gestión ${filters.year}`}
                        subtitle="Ingresos en Bolivianos (barras) vs. Volumen en Kilogramos (línea)"
                        icon={<TrendingUp className="h-4 w-4" />}
                    />
                    {monthlyChart.length === 0 ? (
                        <div className="p-12 text-center text-sm text-slate-500 dark:text-slate-400">
                            Sin registros de carga para la gestión {filters.year}.
                        </div>
                    ) : (
                        <div className="h-[330px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <ComposedChart data={monthlyChart} margin={{ top: 10, right: 16, left: 4, bottom: 0 }}>
                                    <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                    <XAxis
                                        dataKey="label"
                                        tick={{ fill: axisStroke, fontSize: 11, fontWeight: 600 }}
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
                                            Number(v) >= 1000 ? `${(Number(v) / 1000).toFixed(0)}t` : `${v}kg`
                                        }
                                        width={46}
                                    />
                                    <Tooltip
                                        content={({ active, payload }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as MonthlyChartPoint;
                                            return (
                                                <div className="min-w-[205px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95">
                                                    <div className="mb-2 border-b border-slate-100 pb-1.5 font-extrabold text-slate-900 dark:border-slate-800 dark:text-white">
                                                        {pt.name} {filters.year}
                                                    </div>
                                                    <div className="space-y-1 tabular-nums">
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-emerald-600 dark:text-emerald-400">
                                                                Ingresos
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.ingresos_bs)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-sky-600 dark:text-sky-400">Peso</span>
                                                            <span className="font-bold">
                                                                {formatNumber(pt.peso_kg, 2)} Kg
                                                            </span>
                                                        </div>
                                                        <div className="mt-1.5 flex justify-between gap-4 border-t border-slate-100 pt-1.5 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                            <span>{pt.rutas} tramos activos</span>
                                                            <span>Bs. {formatNumber(pt.bs_per_kg, 2)}/Kg</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        }}
                                    />
                                    <Legend wrapperStyle={{ fontSize: '12px', paddingTop: '6px' }} />
                                    <Bar
                                        yAxisId="left"
                                        dataKey="ingresos_bs"
                                        name="Ingresos (Bs.)"
                                        fill="#10b981"
                                        radius={[6, 6, 0, 0]}
                                        maxBarSize={36}
                                    />
                                    <Line
                                        yAxisId="right"
                                        type="monotone"
                                        dataKey="peso_kg"
                                        name="Peso (Kg)"
                                        stroke="#0284c7"
                                        strokeWidth={2.75}
                                        dot={{ r: 4, fill: '#0284c7' }}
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
                        title="Top Tramos Origen → Destino"
                        subtitle={`${normalizedTopRoutes.length} tramos principales del período`}
                        icon={<BarChart3 className="h-4 w-4" />}
                        action={
                            <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setTopMetric('ingresos')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                        topMetric === 'ingresos'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Ingresos
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setTopMetric('peso')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                        topMetric === 'peso'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Peso (Kg)
                                </button>
                            </div>
                        }
                    />
                    {normalizedTopRoutes.length === 0 ? (
                        <div className="p-12 text-center text-sm text-slate-500 dark:text-slate-400">
                            Sin tramos con movimiento en este período.
                        </div>
                    ) : (
                        <div className="h-[330px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart
                                    data={normalizedTopRoutes}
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
                                            topMetric === 'ingresos'
                                                ? formatBs(v, true).replace('Bs. ', '')
                                                : Number(v) >= 1000
                                                  ? `${(Number(v) / 1000).toFixed(0)}k`
                                                  : String(v)
                                        }
                                    />
                                    <YAxis
                                        type="category"
                                        dataKey="label"
                                        width={92}
                                        tick={{ fill: axisStroke, fontSize: 11, fontWeight: 700 }}
                                        axisLine={false}
                                        tickLine={false}
                                    />
                                    <Tooltip
                                        content={({ active, payload }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as TopRoutePoint;
                                            return (
                                                <div className="min-w-[205px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95">
                                                    <div className="font-extrabold text-slate-900 dark:text-white">
                                                        {pt.label}
                                                    </div>
                                                    <div className="mb-2 border-b border-slate-100 pb-1.5 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                        {pt.cities}
                                                    </div>
                                                    <div className="space-y-1 tabular-nums">
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-emerald-600 dark:text-emerald-400">
                                                                Ingresos ({pt.share_bs}%)
                                                            </span>
                                                            <span className="font-bold">{formatBs(pt.ingresos_bs)}</span>
                                                        </div>
                                                        <div className="flex justify-between gap-4">
                                                            <span className="text-sky-600 dark:text-sky-400">
                                                                Peso ({pt.share_kg}%)
                                                            </span>
                                                            <span className="font-bold">
                                                                {formatNumber(pt.peso_kg, 2)} Kg
                                                            </span>
                                                        </div>
                                                        <div className="flex justify-between gap-4 border-t border-slate-100 pt-1 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                            <span>Tarifa promedio</span>
                                                            <span>Bs. {formatNumber(pt.bs_per_kg, 2)}/Kg</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        }}
                                    />
                                    <Bar
                                        dataKey="value"
                                        name={topMetric === 'ingresos' ? 'Ingresos (Bs.)' : 'Peso (Kg)'}
                                        fill={topMetric === 'ingresos' ? '#10b981' : '#0284c7'}
                                        radius={[0, 6, 6, 0]}
                                        barSize={16}
                                    />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    )}
                </Card>
            </section>

            {/* Full Origin -> Destination Monthly Matrix */}
            <Card className="overflow-hidden">
                <CardHeader
                    title={`Matriz Mensual de Carga · Gestión ${filters.year}`}
                    subtitle="Solo tramos Origen → Destino con registros (clic en el mes para editar sus valores)"
                    icon={<Package className="h-4 w-4" />}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Buscar ruta..."
                                    className="w-40 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                />
                            </div>
                            <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setMatrixView('both')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        matrixView === 'both'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Ambos
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setMatrixView('ingresos')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        matrixView === 'ingresos'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Ingresos
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setMatrixView('peso')}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        matrixView === 'peso'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    Peso
                                </button>
                            </div>
                        </div>
                    }
                />

                {filteredMatrix.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                        No se encontraron datos de carga registrados para los filtros seleccionados.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse text-left text-[11px]">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/80 dark:text-slate-400">
                                <tr>
                                    <th
                                        rowSpan={matrixView === 'both' ? 2 : 1}
                                        className="sticky left-0 z-20 min-w-[180px] border-r border-slate-200 bg-slate-50 px-4 py-2.5 dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        Origen → Destino
                                    </th>
                                    {months.map((m) => (
                                        <th
                                            key={m.mes}
                                            colSpan={matrixView === 'both' ? 2 : 1}
                                            className="border-r border-slate-200 px-2 py-2 text-center dark:border-slate-700"
                                        >
                                            <Link
                                                href={`/app/carga/registro?anio=${filters.year}&mes=${m.mes}`}
                                                title={`Editar carga de ${m.name} ${filters.year}`}
                                                className="inline-block rounded-md px-2 py-0.5 text-sky-700 transition-colors hover:bg-sky-100 dark:text-sky-400 dark:hover:bg-sky-950"
                                            >
                                                {m.name}
                                            </Link>
                                        </th>
                                    ))}
                                    <th
                                        colSpan={matrixView === 'both' ? 3 : 2}
                                        className="sticky right-0 z-20 border-l border-slate-300 bg-slate-100 px-3 py-2 text-center text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        Totales
                                    </th>
                                </tr>
                                {matrixView === 'both' && (
                                    <tr className="border-t border-slate-200 bg-slate-100/70 text-[9px] dark:border-slate-700 dark:bg-slate-800/60">
                                        {months.map((m) => (
                                            <th
                                                key={`${m.mes}-sub`}
                                                colSpan={2}
                                                className="border-r border-slate-200 p-0 dark:border-slate-700"
                                            >
                                                <div className="grid grid-cols-2">
                                                    <span className="border-r border-slate-200/70 px-2 py-1.5 text-right dark:border-slate-700">
                                                        Kg
                                                    </span>
                                                    <span className="px-2 py-1.5 text-right text-emerald-700 dark:text-emerald-400">
                                                        Bs.
                                                    </span>
                                                </div>
                                            </th>
                                        ))}
                                        <th className="border-l border-slate-300 bg-slate-100 px-2.5 py-1.5 text-right dark:border-slate-700 dark:bg-slate-800">
                                            Peso Kg
                                        </th>
                                        <th className="bg-slate-100 px-2.5 py-1.5 text-right text-emerald-700 dark:bg-slate-800 dark:text-emerald-400">
                                            Ingresos Bs.
                                        </th>
                                        <th className="bg-slate-100 px-2.5 py-1.5 text-right dark:bg-slate-800">
                                            Bs./Kg
                                        </th>
                                    </tr>
                                )}
                            </thead>

                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {filteredMatrix.map((row) => (
                                    <tr
                                        key={row.label}
                                        className="hover:bg-sky-50/40 dark:hover:bg-sky-950/20"
                                    >
                                        <td className="sticky left-0 z-10 border-r border-slate-200 bg-white px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900">
                                            <div className="font-extrabold text-slate-900 dark:text-white">
                                                {row.label}
                                            </div>
                                            <div className="text-[10px] text-slate-500 dark:text-slate-400">
                                                {row.ori_city} → {row.dst_city}
                                            </div>
                                        </td>

                                        {months.map((m) => {
                                            const cell = row.months[String(m.mes)] ?? { peso: 0, ingresos: 0 };
                                            if (matrixView === 'both') {
                                                return (
                                                    <td
                                                        key={m.mes}
                                                        colSpan={2}
                                                        className="border-r border-slate-100 p-0 dark:border-slate-800/60"
                                                    >
                                                        <div className="grid grid-cols-2">
                                                            <span
                                                                className={cn(
                                                                    'border-r border-slate-100 px-2 py-2.5 text-right dark:border-slate-800/60',
                                                                    cell.peso > 0
                                                                        ? 'text-slate-700 dark:text-slate-300'
                                                                        : 'text-slate-300 dark:text-slate-700',
                                                                )}
                                                            >
                                                                {cell.peso > 0 ? formatNumber(cell.peso, 1) : '—'}
                                                            </span>
                                                            <span
                                                                className={cn(
                                                                    'px-2 py-2.5 text-right',
                                                                    cell.ingresos > 0
                                                                        ? 'font-semibold text-emerald-700 dark:text-emerald-400'
                                                                        : 'text-slate-300 dark:text-slate-700',
                                                                )}
                                                            >
                                                                {cell.ingresos > 0
                                                                    ? formatNumber(cell.ingresos, 2)
                                                                    : '—'}
                                                            </span>
                                                        </div>
                                                    </td>
                                                );
                                            }
                                            const val = matrixView === 'ingresos' ? cell.ingresos : cell.peso;
                                            return (
                                                <td
                                                    key={m.mes}
                                                    className={cn(
                                                        'border-r border-slate-100 px-2.5 py-2.5 text-right dark:border-slate-800/60',
                                                        val > 0
                                                            ? matrixView === 'ingresos'
                                                                ? 'font-semibold text-emerald-700 dark:text-emerald-400'
                                                                : 'font-semibold text-slate-800 dark:text-slate-200'
                                                            : 'text-slate-300 dark:text-slate-700',
                                                    )}
                                                >
                                                    {val > 0
                                                        ? formatNumber(val, matrixView === 'ingresos' ? 2 : 1)
                                                        : '—'}
                                                </td>
                                            );
                                        })}

                                        {matrixView === 'both' ? (
                                            <>
                                                <td className="border-l border-slate-200 bg-slate-50/80 px-2.5 py-2.5 text-right font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800/40 dark:text-slate-100">
                                                    {formatNumber(row.total_peso, 2)}
                                                </td>
                                                <td className="bg-slate-50/80 px-2.5 py-2.5 text-right font-extrabold text-emerald-700 dark:bg-slate-800/40 dark:text-emerald-400">
                                                    {formatBs(row.total_ingresos)}
                                                </td>
                                                <td className="bg-slate-50/80 px-2.5 py-2.5 text-right text-slate-500 dark:bg-slate-800/40 dark:text-slate-400">
                                                    {formatNumber(row.bs_per_kg, 2)}
                                                </td>
                                            </>
                                        ) : (
                                            <>
                                                <td className="border-l border-slate-200 bg-slate-50/80 px-3 py-2.5 text-right font-extrabold text-slate-900 dark:border-slate-700 dark:bg-slate-800/40 dark:text-white">
                                                    {matrixView === 'ingresos'
                                                        ? formatBs(row.total_ingresos)
                                                        : `${formatNumber(row.total_peso, 2)} Kg`}
                                                </td>
                                                <td className="bg-slate-50/80 px-2.5 py-2.5 text-right text-slate-500 dark:bg-slate-800/40 dark:text-slate-400">
                                                    Bs. {formatNumber(row.bs_per_kg, 2)}/Kg
                                                </td>
                                            </>
                                        )}
                                    </tr>
                                ))}
                            </tbody>

                            <tfoot className="border-t-2 border-slate-300 bg-slate-100 font-black tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                <tr>
                                    <td className="sticky left-0 z-20 border-r border-slate-300 bg-slate-100 px-4 py-3 text-xs uppercase dark:border-slate-700 dark:bg-slate-800">
                                        Totales
                                    </td>
                                    {months.map((m) => {
                                        const t = totalsByMonth[String(m.mes)] ?? { peso: 0, ingresos: 0 };
                                        if (matrixView === 'both') {
                                            return (
                                                <td
                                                    key={m.mes}
                                                    colSpan={2}
                                                    className="border-r border-slate-200 p-0 dark:border-slate-700"
                                                >
                                                    <div className="grid grid-cols-2">
                                                        <span className="border-r border-slate-200 px-2 py-3 text-right dark:border-slate-700">
                                                            {t.peso > 0 ? formatNumber(t.peso, 1) : '—'}
                                                        </span>
                                                        <span className="px-2 py-3 text-right text-emerald-700 dark:text-emerald-400">
                                                            {t.ingresos > 0 ? formatNumber(t.ingresos, 2) : '—'}
                                                        </span>
                                                    </div>
                                                </td>
                                            );
                                        }
                                        return (
                                            <td
                                                key={m.mes}
                                                className="border-r border-slate-200 px-2.5 py-3 text-right dark:border-slate-700"
                                            >
                                                {matrixView === 'ingresos'
                                                    ? t.ingresos > 0
                                                        ? formatBs(t.ingresos)
                                                        : '—'
                                                    : t.peso > 0
                                                      ? formatNumber(t.peso, 1)
                                                      : '—'}
                                            </td>
                                        );
                                    })}
                                    {matrixView === 'both' ? (
                                        <>
                                            <td className="border-l border-slate-300 px-2.5 py-3 text-right dark:border-slate-700">
                                                {formatNumber(grandTotal.peso, 2)}
                                            </td>
                                            <td className="bg-emerald-600 px-2.5 py-3 text-right text-white">
                                                {formatBs(grandTotal.ingresos)}
                                            </td>
                                            <td className="px-2.5 py-3 text-right">
                                                {formatNumber(grandTotal.bs_per_kg, 2)}
                                            </td>
                                        </>
                                    ) : (
                                        <>
                                            <td className="border-l border-slate-300 bg-emerald-600 px-3 py-3 text-right text-white dark:border-slate-700">
                                                {matrixView === 'ingresos'
                                                    ? formatBs(grandTotal.ingresos)
                                                    : `${formatNumber(grandTotal.peso, 2)} Kg`}
                                            </td>
                                            <td className="px-2.5 py-3 text-right">
                                                Bs. {formatNumber(grandTotal.bs_per_kg, 2)}/Kg
                                            </td>
                                        </>
                                    )}
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}
