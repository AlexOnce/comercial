import { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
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
    ArrowDownRight,
    ArrowUpRight,
    Banknote,
    Building2,
    Calendar,
    Flame,
    Gauge,
    Package,
    Plane,
    Route as RouteIcon,
    Search,
    TrendingDown,
    TrendingUp,
    Users,
    Wrench,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { ChartTooltip } from '@/components/charts/ChartTooltip';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber, formatPct } from '@/lib/format';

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

interface RoutePoint {
    id: number;
    ruta: string;
    es_directa: boolean;
    vuelos: number;
    pax: number;
    peso_carga: number;
    ingresos_pasajes: number;
    ingresos_carga: number;
    ingresos_total: number;
    combustible: number;
    rentabilidad: number;
}

interface SatBlockPoint {
    mes: number;
    label: string;
    plataforma: number;
    ruta: number;
    carga: number;
    total: number;
}

interface SatRegionalPoint {
    id: number;
    name: string;
    plataforma: number;
    ruta: number;
    carga: number;
    total: number;
}

interface ArrAirportPoint {
    id: number;
    codigo: string;
    nombre: string;
    pagado: number;
    pendiente: number;
    total: number;
}

interface ArrMonthlyPoint {
    mes: number;
    label: string;
    pagado: number;
    pendiente: number;
    total: number;
}

interface DashboardProps {
    filters: {
        anio: string;
        mes: string;
        availableYears: number[];
    };
    lastDates: {
        vuelos: string;
        charter: string;
        carga: string;
        sat: string;
        arrendamientos: string;
    };
    kpis: {
        comercial: {
            vuelos_total: number;
            vuelos_comerciales: number;
            vuelos_especiales: number;
            pax_total: number;
            pax_comercial: number;
            factor_ocupacional: number;
            ingreso_pasajes: number;
            combustible_litros: number;
            combustible_costo: number;
            rentabilidad: number;
            margen: number;
        };
        charter: {
            contratos: number;
            vuelos: number;
            ingreso: number;
            combustible: number;
            rentabilidad: number;
            margen: number;
        };
        carga: {
            peso_kg: number;
            ingresos_bs: number;
        };
        sat: {
            total_bob: number;
            dias: number;
            regionales: SatRegionalPoint[];
        };
        arrendamientos: {
            anio: number;
            total_bs: number;
            pagado_bs: number;
            pendiente_bs: number;
            aeropuertos: ArrAirportPoint[];
        };
        global: {
            total_ingresos: number;
            total_egresos: number;
            combustible_general: number;
            sat_total: number;
            utilidad_parcial: number;
            margen: number;
        };
    };
    charts: {
        monthlyFinance: MonthlyFinancePoint[];
        monthlyOccupancy: MonthlyOccupancyPoint[];
        routeProfitability: RoutePoint[];
        satMonthlyBlocks: SatBlockPoint[];
        satByRegional: SatRegionalPoint[];
        arrendamientosByAirport: ArrAirportPoint[];
        arrendamientosMonthly: ArrMonthlyPoint[];
    };
}

