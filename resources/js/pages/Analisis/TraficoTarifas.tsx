import { useMemo, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { Award, BarChart3, Gauge, Plane, Tag, Users } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { AnalisisNav, PeriodFilterBar, type BasePeriodFilters } from '@/components/analisis/AnalisisNav';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatNumber, formatPct } from '@/lib/format';

interface RouteTraffic {
    ruta_label: string;
    flights_count: number;
    total_pax: number;
    avg_pax: number;
    factor_ocupacion: number;
}

interface DistItem {
    nombre: string;
    cantidad: number;
    porcentaje: number;
}

interface TraficoTarifasProps {
    filters: BasePeriodFilters & { tipo: string };
    rangeLabel: { start: string; end: string };
    kpis: {
        total_pax: number;
        total_vuelos: number;
        total_occupancy: number;
        avg_pax: number;
        top_route: string;
        top_group: string;
    };
    routesData: RouteTraffic[];
    gruposDist: DistItem[];
    tiposDist: DistItem[];
}

export default function AnalisisTraficoTarifas({
    filters,
    rangeLabel,
    kpis,
    routesData,
    gruposDist,
    tiposDist,
}: TraficoTarifasProps) {
    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [routeMetric, setRouteMetric] = useState<'total_pax' | 'avg_pax' | 'factor_ocupacion'>('total_pax');

    const applyFilter = (patch: Partial<TraficoTarifasProps['filters']>) => {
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
        if (merged.tipo && merged.tipo !== 'all') params.tipo = merged.tipo;
        router.get('/app/analisis/trafico-tarifas', params, { preserveState: true, preserveScroll: true, replace: true });
    };

    const routeChartData = useMemo(() => {
        return routesData.slice(0, 12).map((r) => ({
            ...r,
            value:
                routeMetric === 'total_pax'
                    ? r.total_pax
                    : routeMetric === 'avg_pax'
                      ? r.avg_pax
                      : r.factor_ocupacion,
        }));
    }, [routesData, routeMetric]);

    return (
        <AppLayout
            title="Análisis y KPIs · Tráfico y Preferencias Tarifarias"
            subtitle={`Afluencia de pasajeros por ruta, familias tarifarias y categorías · ${rangeLabel.start} — ${rangeLabel.end}`}
        >
            <Head title="Tráfico y Tarifas" />

            <AnalisisNav active="trafico" rangeLabel={rangeLabel} />

            <PeriodFilterBar
                filters={filters}
                onChange={(p) => applyFilter(p)}
                onReset={() => router.get('/app/analisis/trafico-tarifas', {}, { replace: true })}
                extraFields={
                    <div className="min-w-[160px]">
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Tipo de Vuelo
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
                }
            />

            {/* 4 KPIs */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Total Pasajeros"
                    value={formatNumber(kpis.total_pax)}
                    subtext={`Promedio: ${kpis.avg_pax} PAX / vuelo`}
                    tone="sky"
                    icon={<Users className="h-5 w-5" />}
                />
                <KpiCard
                    label="Vuelos Analizados"
                    value={formatNumber(kpis.total_vuelos)}
                    subtext={`Factor ocupacional: ${formatPct(kpis.total_occupancy)}`}
                    tone="indigo"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ruta Mayor Tráfico"
                    value={kpis.top_route}
                    subtext="Mayor volumen de pasajeros"
                    tone="emerald"
                    icon={<Award className="h-5 w-5" />}
                />
                <KpiCard
                    label="Grupo Tarifario Líder"
                    value={kpis.top_group}
                    subtext="Familia más vendida"
                    tone="amber"
                    icon={<Tag className="h-5 w-5" />}
                />
            </section>

            {/* Route Traffic Chart */}
            <Card className="mb-6">
                <CardHeader
                    title="Afluencia de Pasajeros por Ruta (Top 12)"
                    subtitle="Alterna entre PAX Total, Promedio por Vuelo y Ocupación %"
                    icon={<BarChart3 className="h-4 w-4" />}
                    action={
                        <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                            {(
                                [
                                    ['total_pax', 'PAX Total'],
                                    ['avg_pax', 'Prom./Vlo'],
                                    ['factor_ocupacion', 'Ocup. %'],
                                ] as const
                            ).map(([k, lbl]) => (
                                <button
                                    key={k}
                                    type="button"
                                    onClick={() => setRouteMetric(k)}
                                    className={cn(
                                        'rounded-lg px-2.5 py-1 font-semibold',
                                        routeMetric === k
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-500 dark:text-slate-400',
                                    )}
                                >
                                    {lbl}
                                </button>
                            ))}
                        </div>
                    }
                />
                <div className="h-[320px] w-full p-4">
                    <ResponsiveContainer width="100%" height="100%">
                        <BarChart data={routeChartData} margin={{ top: 8, right: 16, left: 4, bottom: 20 }}>
                            <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                            <XAxis
                                dataKey="ruta_label"
                                tick={{ fill: axisStroke, fontSize: 10, fontWeight: 600 }}
                                angle={-18}
                                textAnchor="end"
                                height={50}
                                axisLine={false}
                                tickLine={false}
                            />
                            <YAxis tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} width={48} />
                            <Tooltip
                                content={({ active, payload }) => {
                                    if (!active || !payload?.length) return null;
                                    const pt = payload[0].payload as RouteTraffic;
                                    return (
                                        <div className="rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                            <div className="font-extrabold">{pt.ruta_label}</div>
                                            <div className="mt-1 space-y-0.5 tabular-nums">
                                                <div>PAX Total: <strong>{formatNumber(pt.total_pax)}</strong></div>
                                                <div>Vuelos: <strong>{pt.flights_count}</strong> ({pt.avg_pax} PAX/vlo)</div>
                                                <div>Ocupación: <strong>{pt.factor_ocupacion}%</strong></div>
                                            </div>
                                        </div>
                                    );
                                }}
                            />
                            <Bar
                                dataKey="value"
                                name={
                                    routeMetric === 'total_pax'
                                        ? 'PAX Total'
                                        : routeMetric === 'avg_pax'
                                          ? 'PAX/Vuelo'
                                          : 'Ocupación %'
                                }
                                fill={routeMetric === 'factor_ocupacion' ? '#10b981' : '#0284c7'}
                                radius={[6, 6, 0, 0]}
                                maxBarSize={36}
                            />
                        </BarChart>
                    </ResponsiveContainer>
                </div>
            </Card>

            {/* Preferences: Tariff Groups + Passenger Categories */}
            <section className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
                <Card>
                    <CardHeader
                        title="Preferencia por Grupo Tarifario"
                        subtitle="Distribución de boletos vendidos por familia tarifaria"
                        icon={<Tag className="h-4 w-4" />}
                    />
                    <div className="space-y-3 p-5">
                        {gruposDist.map((g) => (
                            <div key={g.nombre}>
                                <div className="mb-1 flex items-center justify-between text-xs">
                                    <span className="font-bold text-slate-800 dark:text-slate-200">{g.nombre}</span>
                                    <span className="tabular-nums font-extrabold text-slate-900 dark:text-white">
                                        {formatNumber(g.cantidad)} PAX{' '}
                                        <span className="text-sky-600 dark:text-sky-400">({g.porcentaje}%)</span>
                                    </span>
                                </div>
                                <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div
                                        className="h-full rounded-full bg-sky-500"
                                        style={{ width: `${Math.min(100, Math.max(1, g.porcentaje))}%` }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                </Card>

                <Card>
                    <CardHeader
                        title="Distribución por Categoría de Pasajero"
                        subtitle="Adulto, Niño, Infante, Senior, Discapacidad y otros"
                        icon={<Gauge className="h-4 w-4" />}
                    />
                    <div className="space-y-3 p-5">
                        {tiposDist.map((t) => (
                            <div key={t.nombre}>
                                <div className="mb-1 flex items-center justify-between text-xs">
                                    <span className="font-bold text-slate-800 dark:text-slate-200">{t.nombre}</span>
                                    <span className="tabular-nums font-extrabold text-slate-900 dark:text-white">
                                        {formatNumber(t.cantidad)} PAX{' '}
                                        <span className="text-emerald-600 dark:text-emerald-400">
                                            ({t.porcentaje}%)
                                        </span>
                                    </span>
                                </div>
                                <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div
                                        className="h-full rounded-full bg-emerald-500"
                                        style={{ width: `${Math.min(100, Math.max(1, t.porcentaje))}%` }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                </Card>
            </section>
        </AppLayout>
    );
}
