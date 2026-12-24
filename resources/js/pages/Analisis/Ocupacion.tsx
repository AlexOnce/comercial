import { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Area,
    AreaChart,
    Bar,
    BarChart,
    CartesianGrid,
    ReferenceLine,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { ChevronLeft, ChevronRight, Clock, Gauge, Plane, TrendingUp, Users } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { AnalisisNav, PeriodFilterBar, type BasePeriodFilters } from '@/components/analisis/AnalisisNav';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatNumber, formatPct } from '@/lib/format';

interface TrendPoint {
    key: string;
    label: string;
    flights: number;
    asientos: number;
    capacidad: number;
    ocupacion_pct: number;
}

interface RouteOccPoint {
    ruta_id: number;
    ruta_label: string;
    flights_count: number;
    asientos: number;
    capacity: number;
    factor_ocupacion: number;
}

interface HourlyPoint {
    hora: string;
    flights_count: number;
    asientos: number;
    capacity: number;
    factor_ocupacion: number;
}

interface VueloOccRow {
    id: number;
    numero_vuelo: string;
    fecha: string;
    fecha_fmt: string;
    hora: string;
    ruta_label: string;
    propios: number;
    infantes: number;
    desglose_txt: string;
    transito: number;
    detalle_transito: string;
    asientos: number;
    factor_ocupacion: number;
}

interface OcupacionPageProps {
    filters: BasePeriodFilters & { ruta: string };
    rangeLabel: { start: string; end: string; group_monthly: boolean };
    kpis: {
        global_occupancy: number;
        total_flights: number;
        total_asientos: number;
        total_capacity: number;
        total_propios: number;
        total_infantes: number;
        total_transito: number;
    };
    trendChart: TrendPoint[];
    routesData: RouteOccPoint[];
    hourlyChart: HourlyPoint[];
    vuelosDetalle: VueloOccRow[];
    rutas: { id: number; label: string }[];
}