const MESES_OPT = [
    { value: '', label: 'Todo el año' },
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

export default function DashboardIndex({ filters, lastDates, kpis, charts }: DashboardProps) {
    const { isDark } = useTheme();
    const [financeMode, setFinanceMode] = useState<'resumen' | 'desglose'>('resumen');
    const [routeView, setRouteView] = useState<'chart' | 'table'>('chart');
    const [routeSearch, setRouteSearch] = useState('');
    const [arrChartMode, setArrChartMode] = useState<'aeropuerto' | 'mensual'>('aeropuerto');

    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const applyFilter = (nextAnio: string, nextMes: string) => {
        router.get(
            '/app',
            {
                anio: nextAnio,
                ...(nextMes ? { mes: nextMes } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const filteredRoutes = useMemo(() => {
        const q = routeSearch.trim().toLowerCase();
        if (!q) return charts.routeProfitability;
        return charts.routeProfitability.filter((r) => r.ruta.toLowerCase().includes(q));
    }, [charts.routeProfitability, routeSearch]);

    const topRoutesChart = useMemo(() => charts.routeProfitability.slice(0, 10), [charts.routeProfitability]);

    const occTone =
        kpis.comercial.factor_ocupacional >= 70
            ? 'emerald'
            : kpis.comercial.factor_ocupacional >= 50
              ? 'amber'
              : 'rose';

    const arrPagadoPct =
        kpis.arrendamientos.total_bs > 0
            ? Math.round((kpis.arrendamientos.pagado_bs / kpis.arrendamientos.total_bs) * 1000) / 10
            : 0;

    return (
        <AppLayout
            title="Inicio · Panel Ejecutivo"
            subtitle={`Resumen operativo y financiero consolidado · Vuelos hasta ${lastDates.vuelos} · SAT hasta ${lastDates.sat}`}
        >
            <Head title="Inicio" />

            {/* Barra de filtros + fechas de corte */}
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm dark:border-slate-800 dark:bg-slate-900/90">
                <div className="flex flex-wrap items-center gap-2.5">
                    <div className="flex items-center gap-1.5 text-xs font-bold text-slate-500 dark:text-slate-400">
                        <Calendar className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                        <span>Período:</span>
                    </div>
                    <select
                        value={filters.anio}
                        onChange={(e) => applyFilter(e.target.value, filters.mes)}
                        className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        {filters.availableYears.map((y) => (
                            <option key={y} value={String(y)}>
                                Gestión {y}
                            </option>
                        ))}
                        <option value="todos">Histórico Completo</option>
                    </select>
                    <select
                        value={filters.mes}
                        onChange={(e) => applyFilter(filters.anio, e.target.value)}
                        className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        {MESES_OPT.map((m) => (
                            <option key={m.value} value={m.value}>
                                {m.label}
                            </option>
                        ))}
                    </select>
                    {filters.mes && (
                        <button
                            type="button"
                            onClick={() => applyFilter(filters.anio, '')}
                            className="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            Ver año completo
                        </button>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                    <span className="rounded-lg bg-slate-100 px-2.5 py-1 dark:bg-slate-800">
                        Vuelos: <strong className="text-slate-700 dark:text-slate-200">{lastDates.vuelos}</strong>
                    </span>
                    <span className="rounded-lg bg-slate-100 px-2.5 py-1 dark:bg-slate-800">
                        Carga: <strong className="text-slate-700 dark:text-slate-200">{lastDates.carga}</strong>
                    </span>
                    <span className="rounded-lg bg-slate-100 px-2.5 py-1 dark:bg-slate-800">
                        SAT: <strong className="text-slate-700 dark:text-slate-200">{lastDates.sat}</strong>
                    </span>
                    <span className="rounded-lg bg-slate-100 px-2.5 py-1 dark:bg-slate-800">
                        Arrend.: <strong className="text-slate-700 dark:text-slate-200">{lastDates.arrendamientos}</strong>
                    </span>
                </div>
            </div>

            {/* 1. HERO KPIs GLOBALES */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Ingresos Globales"
                    value={formatBs(kpis.global.total_ingresos)}
                    subtext={`Pasajes ${formatBs(kpis.comercial.ingreso_pasajes, true)} · Carga ${formatBs(kpis.carga.ingresos_bs, true)} · Chárter ${formatBs(kpis.charter.ingreso, true)}`}
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                    href="/app/analisis/kpis"
                />
                <KpiCard
                    label="Egresos Operativos"
                    value={formatBs(kpis.global.total_egresos)}
                    subtext={`Combustible ${formatBs(kpis.global.combustible_general, true)} · SAT ${formatBs(kpis.global.sat_total, true)}`}
                    tone="rose"
                    icon={<TrendingDown className="h-5 w-5" />}
                    href="/app/combustible/reporte"
                />
                <KpiCard
                    label="Utilidad Parcial"
                    value={formatBs(kpis.global.utilidad_parcial)}
                    subtext={`Margen global: ${formatPct(kpis.global.margen)} (sin arrendamientos)`}
                    tone={kpis.global.utilidad_parcial >= 0 ? 'emerald' : 'rose'}
                    badge={formatPct(kpis.global.margen)}
                    icon={
                        kpis.global.utilidad_parcial >= 0 ? (
                            <TrendingUp className="h-5 w-5" />
                        ) : (
                            <TrendingDown className="h-5 w-5" />
                        )
                    }
                />
                <KpiCard
                    label="Factor Ocupacional"
                    value={formatPct(kpis.comercial.factor_ocupacional)}
                    subtext={`${formatNumber(kpis.comercial.pax_total)} PAX en ${formatNumber(kpis.comercial.vuelos_total)} vuelos comerciales/esp.`}
                    tone={occTone}
                    badge="Meta 70%"
                    icon={<Gauge className="h-5 w-5" />}
                    href="/app/analisis/ocupacion"
                />
            </section>

            {/* 2. GRÁFICOS PRINCIPALES RECHARTS: FINANZAS MENSUALES + OCUPACIÓN */}
            <section className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                {/* Finanzas Mensuales */}
                <Card className="xl:col-span-7">
                    <CardHeader
                        title="Ingresos vs. Egresos y Utilidad Mensual"
                        subtitle="Evolución mensual interactiva en Bolivianos (hover para ver detalle)"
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
                    <div className="h-[340px] w-full p-4">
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
                                <Legend wrapperStyle={{ fontSize: '12px', paddingTop: '8px' }} />

                                {financeMode === 'resumen' ? (
                                    <>
                                        <Bar
                                            dataKey="ingresos_total"
                                            name="Ingresos Totales"
                                            fill="#10b981"
                                            radius={[6, 6, 0, 0]}
                                            maxBarSize={28}
                                        />
                                        <Bar
                                            dataKey="egresos_total"
                                            name="Egresos (Comb. + SAT)"
                                            fill="#f43f5e"
                                            radius={[6, 6, 0, 0]}
                                            maxBarSize={28}
                                        />
                                        <Line
                                            type="monotone"
                                            dataKey="utilidad"
                                            name="Utilidad Neta"
                                            stroke="#0284c7"
                                            strokeWidth={2.75}
                                            dot={{ r: 3.5, fill: '#0284c7' }}
                                            activeDot={{ r: 6 }}
                                        />
                                    </>
                                ) : (
                                    <>
                                        <Bar dataKey="ingresos_pasajes" name="Pasajes" stackId="ing" fill="#0ea5e9" maxBarSize={26} />
                                        <Bar dataKey="ingresos_carga" name="Carga" stackId="ing" fill="#10b981" maxBarSize={26} />
                                        <Bar
                                            dataKey="ingresos_charter"
                                            name="Chárter"
                                            stackId="ing"
                                            fill="#6366f1"
                                            radius={[5, 5, 0, 0]}
                                            maxBarSize={26}
                                        />
                                        <Bar dataKey="egreso_combustible" name="Combustible" stackId="egr" fill="#f59e0b" maxBarSize={26} />
                                        <Bar
                                            dataKey="egreso_sat"
                                            name="Servicios SAT"
                                            stackId="egr"
                                            fill="#f43f5e"
                                            radius={[5, 5, 0, 0]}
                                            maxBarSize={26}
                                        />
                                    </>
                                )}
                            </ComposedChart>
                        </ResponsiveContainer>
                    </div>
                </Card>

                {/* Evolución Factor Ocupacional */}
                <Card className="xl:col-span-5">
                    <CardHeader
                        title="Factor Ocupacional Mensual"
                        subtitle="Vuelos comerciales físicos (asientos pagados + tránsito / 70)"
                        icon={<Gauge className="h-4 w-4" />}
                    />
                    <div className="h-[340px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <AreaChart data={charts.monthlyOccupancy} margin={{ top: 10, right: 16, left: 0, bottom: 0 }}>
                                <defs>
                                    <linearGradient id="occGrad" x1="0" y1="0" x2="0" y2="1">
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
                                    strokeWidth={2.75}
                                    fill="url(#occGrad)"
                                    dot={{ r: 4, fill: '#0284c7' }}
                                    activeDot={{ r: 6 }}
                                />
                            </AreaChart>
                        </ResponsiveContainer>
                    </div>
                </Card>
            </section>

            {/* 3. RESUMEN OPERATIVO Y FINANCIERO POR ÁREA (3 filas de 3 tarjetas amplias con cifras completas) */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {/* Fila 1: Operación y Balance Comercial */}
                <KpiCard
                    label="Vuelos Operados"
                    value={formatNumber(kpis.comercial.vuelos_total)}
                    subtext={`Comercial: ${formatNumber(kpis.comercial.vuelos_comerciales)} · Especiales: ${formatNumber(kpis.comercial.vuelos_especiales)} · Chárter: ${formatNumber(kpis.charter.vuelos)}`}
                    tone="sky"
                    icon={<Plane className="h-4 w-4" />}
                    href="/app/operativa/vuelos"
                />
                <KpiCard
                    label="Pasajeros (PAX)"
                    value={formatNumber(kpis.comercial.pax_total)}
                    subtext={`Comercial: ${formatNumber(kpis.comercial.pax_comercial)} pasajeros · Ocupación: ${formatPct(kpis.comercial.factor_ocupacional)}`}
                    tone="sky"
                    icon={<Users className="h-4 w-4" />}
                    href="/app/pasajeros/reporte"
                />
                <KpiCard
                    label="Rentabilidad Comercial"
                    value={formatBs(kpis.comercial.rentabilidad)}
                    subtext={`Pasajes − Combustible Comercial (${formatPct(kpis.comercial.margen)})`}
                    tone={kpis.comercial.rentabilidad >= 0 ? 'emerald' : 'rose'}
                    icon={
                        kpis.comercial.rentabilidad >= 0 ? (
                            <ArrowUpRight className="h-4 w-4" />
                        ) : (
                            <ArrowDownRight className="h-4 w-4" />
                        )
                    }
                    href="/app/analisis/kpis"
                />

                {/* Fila 2: Ingresos por Unidad de Negocio */}
                <KpiCard
                    label="Ingresos Pasajes"
                    value={formatBs(kpis.comercial.ingreso_pasajes)}
                    subtext={`Vuelos comerciales y especiales (${formatNumber(kpis.comercial.vuelos_total)} operaciones)`}
                    tone="emerald"
                    icon={<Banknote className="h-4 w-4" />}
                    href="/app/pasajeros/reporte"
                />
                <KpiCard
                    label="Ingresos Chárter"
                    value={formatBs(kpis.charter.ingreso)}
                    subtext={`${kpis.charter.contratos} contratos · Margen ${formatPct(kpis.charter.margen)}`}
                    tone="indigo"
                    icon={<Plane className="h-4 w-4" />}
                    href="/app/analisis/charter"
                />
                <KpiCard
                    label="Carga Transportada"
                    value={formatBs(kpis.carga.ingresos_bs)}
                    subtext={`${formatNumber(kpis.carga.peso_kg, 2)} kg transportados`}
                    tone="emerald"
                    icon={<Package className="h-4 w-4" />}
                    href="/app/carga/reporte"
                />

                {/* Fila 3: Egresos (Combustible, Servicios SAT y Arrendamientos NAABOL) */}
                <KpiCard
                    label="Egreso Combustible"
                    value={formatBs(kpis.global.combustible_general)}
                    subtext={`Comercial: ${formatBs(kpis.comercial.combustible_costo)} · Chárter: ${formatBs(kpis.charter.combustible)}`}
                    tone="amber"
                    icon={<Flame className="h-4 w-4" />}
                    href="/app/combustible/reporte"
                />
                <KpiCard
                    label="Egreso Servicios SAT"
                    value={formatBs(kpis.sat.total_bob)}
                    subtext={`${formatNumber(kpis.sat.dias)} días registrados · ${kpis.sat.regionales.length} regionales NAABOL`}
                    tone="rose"
                    icon={<Wrench className="h-4 w-4" />}
                    href="/app/sat/reporte-mensual"
                />
                <KpiCard
                    label="Egreso Arrendamientos NAABOL"
                    value={formatBs(kpis.arrendamientos.total_bs)}
                    subtext={`Pagado: ${formatBs(kpis.arrendamientos.pagado_bs)} (${formatPct(arrPagadoPct)}) · Pend.: ${formatBs(kpis.arrendamientos.pendiente_bs)}`}
                    badge="Independiente"
                    tone="rose"
                    icon={<Building2 className="h-4 w-4" />}
                    href="/app/arrendamientos-naabol"
                />
            </section>

            {/* 4. RENTABILIDAD POR RUTA (GRÁFICO RECHARTS + TABLA BUSCABLE) */}
            <section className="mb-6">
                <Card>
                    <CardHeader
                        title="Ingresos, Combustible y Rentabilidad por Ruta"
                        subtitle={`${charts.routeProfitability.length} rutas con movimiento en el período seleccionado`}
                        icon={<RouteIcon className="h-4 w-4" />}
                        action={
                            <div className="flex flex-wrap items-center gap-2">
                                {routeView === 'table' && (
                                    <div className="relative">
                                        <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                        <input
                                            type="text"
                                            value={routeSearch}
                                            onChange={(e) => setRouteSearch(e.target.value)}
                                            placeholder="Buscar ruta..."
                                            className="w-44 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                        />
                                    </div>
                                )}
                                <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                    <button
                                        type="button"
                                        onClick={() => setRouteView('chart')}
                                        className={cn(
                                            'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                            routeView === 'chart'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                        )}
                                    >
                                        Gráfico Top 10
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setRouteView('table')}
                                        className={cn(
                                            'rounded-lg px-2.5 py-1 font-semibold transition-colors',
                                            routeView === 'table'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                        )}
                                    >
                                        Tabla completa
                                    </button>
                                </div>
                            </div>
                        }
                    />
                    {routeView === 'chart' ? (
                        <div className="h-[360px] w-full p-4">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart
                                    data={topRoutesChart}
                                    layout="vertical"
                                    margin={{ top: 5, right: 20, left: 10, bottom: 5 }}
                                >
                                    <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} horizontal={false} />
                                    <XAxis
                                        type="number"
                                        tick={{ fill: axisStroke, fontSize: 11 }}
                                        axisLine={false}
                                        tickLine={false}
                                        tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                    />
                                    <YAxis
                                        type="category"
                                        dataKey="ruta"
                                        width={140}
                                        tick={{ fill: axisStroke, fontSize: 11, fontWeight: 600 }}
                                        axisLine={false}
                                        tickLine={false}
                                    />
                                    <Tooltip
                                        content={({ active, payload, label }) => {
                                            if (!active || !payload?.length) return null;
                                            const pt = payload[0].payload as RoutePoint;
                                            return (
                                                <ChartTooltip
                                                    active={active}
                                                    payload={payload as never}
                                                    label={label}
                                                    valueType="bs"
                                                    extraLines={() => [
                                                        `Vuelos: ${formatNumber(pt.vuelos)} · PAX: ${formatNumber(pt.pax)}`,
                                                        `Rentabilidad: ${formatBs(pt.rentabilidad)}`,
                                                    ]}
                                                />
                                            );
                                        }}
                                    />
                                    <Legend wrapperStyle={{ fontSize: '12px' }} />
                                    <Bar dataKey="ingresos_total" name="Ingresos Totales" fill="#10b981" radius={[0, 6, 6, 0]} barSize={14} />
                                    <Bar dataKey="combustible" name="Combustible" fill="#f59e0b" radius={[0, 6, 6, 0]} barSize={14} />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                    <tr>
                                        <th className="px-5 py-3">Ruta</th>
                                        <th className="px-3 py-3 text-right">Vuelos</th>
                                        <th className="px-3 py-3 text-right">PAX</th>
                                        <th className="px-3 py-3 text-right">Pasajes (Bs.)</th>
                                        <th className="px-3 py-3 text-right">Carga (Bs.)</th>
                                        <th className="px-3 py-3 text-right">Combustible (Bs.)</th>
                                        <th className="px-5 py-3 text-right">Rentabilidad (Bs.)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/80">
                                    {filteredRoutes.map((r) => (
                                        <tr key={r.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                            <td className="px-5 py-2.5 font-semibold text-slate-900 dark:text-slate-100">{r.ruta}</td>
                                            <td className="px-3 py-2.5 text-right">{formatNumber(r.vuelos)}</td>
                                            <td className="px-3 py-2.5 text-right">{formatNumber(r.pax)}</td>
                                            <td className="px-3 py-2.5 text-right">{formatNumber(r.ingresos_pasajes, 2)}</td>
                                            <td className="px-3 py-2.5 text-right">{r.ingresos_carga > 0 ? formatNumber(r.ingresos_carga, 2) : '—'}</td>
                                            <td className="px-3 py-2.5 text-right text-amber-700 dark:text-amber-400">
                                                {formatNumber(r.combustible, 2)}
                                            </td>
                                            <td
                                                className={cn(
                                                    'px-5 py-2.5 text-right font-bold',
                                                    r.rentabilidad >= 0
                                                        ? 'text-emerald-600 dark:text-emerald-400'
                                                        : 'text-rose-600 dark:text-rose-400',
                                                )}
                                            >
                                                {r.rentabilidad >= 0 ? '+' : ''}
                                                {formatNumber(r.rentabilidad, 2)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
            </section>

            {/* 5. SERVICIOS SAT (6 REGIONALES + 3 BLOQUES NAABOL) */}
            <section className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                <Card className="xl:col-span-7">
                    <CardHeader
                        title="Servicios SAT por Mes y Bloque Contable NAABOL"
                        subtitle={`Total consolidado: ${formatBs(kpis.sat.total_bob)} en ${formatNumber(kpis.sat.dias)} días operativos (hasta ${lastDates.sat})`}
                        icon={<Wrench className="h-4 w-4" />}
                        action={
                            <Link
                                href="/app/sat/reporte-mensual"
                                className="rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 transition-colors hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                            >
                                Ver Reporte SAT
                            </Link>
                        }
                    />
                    <div className="h-[300px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={charts.satMonthlyBlocks} margin={{ top: 8, right: 12, left: 4, bottom: 0 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                <XAxis dataKey="label" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
                                <YAxis
                                    tick={{ fill: axisStroke, fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                    tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                    width={58}
                                />
                                <Tooltip content={<ChartTooltip valueType="bs" />} />
                                <Legend wrapperStyle={{ fontSize: '12px' }} />
                                <Bar dataKey="plataforma" name="Plataforma (SAT+Ater.+Roy.)" stackId="sat" fill="#ef4444" maxBarSize={34} />
                                <Bar dataKey="ruta" name="Ruta Nacional" stackId="sat" fill="#f59e0b" maxBarSize={34} />
                                <Bar
                                    dataKey="carga"
                                    name="Inspección de Carga"
                                    stackId="sat"
                                    fill="#0ea5e9"
                                    radius={[6, 6, 0, 0]}
                                    maxBarSize={34}
                                />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </Card>

                <Card className="xl:col-span-5">
                    <CardHeader
                        title="SAT por Regional"
                        subtitle={`${kpis.sat.regionales.length} regionales con registro`}
                        icon={<Wrench className="h-4 w-4" />}
                    />
                    <div className="grid grid-cols-1 gap-2.5 p-4 sm:grid-cols-2">
                        {kpis.sat.regionales.map((reg) => {
                            const share = kpis.sat.total_bob > 0 ? (reg.total / kpis.sat.total_bob) * 100 : 0;
                            return (
                                <Link
                                    key={reg.id}
                                    href={`/app/sat/reporte-mensual?regional=${reg.id}`}
                                    className="group rounded-xl border border-slate-200/80 p-3.5 transition-all hover:border-rose-300 hover:bg-rose-50/30 dark:border-slate-800 dark:hover:border-rose-900 dark:hover:bg-rose-950/20"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="truncate text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            {reg.name}
                                        </span>
                                        <span className="text-[10px] font-bold text-rose-600 dark:text-rose-400">
                                            {formatPct(share)}
                                        </span>
                                    </div>
                                    <div className="mt-1.5 text-lg font-extrabold tabular-nums text-slate-900 dark:text-white">
                                        {formatBs(reg.total)}
                                    </div>
                                    <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div
                                            className="h-full rounded-full bg-rose-500 transition-all"
                                            style={{ width: `${Math.max(2, Math.min(100, share))}%` }}
                                        />
                                    </div>
                                </Link>
                            );
                        })}
                    </div>
                </Card>
            </section>

            {/* 6. ARRENDAMIENTOS NAABOL (SECCIÓN 100% INDEPENDIENTE) */}
            <section className="mb-4">
                <Card>
                    <CardHeader
                        title={`Arrendamientos NAABOL — Gestión ${kpis.arrendamientos.anio} (Independiente)`}
                        subtitle={`Total: ${formatBs(kpis.arrendamientos.total_bs)} · Pagado: ${formatBs(kpis.arrendamientos.pagado_bs)} (${formatPct(arrPagadoPct)}) · Pendiente: ${formatBs(kpis.arrendamientos.pendiente_bs)}`}
                        icon={<Building2 className="h-4 w-4" />}
                        action={
                            <div className="flex flex-wrap items-center gap-2">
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
                                <Link
                                    href="/app/arrendamientos-naabol"
                                    className="rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 transition-colors hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                                >
                                    Abrir Módulo
                                </Link>
                            </div>
                        }
                    />

                    {/* Tarjetas independientes por aeropuerto + Total */}
                    <div className="grid grid-cols-1 gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-slate-800">
                        {kpis.arrendamientos.aeropuertos.map((a) => (
                            <Link
                                key={a.id}
                                href={`/app/arrendamientos-naabol?aeropuerto=${a.id}&anio=${kpis.arrendamientos.anio}`}
                                className="rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 transition-all hover:border-sky-300 hover:bg-white dark:border-slate-800 dark:bg-slate-800/30 dark:hover:border-sky-800 dark:hover:bg-slate-800/60"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <span className="truncate text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        {a.nombre}
                                    </span>
                                    <span className="rounded-md bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                        {a.codigo}
                                    </span>
                                </div>
                                <div className="mt-1.5 text-lg font-extrabold tabular-nums text-slate-900 dark:text-white">
                                    {formatBs(a.total)}
                                </div>
                                <div className="mt-1 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                                    <span className="text-emerald-600 dark:text-emerald-400">Pag: {formatBs(a.pagado, true)}</span>
                                    <span className="text-amber-600 dark:text-amber-400">Pend: {formatBs(a.pendiente, true)}</span>
                                </div>
                            </Link>
                        ))}
                        <Link
                            href={`/app/arrendamientos-naabol?anio=${kpis.arrendamientos.anio}&tab=resumen`}
                            className="rounded-xl border-2 border-slate-300 bg-slate-100/80 p-3.5 transition-all hover:border-sky-400 dark:border-slate-700 dark:bg-slate-800/80"
                        >
                            <div className="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                TOTAL ARRENDAMIENTOS
                            </div>
                            <div className="mt-1.5 text-lg font-extrabold tabular-nums text-slate-900 dark:text-white">
                                {formatBs(kpis.arrendamientos.total_bs)}
                            </div>
                            <div className="mt-1 flex items-center justify-between text-[11px] font-semibold">
                                <span className="text-emerald-600 dark:text-emerald-400">
                                    Pag: {formatBs(kpis.arrendamientos.pagado_bs, true)}
                                </span>
                                <span className="text-amber-600 dark:text-amber-400">
                                    Pend: {formatBs(kpis.arrendamientos.pendiente_bs, true)}
                                </span>
                            </div>
                        </Link>
                    </div>

                    {/* Gráfico interactivo Arrendamientos */}
                    <div className="h-[270px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart
                                data={
                                    arrChartMode === 'aeropuerto'
                                        ? charts.arrendamientosByAirport.map((a) => ({
                                              name: a.nombre,
                                              pagado: a.pagado,
                                              pendiente: a.pendiente,
                                              total: a.total,
                                          }))
                                        : charts.arrendamientosMonthly.map((m) => ({
                                              name: m.label,
                                              pagado: m.pagado,
                                              pendiente: m.pendiente,
                                              total: m.total,
                                          }))
                                }
                                margin={{ top: 8, right: 16, left: 4, bottom: 0 }}
                            >
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                <XAxis
                                    dataKey="name"
                                    tick={{ fill: axisStroke, fontSize: 11 }}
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
                                <Tooltip content={<ChartTooltip valueType="bs" />} />
                                <Legend wrapperStyle={{ fontSize: '12px' }} />
                                <Bar dataKey="pagado" name="Pagado / Ejecutado" stackId="arr" fill="#10b981" maxBarSize={38} />
                                <Bar
                                    dataKey="pendiente"
                                    name="Pendiente / Proyectado"
                                    stackId="arr"
                                    fill="#f59e0b"
                                    radius={[6, 6, 0, 0]}
                                    maxBarSize={38}
                                />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </Card>
            </section>
        </AppLayout>
    );
}
