import { useMemo, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Legend,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    Award,
    Banknote,
    BarChart3,
    Flame,
    Gauge,
    Package,
    Plane,
    Search,
    TrendingDown,
    TrendingUp,
    Users,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { AnalisisNav, PeriodFilterBar, type BasePeriodFilters } from '@/components/analisis/AnalisisNav';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber, formatPct } from '@/lib/format';

interface RouteKpiRow {
    ruta_id: number;
    ruta_label: string;
    flights_count: number;
    total_pax: number;
    cargo_peso: number;
    cargo_revenue: number;
    revenue: number;
    total_revenue: number;
    fuel_cost: number;
    net_profit: number;
    margin: number;
    avg_pax: number;
    factor_ocupacion: number;
    revenue_per_pax: number;
}

interface KpisPageProps {
    filters: BasePeriodFilters & {
        ruta: string;
        horario: string;
        tipo: string;
    };
    rangeLabel: { start: string; end: string };
    kpis: {
        total_pax: number;
        total_flights: number;
        total_occupancy: number;
        passenger_income: number;
        cargo_income: number;
        cargo_peso: number;
        total_income: number;
        total_fuel: number;
        net_profit: number;
        global_margin: number;
        avg_pax_flight: number;
        avg_rev_flight: number;
        yield: number;
        fuel_per_pax: number;
        best_route: string;
        best_route_profit: number;
        cargo_excluded: boolean;
    };
    routesData: RouteKpiRow[];
    rutas: { id: number; label: string }[];
}

