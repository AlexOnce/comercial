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
import { Banknote, ClipboardList, Flame, Plane, TrendingDown, TrendingUp } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { AnalisisNav, PeriodFilterBar, type BasePeriodFilters } from '@/components/analisis/AnalisisNav';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { formatBs, formatNumber, formatPct } from '@/lib/format';

interface MonthlyCharterPoint {
    label: string;
    ingresos: number;
    combustible: number;
    utilidad: number;
}

interface ContractRow {
    id: number;
    numero_contrato: string;
    cliente: string;
    fecha_fmt: string;
    monto_total: number;
}

interface CharterFlightRow {
    id: number;
    numero_vuelo: string;
    fecha_fmt: string;
    ruta_label: string;
    pax: number;
    litros: number;
    fuel_cost: number;
}

interface CharterPageProps {
    filters: BasePeriodFilters;
    rangeLabel: { start: string; end: string };
    kpis: {
        total_contracts: number;
        total_flights: number;
        total_pax: number;
        total_income: number;
        total_fuel: number;
        net_profit: number;
        margin: number;
        avg_contract: number;
    };
    monthlyChart: MonthlyCharterPoint[];
    contractsData: ContractRow[];
    flightsData: CharterFlightRow[];
}

export default function AnalisisCharter({
    filters,
    rangeLabel,
    kpis,
    monthlyChart,
    contractsData,
    flightsData,
}: CharterPageProps) {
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
        router.get('/app/analisis/charter', params, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <AppLayout
            title="Análisis y KPIs · Vuelos Chárter"
            subtitle={`Balance financiero de Contratos Chárter (Ingresos) vs. Vuelos Chárter (Combustible) · ${rangeLabel.start} — ${rangeLabel.end}`}
        >
            <Head title="Reporte Chárter" />

            <AnalisisNav active="charter" rangeLabel={rangeLabel} />

            <PeriodFilterBar
                filters={filters}
                onChange={(p) => applyFilter(p)}
                onReset={() => router.get('/app/analisis/charter', {}, { replace: true })}
            />

            {/* 4 Executive KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Ingresos Contratos Chárter"
                    value={formatBs(kpis.total_income)}
                    subtext={`${kpis.total_contracts} contratos · Prom. ${formatBs(kpis.avg_contract, true)}`}
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                    href="/app/operativa/contratos-charter"
                />
                <KpiCard
                    label="Egreso Combustible Chárter"
                    value={formatBs(kpis.total_fuel)}
                    subtext={`En ${kpis.total_flights} vuelos chárter`}
                    tone="amber"
                    icon={<Flame className="h-5 w-5" />}
                />
                <KpiCard
                    label="Utilidad Neta Chárter"
                    value={formatBs(kpis.net_profit)}
                    subtext={`Margen neto: ${formatPct(kpis.margin)}`}
                    badge={formatPct(kpis.margin)}
                    tone={kpis.net_profit >= 0 ? 'emerald' : 'rose'}
                    icon={kpis.net_profit >= 0 ? <TrendingUp className="h-5 w-5" /> : <TrendingDown className="h-5 w-5" />}
                />
                <KpiCard
                    label="Operación Chárter"
                    value={`${kpis.total_contracts} ctt · ${kpis.total_flights} vlos`}
                    subtext={kpis.total_pax > 0 ? `${formatNumber(kpis.total_pax)} PAX` : 'Operación contratada'}
                    tone="indigo"
                    icon={<Plane className="h-5 w-5" />}
                />
            </section>

            {/* Recharts ComposedChart */}
            <Card className="mb-6">
                <CardHeader
                    title="Evolución Financiera Chárter (Contratos vs. Combustible)"
                    subtitle="Ingresos contratados, egresos de combustible y utilidad mensual"
                    icon={<Plane className="h-4 w-4" />}
                    action={
                        <Link
                            href="/app/operativa/contratos-charter"
                            className="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300"
                        >
                            Gestionar Contratos
                        </Link>
                    }
                />
                {monthlyChart.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500">Sin movimientos chárter en el período.</div>
                ) : (
                    <div className="h-[310px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <ComposedChart data={monthlyChart} margin={{ top: 10, right: 16, left: 4, bottom: 0 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                <XAxis dataKey="label" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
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
                                        const pt = payload[0].payload as MonthlyCharterPoint;
                                        return (
                                            <div className="min-w-[200px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                <div className="mb-1.5 border-b border-slate-100 pb-1 font-extrabold dark:border-slate-800">
                                                    {pt.label}
                                                </div>
                                                <div className="space-y-1 tabular-nums">
                                                    <div className="flex justify-between gap-4">
                                                        <span className="text-indigo-600 dark:text-indigo-400">Contratos</span>
                                                        <span className="font-bold">{formatBs(pt.ingresos)}</span>
                                                    </div>
                                                    <div className="flex justify-between gap-4">
                                                        <span className="text-amber-600 dark:text-amber-400">Combustible</span>
                                                        <span className="font-bold">{formatBs(pt.combustible)}</span>
                                                    </div>
                                                    <div className="flex justify-between gap-4 font-extrabold text-emerald-700 dark:text-emerald-400">
                                                        <span>Utilidad</span>
                                                        <span>{formatBs(pt.utilidad)}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    }}
                                />
                                <Legend wrapperStyle={{ fontSize: '12px' }} />
                                <Bar dataKey="ingresos" name="Ingresos Contratos" fill="#6366f1" radius={[6, 6, 0, 0]} maxBarSize={32} />
                                <Bar dataKey="combustible" name="Combustible" fill="#f59e0b" radius={[6, 6, 0, 0]} maxBarSize={32} />
                                <Line type="monotone" dataKey="utilidad" name="Utilidad Neta" stroke="#10b981" strokeWidth={2.5} dot={{ r: 4, fill: '#10b981' }} />
                            </ComposedChart>
                        </ResponsiveContainer>
                    </div>
                )}
            </Card>

            {/* Side-by-side Tables: Contracts (Income) + Flights (Fuel) */}
            <section className="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <Card className="overflow-hidden">
                    <CardHeader
                        title={`Contratos Chárter (${contractsData.length})`}
                        subtitle={`Ingresos: ${formatBs(kpis.total_income)}`}
                        icon={<ClipboardList className="h-4 w-4" />}
                    />
                    <div className="max-h-[420px] overflow-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="sticky top-0 border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-2.5">Contrato</th>
                                    <th className="whitespace-nowrap px-3 py-2.5">Cliente</th>
                                    <th className="whitespace-nowrap px-3 py-2.5">Fecha</th>
                                    <th className="whitespace-nowrap px-4 py-2.5 text-right">Monto</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {contractsData.map((c) => (
                                    <tr key={c.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td className="whitespace-nowrap px-4 py-2 font-extrabold text-indigo-700 dark:text-indigo-400">
                                            {c.numero_contrato}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2 font-semibold">{c.cliente}</td>
                                        <td className="whitespace-nowrap px-3 py-2 text-slate-500">{c.fecha_fmt}</td>
                                        <td className="whitespace-nowrap px-4 py-2 text-right font-extrabold text-emerald-700 dark:text-emerald-400">
                                            {formatBs(c.monto_total)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card className="overflow-hidden">
                    <CardHeader
                        title={`Vuelos Chárter (${flightsData.length})`}
                        subtitle={`Combustible: ${formatBs(kpis.total_fuel)}`}
                        icon={<Flame className="h-4 w-4" />}
                    />
                    <div className="max-h-[420px] overflow-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="sticky top-0 border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-2.5">Fecha</th>
                                    <th className="whitespace-nowrap px-3 py-2.5">Vuelo</th>
                                    <th className="whitespace-nowrap px-3 py-2.5">Ruta</th>
                                    <th className="whitespace-nowrap px-3 py-2.5 text-right">Litros</th>
                                    <th className="whitespace-nowrap px-4 py-2.5 text-right">Combustible</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {flightsData.map((f) => (
                                    <tr key={f.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td className="whitespace-nowrap px-4 py-2 font-semibold">{f.fecha_fmt}</td>
                                        <td className="whitespace-nowrap px-3 py-2 font-extrabold text-sky-700 dark:text-sky-400">
                                            {f.numero_vuelo}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2 font-bold">{f.ruta_label}</td>
                                        <td className="whitespace-nowrap px-3 py-2 text-right">
                                            {f.litros > 0 ? `${formatNumber(f.litros, 0)} Lts` : '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-2 text-right font-extrabold text-amber-700 dark:text-amber-400">
                                            {f.fuel_cost > 0 ? formatBs(f.fuel_cost) : '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </section>
        </AppLayout>
    );
}