export default function AnalisisOcupacion(props: OcupacionPageProps) {
    const { filters, rangeLabel, kpis, trendChart, routesData, hourlyChart, vuelosDetalle, rutas } = props;
    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [page, setPage] = useState(1);
    const perPage = 25;

    const applyFilter = (patch: Partial<OcupacionPageProps['filters']>) => {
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
        setPage(1);
        router.get('/app/analisis/ocupacion', params, { preserveState: true, preserveScroll: true, replace: true });
    };

    const totalPages = Math.max(1, Math.ceil(vuelosDetalle.length / perPage));
    const safePage = Math.min(page, totalPages);
    const pagedVuelos = useMemo(
        () => vuelosDetalle.slice((safePage - 1) * perPage, safePage * perPage),
        [vuelosDetalle, safePage],
    );

    const occTone = kpis.global_occupancy >= 70 ? 'emerald' : kpis.global_occupancy >= 50 ? 'sky' : 'amber';

    return (
        <AppLayout
            title="Análisis y KPIs · Factor Ocupacional"
            subtitle="Asientos físicos ocupados (Propios sin INF + Tránsito sentado / 70 asientos)"
        >
            <Head title="Factor Ocupacional" />

            <AnalisisNav active="ocupacion" rangeLabel={rangeLabel} />

            <PeriodFilterBar
                filters={filters}
                onChange={(p) => applyFilter(p)}
                onReset={() => router.get('/app/analisis/ocupacion', {}, { replace: true })}
                extraFields={
                    <div className="min-w-[180px]">
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Tramo Físico
                        </label>
                        <select
                            value={filters.ruta}
                            onChange={(e) => applyFilter({ ruta: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="">Todas (excl. LPB↔CBB, CIJ↔VVI)</option>
                            {rutas.map((r) => (
                                <option key={r.id} value={String(r.id)}>
                                    {r.label}
                                </option>
                            ))}
                        </select>
                    </div>
                }
            />

            {/* 4 KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Factor Ocupacional Global"
                    value={formatPct(kpis.global_occupancy)}
                    subtext={`Meta operativa: 70.0%`}
                    badge="Base 70"
                    tone={occTone}
                    icon={<Gauge className="h-5 w-5" />}
                />
                <KpiCard
                    label="Asientos Ocupados"
                    value={formatNumber(kpis.total_asientos)}
                    subtext={`De ${formatNumber(kpis.total_capacity)} ofertados (${formatNumber(kpis.total_flights)} vuelos)`}
                    tone="sky"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Propios (y Excl. INF)"
                    value={formatNumber(kpis.total_propios)}
                    subtext={`${formatNumber(kpis.total_infantes)} INF excluidos de asientos`}
                    tone="indigo"
                    icon={<Users className="h-5 w-5" />}
                />
                <KpiCard
                    label="En Tránsito (Sentados)"
                    value={formatNumber(kpis.total_transito)}
                    subtext="Sumados a ocupación física del tramo"
                    tone="amber"
                    icon={<Users className="h-5 w-5" />}
                />
            </section>

            {/* Charts Row 1: Trend + By Route */}
            <section className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                <Card className="xl:col-span-7">
                    <CardHeader
                        title={
                            rangeLabel.group_monthly
                                ? 'Tendencia Mensual de Factor Ocupacional'
                                : 'Tendencia Diaria de Factor Ocupacional'
                        }
                        subtitle="Línea de referencia verde en meta 70%"
                        icon={<TrendingUp className="h-4 w-4" />}
                    />
                    <div className="h-[310px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <AreaChart data={trendChart} margin={{ top: 10, right: 16, left: 0, bottom: 0 }}>
                                <defs>
                                    <linearGradient id="occGrad2" x1="0" y1="0" x2="0" y2="1">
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
                                    width={42}
                                />
                                <Tooltip
                                    content={({ active, payload }) => {
                                        if (!active || !payload?.length) return null;
                                        const pt = payload[0].payload as TrendPoint;
                                        return (
                                            <div className="rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                <div className="font-extrabold text-slate-900 dark:text-white">{pt.key}</div>
                                                <div className="mt-1 font-black text-sky-600 dark:text-sky-400">
                                                    Ocupación: {pt.ocupacion_pct}%
                                                </div>
                                                <div className="text-[11px] text-slate-500 dark:text-slate-400">
                                                    {formatNumber(pt.asientos)} / {formatNumber(pt.capacidad)} asientos ({pt.flights} vuelos)
                                                </div>
                                            </div>
                                        );
                                    }}
                                />
                                <ReferenceLine y={70} stroke="#10b981" strokeDasharray="5 5" />
                                <Area
                                    type="monotone"
                                    dataKey="ocupacion_pct"
                                    name="Ocupación %"
                                    stroke="#0284c7"
                                    strokeWidth={2.5}
                                    fill="url(#occGrad2)"
                                    dot={{ r: 3, fill: '#0284c7' }}
                                />
                            </AreaChart>
                        </ResponsiveContainer>
                    </div>
                </Card>

                <Card className="xl:col-span-5">
                    <CardHeader
                        title="Factor Ocupacional por Ruta Física"
                        subtitle="Ordenado de mayor a menor ocupación"
                        icon={<Gauge className="h-4 w-4" />}
                    />
                    <div className="h-[310px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={routesData.slice(0, 10)} layout="vertical" margin={{ top: 4, right: 16, left: 4, bottom: 4 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} horizontal={false} />
                                <XAxis type="number" domain={[0, 100]} tick={{ fill: axisStroke, fontSize: 11 }} tickFormatter={(v) => `${v}%`} axisLine={false} tickLine={false} />
                                <YAxis type="category" dataKey="ruta_label" width={92} tick={{ fill: axisStroke, fontSize: 11, fontWeight: 700 }} axisLine={false} tickLine={false} />
                                <Tooltip
                                    content={({ active, payload }) => {
                                        if (!active || !payload?.length) return null;
                                        const pt = payload[0].payload as RouteOccPoint;
                                        return (
                                            <div className="rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                <div className="font-extrabold text-slate-900 dark:text-white">{pt.ruta_label}</div>
                                                <div className="mt-1 font-black text-emerald-600 dark:text-emerald-400">
                                                    {pt.factor_ocupacion}% ({pt.asientos}/{pt.capacity})
                                                </div>
                                                <div className="text-[11px] text-slate-500">{pt.flights_count} vuelos físicos</div>
                                            </div>
                                        );
                                    }}
                                />
                                <ReferenceLine x={70} stroke="#10b981" strokeDasharray="4 4" />
                                <Bar dataKey="factor_ocupacion" name="Ocupación %" fill="#0284c7" radius={[0, 6, 6, 0]} barSize={16} />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </Card>
            </section>

            {/* Hourly Breakdown Chart */}
            <Card className="mb-6">
                <CardHeader
                    title="Factor Ocupacional por Franja Horaria de Despegue"
                    subtitle="Identifica las horas pico y horarios con menor ocupación"
                    icon={<Clock className="h-4 w-4" />}
                />
                <div className="h-[240px] w-full p-4">
                    <ResponsiveContainer width="100%" height="100%">
                        <BarChart data={hourlyChart} margin={{ top: 8, right: 16, left: 0, bottom: 0 }}>
                            <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                            <XAxis dataKey="hora" tick={{ fill: axisStroke, fontSize: 11, fontWeight: 600 }} axisLine={false} tickLine={false} />
                            <YAxis domain={[0, 100]} tick={{ fill: axisStroke, fontSize: 11 }} tickFormatter={(v) => `${v}%`} axisLine={false} tickLine={false} width={42} />
                            <Tooltip
                                content={({ active, payload }) => {
                                    if (!active || !payload?.length) return null;
                                    const pt = payload[0].payload as HourlyPoint;
                                    return (
                                        <div className="rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                            <div className="font-extrabold">Hora {pt.hora}</div>
                                            <div className="mt-1 font-bold text-indigo-600 dark:text-indigo-400">
                                                Ocupación: {pt.factor_ocupacion}%
                                            </div>
                                            <div className="text-[11px] text-slate-500">
                                                {pt.flights_count} vuelos · {pt.asientos}/{pt.capacity} asientos
                                            </div>
                                        </div>
                                    );
                                }}
                            />
                            <ReferenceLine y={70} stroke="#10b981" strokeDasharray="4 4" />
                            <Bar dataKey="factor_ocupacion" name="Ocupación %" fill="#6366f1" radius={[6, 6, 0, 0]} maxBarSize={32} />
                        </BarChart>
                    </ResponsiveContainer>
                </div>
            </Card>

            {/* Detailed Flights Table */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Detalle por Vuelo Físico"
                    subtitle={`${formatNumber(vuelosDetalle.length)} vuelos comerciales analizados`}
                    icon={<Plane className="h-4 w-4" />}
                />
                <div className="overflow-x-auto">
                    <table className="w-max min-w-full border-collapse text-left text-xs">
                        <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th className="whitespace-nowrap px-4 py-3">Fecha / Hora</th>
                                <th className="whitespace-nowrap px-3 py-3">Vuelo</th>
                                <th className="whitespace-nowrap px-3 py-3">Tramo Físico</th>
                                <th className="px-3 py-3">Propios / Desglose</th>
                                <th className="whitespace-nowrap px-3 py-3">Tránsito</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Asientos</th>
                                <th className="whitespace-nowrap px-4 py-3 text-right">Factor Ocup.</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                            {pagedVuelos.map((v) => (
                                <tr key={v.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td className="whitespace-nowrap px-4 py-2.5">
                                        <span className="font-semibold text-slate-800 dark:text-slate-200">{v.fecha_fmt}</span>
                                        <span className="ml-1.5 text-[10px] text-slate-400">{v.hora}</span>
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 font-extrabold text-sky-700 dark:text-sky-400">
                                        <Link href={`/app/pasajeros/registro?fecha=${v.fecha}&vuelo=${v.id}`} className="hover:underline">
                                            {v.numero_vuelo}
                                        </Link>
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 font-bold">{v.ruta_label}</td>
                                    <td className="px-3 py-2.5">
                                        <span className="font-bold">{v.propios}</span>
                                        {v.infantes > 0 && (
                                            <span className="ml-1 text-[10px] font-bold text-indigo-600 dark:text-indigo-400">
                                                ({v.infantes} INF)
                                            </span>
                                        )}
                                        {v.desglose_txt && (
                                            <div className="text-[10px] text-slate-400">{v.desglose_txt}</div>
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5">
                                        {v.transito > 0 ? (
                                            <span className="font-bold text-amber-700 dark:text-amber-400">
                                                +{v.transito} {v.detalle_transito ? `(${v.detalle_transito})` : ''}
                                            </span>
                                        ) : (
                                            <span className="text-slate-300">—</span>
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 text-right font-bold">{v.asientos} / 70</td>
                                    <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                        <span
                                            className={cn(
                                                'rounded-lg px-2 py-0.5 font-extrabold',
                                                v.factor_ocupacion >= 70
                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                    : v.factor_ocupacion >= 50
                                                      ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
                                                      : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                            )}
                                        >
                                            {v.factor_ocupacion.toFixed(1)}%
                                        </span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {totalPages > 1 && (
                    <div className="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-xs dark:border-slate-800">
                        <span className="text-slate-500">
                            Página <strong>{safePage}</strong> de <strong>{totalPages}</strong>
                        </span>
                        <div className="flex gap-1.5">
                            <button
                                type="button"
                                disabled={safePage <= 1}
                                onClick={() => setPage((p) => Math.max(1, p - 1))}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold disabled:opacity-40 dark:border-slate-700"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                                Anterior
                            </button>
                            <button
                                type="button"
                                disabled={safePage >= totalPages}
                                onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold disabled:opacity-40 dark:border-slate-700"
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