export default function AnalisisKpis({ filters, rangeLabel, kpis, routesData, rutas }: KpisPageProps) {
    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [search, setSearch] = useState('');

    const applyFilter = (patch: Partial<KpisPageProps['filters']>) => {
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
        if (merged.horario) params.horario = merged.horario;
        if (merged.tipo && merged.tipo !== 'all') params.tipo = merged.tipo;

        router.get('/app/analisis/kpis', params, { preserveState: true, preserveScroll: true, replace: true });
    };

    const topRoutes = useMemo(() => routesData.slice(0, 12), [routesData]);

    const filteredRoutes = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return routesData;
        return routesData.filter((r) => r.ruta_label.toLowerCase().includes(q));
    }, [routesData, search]);

    return (
        <AppLayout
            title="Análisis y KPIs · Rentabilidad Comercial"
            subtitle={`Indicadores clave de rendimiento financiero y operativo · ${rangeLabel.start} — ${rangeLabel.end}`}
        >
            <Head title="KPIs Comerciales" />

            <AnalisisNav active="kpis" rangeLabel={rangeLabel} />

            <PeriodFilterBar
                filters={filters}
                onChange={(p) => applyFilter(p)}
                onReset={() => router.get('/app/analisis/kpis', {}, { replace: true })}
                extraFields={
                    <>
                        <div className="min-w-[180px]">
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
                        <div className="min-w-[155px]">
                            <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Horario
                            </label>
                            <select
                                value={filters.horario}
                                onChange={(e) => applyFilter({ horario: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value="">Todos los horarios</option>
                                <option value="morning">Mañana (06:00–11:59)</option>
                                <option value="afternoon">Tarde (12:00–17:59)</option>
                                <option value="evening">Noche (18:00–23:59)</option>
                                <option value="night">Madrugada (00:00–05:59)</option>
                            </select>
                        </div>
                        <div className="min-w-[140px]">
                            <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                Tipo Vuelo
                            </label>
                            <select
                                value={filters.tipo}
                                onChange={(e) => applyFilter({ tipo: e.target.value })}
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value="all">Comercial + Especial</option>
                                <option value="comercial">Solo Comercial</option>
                                <option value="especial">Solo Especial</option>
                            </select>
                        </div>
                    </>
                }
            />

            {/* Primary Financial KPIs */}
            <section className="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Ingresos Totales"
                    value={formatBs(kpis.total_income)}
                    subtext={`Pasajes ${formatBs(kpis.passenger_income, true)} · Carga ${formatBs(kpis.cargo_income, true)}`}
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Egreso Combustible"
                    value={formatBs(kpis.total_fuel)}
                    subtext={`Costo comb./PAX: ${formatBs(kpis.fuel_per_pax)}`}
                    tone="amber"
                    icon={<Flame className="h-5 w-5" />}
                />
                <KpiCard
                    label="Utilidad Operativa"
                    value={formatBs(kpis.net_profit)}
                    subtext={`Margen neto: ${formatPct(kpis.global_margin)}`}
                    badge={formatPct(kpis.global_margin)}
                    tone={kpis.net_profit >= 0 ? 'emerald' : 'rose'}
                    icon={kpis.net_profit >= 0 ? <TrendingUp className="h-5 w-5" /> : <TrendingDown className="h-5 w-5" />}
                />
                <KpiCard
                    label="Factor Ocupacional"
                    value={formatPct(kpis.total_occupancy)}
                    subtext={`${formatNumber(kpis.total_pax)} PAX · ${formatNumber(kpis.total_flights)} vuelos`}
                    tone={kpis.total_occupancy >= 70 ? 'emerald' : kpis.total_occupancy >= 50 ? 'sky' : 'amber'}
                    icon={<Gauge className="h-5 w-5" />}
                />
            </section>

            {/* Efficiency KPIs Strip */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Yield (Ingreso / PAX)"
                    value={formatBs(kpis.yield)}
                    subtext="Ingreso promedio por pasajero"
                    tone="sky"
                    icon={<Users className="h-4 w-4" />}
                />
                <KpiCard
                    label="Ingreso Prom. / Vuelo"
                    value={formatBs(kpis.avg_rev_flight)}
                    subtext={`Promedio: ${kpis.avg_pax_flight} PAX / vuelo`}
                    tone="indigo"
                    icon={<Plane className="h-4 w-4" />}
                />
                <KpiCard
                    label="Carga Prorrateada"
                    value={`${formatNumber(kpis.cargo_peso, 1)} Kg`}
                    subtext={kpis.cargo_excluded ? 'Excluida por filtro activo' : formatBs(kpis.cargo_income)}
                    tone="slate"
                    icon={<Package className="h-4 w-4" />}
                />
                <KpiCard
                    label="Ruta Más Rentable"
                    value={kpis.best_route}
                    subtext={`Utilidad: ${formatBs(kpis.best_route_profit)}`}
                    tone="emerald"
                    icon={<Award className="h-4 w-4" />}
                />
            </section>

            {/* Recharts Chart: Revenue vs Fuel vs Net Profit by Route */}
            <Card className="mb-6">
                <CardHeader
                    title="Ingresos, Combustible y Utilidad por Ruta (Top 12)"
                    subtitle="Ordenadas de mayor a menor utilidad operativa en Bolivianos"
                    icon={<BarChart3 className="h-4 w-4" />}
                />
                {topRoutes.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500">Sin rutas con movimiento en el período.</div>
                ) : (
                    <div className="h-[360px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={topRoutes} margin={{ top: 10, right: 16, left: 4, bottom: 20 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                <XAxis
                                    dataKey="ruta_label"
                                    tick={{ fill: axisStroke, fontSize: 10, fontWeight: 600 }}
                                    angle={-20}
                                    textAnchor="end"
                                    height={52}
                                    axisLine={false}
                                    tickLine={false}
                                />
                                <YAxis
                                    tick={{ fill: axisStroke, fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                    tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                    width={58}
                                />
                                <Tooltip
                                    content={({ active, payload }) => {
                                        if (!active || !payload?.length) return null;
                                        const pt = payload[0].payload as RouteKpiRow;
                                        return (
                                            <div className="min-w-[220px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                <div className="mb-2 border-b border-slate-100 pb-1.5 font-extrabold text-slate-900 dark:border-slate-800 dark:text-white">
                                                    {pt.ruta_label}
                                                </div>
                                                <div className="space-y-1 tabular-nums">
                                                    <div className="flex justify-between gap-4">
                                                        <span className="text-emerald-600 dark:text-emerald-400">Ingresos</span>
                                                        <span className="font-bold">{formatBs(pt.total_revenue)}</span>
                                                    </div>
                                                    <div className="flex justify-between gap-4">
                                                        <span className="text-amber-600 dark:text-amber-400">Combustible</span>
                                                        <span className="font-bold">{formatBs(pt.fuel_cost)}</span>
                                                    </div>
                                                    <div className="flex justify-between gap-4 font-extrabold">
                                                        <span className="text-sky-600 dark:text-sky-400">Utilidad ({pt.margin}%)</span>
                                                        <span>{formatBs(pt.net_profit)}</span>
                                                    </div>
                                                    <div className="border-t border-slate-100 pt-1 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                                        {pt.flights_count} vuelos · {formatNumber(pt.total_pax)} PAX · Ocup. {pt.factor_ocupacion}%
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    }}
                                />
                                <Legend wrapperStyle={{ fontSize: '12px' }} />
                                <Bar dataKey="total_revenue" name="Ingresos Totales" fill="#10b981" radius={[5, 5, 0, 0]} maxBarSize={24} />
                                <Bar dataKey="fuel_cost" name="Combustible" fill="#f59e0b" radius={[5, 5, 0, 0]} maxBarSize={24} />
                                <Bar dataKey="net_profit" name="Utilidad Neta" fill="#0284c7" radius={[5, 5, 0, 0]} maxBarSize={24} />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                )}
            </Card>

            {/* Full Route Profitability Table */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Rentabilidad Detallada por Ruta"
                    subtitle={`${filteredRoutes.length} rutas con actividad`}
                    icon={<BarChart3 className="h-4 w-4" />}
                    action={
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Buscar ruta..."
                                className="w-44 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    }
                />
                <div className="overflow-x-auto">
                    <table className="w-max min-w-full border-collapse text-left text-xs">
                        <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th className="whitespace-nowrap px-4 py-3">Ruta</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Vuelos</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">PAX</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Ocup.</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Pasajes</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Carga</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Combustible</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Utilidad Neta</th>
                                <th className="whitespace-nowrap px-4 py-3 text-right">Margen</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                            {filteredRoutes.map((r) => (
                                <tr key={r.ruta_id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td className="whitespace-nowrap px-4 py-2.5 font-extrabold text-slate-900 dark:text-white">
                                        {r.ruta_label}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 text-right">{r.flights_count}</td>
                                    <td className="whitespace-nowrap px-3 py-2.5 text-right font-semibold">
                                        {formatNumber(r.total_pax)}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 text-right font-semibold">
                                        {r.factor_ocupacion.toFixed(1)}%
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 text-right">
                                        {formatBs(r.revenue)}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 text-right text-slate-500 dark:text-slate-400">
                                        {r.cargo_revenue > 0 ? formatBs(r.cargo_revenue) : '—'}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-2.5 text-right text-amber-700 dark:text-amber-400">
                                        {formatBs(r.fuel_cost)}
                                    </td>
                                    <td
                                        className={cn(
                                            'whitespace-nowrap px-3 py-2.5 text-right font-extrabold',
                                            r.net_profit >= 0
                                                ? 'text-emerald-700 dark:text-emerald-400'
                                                : 'text-rose-600 dark:text-rose-400',
                                        )}
                                    >
                                        {formatBs(r.net_profit)}
                                    </td>
                                    <td className="whitespace-nowrap px-4 py-2.5 text-right font-bold">
                                        {formatPct(r.margin)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>
        </AppLayout>
    );
}
