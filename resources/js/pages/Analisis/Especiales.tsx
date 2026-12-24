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
import { Banknote, Flame, Sparkles, TrendingDown, TrendingUp } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { AnalisisNav, PeriodFilterBar, type BasePeriodFilters } from '@/components/analisis/AnalisisNav';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber, formatPct } from '@/lib/format';

interface SpecialFlightRow {
    id: number;
    numero_vuelo: string;
    fecha_fmt: string;
    ruta_label: string;
    pax: number;
    revenue: number;
    fuel_cost: number;
    net_profit: number;
    margin: number;
}

interface EspecialesPageProps {
    filters: BasePeriodFilters;
    rangeLabel: { start: string; end: string };
    kpis: {
        total_flights: number;
        total_pax: number;
        total_income: number;
        total_fuel: number;
        net_profit: number;
        margin: number;
        avg_revenue: number;
    };
    flightsData: SpecialFlightRow[];
}

export default function AnalisisEspeciales({ filters, rangeLabel, kpis, flightsData }: EspecialesPageProps) {
    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const applyFilter = (patch: Partial<BasePeriodFilters>) => {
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
        router.get('/app/analisis/especiales', params, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <AppLayout
            title="Análisis y KPIs · Vuelos Especiales"
            subtitle={`Rentabilidad individual y consolidada de vuelos especiales · ${rangeLabel.start} — ${rangeLabel.end}`}
        >
            <Head title="Vuelos Especiales" />

            <AnalisisNav active="especiales" rangeLabel={rangeLabel} />

            <PeriodFilterBar
                filters={filters}
                onChange={(p) => applyFilter(p)}
                onReset={() => router.get('/app/analisis/especiales', {}, { replace: true })}
            />

            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Vuelos Especiales"
                    value={formatNumber(kpis.total_flights)}
                    subtext={`${formatNumber(kpis.total_pax)} PAX transportados`}
                    tone="indigo"
                    icon={<Sparkles className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ingresos Totales"
                    value={formatBs(kpis.total_income)}
                    subtext={`Promedio: ${formatBs(kpis.avg_revenue)} / vuelo`}
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Combustible"
                    value={formatBs(kpis.total_fuel)}
                    subtext="Costo combustible vuelos especiales"
                    tone="amber"
                    icon={<Flame className="h-5 w-5" />}
                />
                <KpiCard
                    label="Utilidad Neta"
                    value={formatBs(kpis.net_profit)}
                    subtext={`Margen: ${formatPct(kpis.margin)}`}
                    badge={formatPct(kpis.margin)}
                    tone={kpis.net_profit >= 0 ? 'emerald' : 'rose'}
                    icon={kpis.net_profit >= 0 ? <TrendingUp className="h-5 w-5" /> : <TrendingDown className="h-5 w-5" />}
                />
            </section>

            {flightsData.length > 0 && (
                <Card className="mb-6">
                    <CardHeader
                        title="Ingresos vs. Combustible por Vuelo Especial"
                        subtitle="Comparativa de rentabilidad por operación especial"
                        icon={<Sparkles className="h-4 w-4" />}
                    />
                    <div className="h-[290px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={flightsData.slice(0, 15)} margin={{ top: 8, right: 16, left: 4, bottom: 0 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                <XAxis dataKey="numero_vuelo" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
                                <YAxis
                                    tick={{ fill: axisStroke, fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                    tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                    width={58}
                                />
                                <Tooltip />
                                <Legend wrapperStyle={{ fontSize: '12px' }} />
                                <Bar dataKey="revenue" name="Ingreso (Bs.)" fill="#10b981" radius={[5, 5, 0, 0]} maxBarSize={30} />
                                <Bar dataKey="fuel_cost" name="Combustible (Bs.)" fill="#f59e0b" radius={[5, 5, 0, 0]} maxBarSize={30} />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </Card>
            )}

            <Card className="overflow-hidden">
                <CardHeader
                    title="Detalle de Vuelos Especiales"
                    subtitle={`${flightsData.length} operaciones en el período`}
                    icon={<Sparkles className="h-4 w-4" />}
                />
                {flightsData.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500">
                        No existen vuelos especiales registrados en este período.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3">Fecha</th>
                                    <th className="whitespace-nowrap px-3 py-3">N° Vuelo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Ruta</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">PAX</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Ingreso</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Combustible</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Utilidad</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Margen</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {flightsData.map((f) => (
                                    <tr key={f.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                        <td className="whitespace-nowrap px-4 py-2.5 font-semibold">{f.fecha_fmt}</td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-extrabold text-sky-700 dark:text-sky-400">
                                            {f.numero_vuelo}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-bold">{f.ruta_label}</td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right">{f.pax}</td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-bold text-emerald-700 dark:text-emerald-400">
                                            {formatBs(f.revenue)}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right text-amber-700 dark:text-amber-400">
                                            {formatBs(f.fuel_cost)}
                                        </td>
                                        <td
                                            className={cn(
                                                'whitespace-nowrap px-3 py-2.5 text-right font-extrabold',
                                                f.net_profit >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400',
                                            )}
                                        >
                                            {formatBs(f.net_profit)}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-2.5 text-right font-bold">
                                            {formatPct(f.margin)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}
