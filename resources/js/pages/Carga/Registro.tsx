import { useEffect, useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    Calendar,
    Check,
    Edit3,
    Package,
    Plus,
    Save,
    Scale,
    Search,
    Sparkles,
    Trash2,
    TrendingDown,
    TrendingUp,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader } from '@/components/ui/Card';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface MonthStatus {
    mes: number;
    short: string;
    name: string;
    has_data: boolean;
    rutas_count: number;
    total_kg: number;
    total_bs: number;
}

interface CargaRouteRow {
    ruta_id: number;
    origen: string;
    destino: string;
    ori_city: string;
    dst_city: string;
    label: string;
    full_label: string;
    peso_kg: number;
    ingresos_bs: number;
}

interface UniqueRouteOption {
    ruta_id: number;
    origen: string;
    destino: string;
    ori_city: string;
    dst_city: string;
    label: string;
    full_label: string;
}

interface RegistroCargaProps {
    canEdit: boolean;
    filters: {
        year: number;
        month: number;
        monthName: string;
        years: number[];
    };
    latestPeriod: {
        year: number;
        month: number;
        label: string;
    } | null;
    nextPeriod: {
        year: number;
        month: number;
    };
    monthsStatus: MonthStatus[];
    rows: CargaRouteRow[];
    availableRoutes: CargaRouteRow[];
    allUniqueRoutes: UniqueRouteOption[];
    summary: {
        active_count: number;
        total_kg: number;
        total_bs: number;
        avg_bs_per_kg: number;
        prev_month_label: string;
        prev_kg: number;
        prev_bs: number;
        kg_delta_pct: number | null;
        bs_delta_pct: number | null;
        leader_route: string | null;
        leader_bs: number;
    };
}

interface EditableCargaRow {
    ruta_id: number;
    origen: string;
    destino: string;
    ori_city: string;
    dst_city: string;
    label: string;
    peso_kg: string;
    ingresos_bs: string;
}

const MESES_LIST = [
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

function toNum(v: string): number {
    const n = parseFloat(v);
    return Number.isFinite(n) && n >= 0 ? n : 0;
}

function buildDraftRows(rows: CargaRouteRow[]): EditableCargaRow[] {
    return rows.map((r) => ({
        ruta_id: r.ruta_id,
        origen: r.origen,
        destino: r.destino,
        ori_city: r.ori_city,
        dst_city: r.dst_city,
        label: r.label,
        peso_kg: r.peso_kg > 0 ? r.peso_kg.toFixed(2) : '',
        ingresos_bs: r.ingresos_bs > 0 ? r.ingresos_bs.toFixed(2) : '',
    }));
}

export default function CargaRegistro(props: RegistroCargaProps) {
    const {
        canEdit,
        filters,
        latestPeriod,
        nextPeriod,
        monthsStatus,
        rows,
        allUniqueRoutes,
        summary,
    } = props;

    const [isEditing, setIsEditing] = useState<boolean>(false);
    const [draftRows, setDraftRows] = useState<EditableCargaRow[]>(() => buildDraftRows(rows));
    const [routeToAdd, setRouteToAdd] = useState<string>('');
    const [search, setSearch] = useState<string>('');
    const [saving, setSaving] = useState<boolean>(false);

    // Modal "+ Nuevo Registro Mensual"
    const [modalOpen, setModalOpen] = useState<boolean>(false);
    const [modalYear, setModalYear] = useState<number>(nextPeriod.year);
    const [modalMonth, setModalMonth] = useState<number>(nextPeriod.month);
    const [modalSearch, setModalSearch] = useState<string>('');
    const [modalLoading, setModalLoading] = useState<boolean>(false);
    const [modalSaving, setModalSaving] = useState<boolean>(false);
    const [modalValues, setModalValues] = useState<Record<number, { peso_kg: string; ingresos_bs: string }>>({});

    useEffect(() => {
        setDraftRows(buildDraftRows(rows));
        setIsEditing(false);
        setRouteToAdd('');
    }, [filters.year, filters.month, rows]);

    const navigatePeriod = (year: number, month: number) => {
        router.get(
            '/app/carga/registro',
            { anio: year, mes: month },
            { preserveScroll: true },
        );
    };

    const loadModalPeriodData = async (year: number, month: number) => {
        setModalLoading(true);
        try {
            const res = await fetch(`/app/carga/mes-data?anio=${year}&mes=${month}`, {
                headers: { Accept: 'application/json' },
            });
            const json = await res.json();
            const existing: Record<string, { peso_kg: number; ingresos_bs: number }> = json.existing ?? {};
            const nextMap: Record<number, { peso_kg: string; ingresos_bs: string }> = {};
            for (const r of allUniqueRoutes) {
                const ex = existing[String(r.ruta_id)];
                nextMap[r.ruta_id] = {
                    peso_kg: ex && ex.peso_kg > 0 ? ex.peso_kg.toFixed(2) : '',
                    ingresos_bs: ex && ex.ingresos_bs > 0 ? ex.ingresos_bs.toFixed(2) : '',
                };
            }
            setModalValues(nextMap);
        } catch {
            const empty: Record<number, { peso_kg: string; ingresos_bs: string }> = {};
            for (const r of allUniqueRoutes) {
                empty[r.ruta_id] = { peso_kg: '', ingresos_bs: '' };
            }
            setModalValues(empty);
        } finally {
            setModalLoading(false);
        }
    };

    const openNewMonthModal = (year: number, month: number) => {
        setModalYear(year);
        setModalMonth(month);
        setModalSearch('');
        setModalOpen(true);
        void loadModalPeriodData(year, month);
    };

    const handleModalPeriodChange = (year: number, month: number) => {
        setModalYear(year);
        setModalMonth(month);
        void loadModalPeriodData(year, month);
    };

    const draftRouteIds = useMemo(() => new Set(draftRows.map((r) => r.ruta_id)), [draftRows]);

    const remainingRoutesToAdd = useMemo(
        () => allUniqueRoutes.filter((r) => !draftRouteIds.has(r.ruta_id)),
        [allUniqueRoutes, draftRouteIds],
    );

    const handleAddRoute = () => {
        const id = Number(routeToAdd);
        if (!id) return;
        const found = allUniqueRoutes.find((r) => r.ruta_id === id);
        if (!found || draftRouteIds.has(id)) return;
        setDraftRows((prev) => [
            ...prev,
            {
                ruta_id: found.ruta_id,
                origen: found.origen,
                destino: found.destino,
                ori_city: found.ori_city,
                dst_city: found.dst_city,
                label: found.label,
                peso_kg: '',
                ingresos_bs: '',
            },
        ]);
        setRouteToAdd('');
    };

    const updateDraftField = (rutaId: number, field: 'peso_kg' | 'ingresos_bs', val: string) => {
        setDraftRows((prev) =>
            prev.map((r) => (r.ruta_id === rutaId ? { ...r, [field]: val } : r)),
        );
    };

    const removeDraftRow = (rutaId: number) => {
        setDraftRows((prev) => prev.filter((r) => r.ruta_id !== rutaId));
    };

    // Pure cent-integer live totals for the active table
    const liveTotals = useMemo(() => {
        let kgCents = 0;
        let bsCents = 0;
        let activeCount = 0;
        for (const r of draftRows) {
            const k = Math.round(toNum(r.peso_kg) * 100);
            const b = Math.round(toNum(r.ingresos_bs) * 100);
            if (k > 0 || b > 0) {
                activeCount++;
                kgCents += k;
                bsCents += b;
            }
        }
        const totalKg = kgCents / 100;
        const totalBs = bsCents / 100;
        return {
            activeCount,
            totalKg,
            totalBs,
            avgBsPerKg: totalKg > 0 ? Math.round((totalBs / totalKg) * 100) / 100 : 0,
        };
    }, [draftRows]);

    const visibleRows = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return draftRows;
        return draftRows.filter((r) =>
            `${r.origen} ${r.destino} ${r.ori_city} ${r.dst_city}`.toLowerCase().includes(q),
        );
    }, [draftRows, search]);

    const handleSaveInline = () => {
        if (!canEdit || saving) return;
        setSaving(true);
        const items = draftRows
            .filter((r) => toNum(r.peso_kg) > 0 || toNum(r.ingresos_bs) > 0)
            .map((r) => ({
                ruta_id: r.ruta_id,
                peso_kg: toNum(r.peso_kg),
                ingresos_bs: toNum(r.ingresos_bs),
            }));

        router.post(
            '/app/carga/mes',
            {
                anio: filters.year,
                mes: filters.month,
                mode: 'replace',
                items,
            },
            {
                preserveScroll: true,
                onSuccess: () => setIsEditing(false),
                onFinish: () => setSaving(false),
            },
        );
    };

    // Modal live totals
    const modalSummary = useMemo(() => {
        let kgCents = 0;
        let bsCents = 0;
        let count = 0;
        for (const v of Object.values(modalValues)) {
            const k = Math.round(toNum(v.peso_kg) * 100);
            const b = Math.round(toNum(v.ingresos_bs) * 100);
            if (k > 0 || b > 0) {
                count++;
                kgCents += k;
                bsCents += b;
            }
        }
        return { count, totalKg: kgCents / 100, totalBs: bsCents / 100 };
    }, [modalValues]);

    const modalVisibleRoutes = useMemo(() => {
        const q = modalSearch.trim().toLowerCase();
        if (!q) return allUniqueRoutes;
        return allUniqueRoutes.filter((r) => r.full_label.toLowerCase().includes(q));
    }, [allUniqueRoutes, modalSearch]);

    const handleSaveModal = () => {
        if (!canEdit || modalSaving) return;
        setModalSaving(true);
        const items = allUniqueRoutes
            .map((r) => {
                const v = modalValues[r.ruta_id] ?? { peso_kg: '', ingresos_bs: '' };
                return {
                    ruta_id: r.ruta_id,
                    peso_kg: toNum(v.peso_kg),
                    ingresos_bs: toNum(v.ingresos_bs),
                };
            })
            .filter((i) => i.peso_kg > 0 || i.ingresos_bs > 0);

        router.post(
            '/app/carga/mes',
            {
                anio: modalYear,
                mes: modalMonth,
                mode: 'replace',
                items,
            },
            {
                onSuccess: () => setModalOpen(false),
                onFinish: () => setModalSaving(false),
            },
        );
    };

    const displayKg = isEditing ? liveTotals.totalKg : summary.total_kg;
    const displayBs = isEditing ? liveTotals.totalBs : summary.total_bs;
    const displayAvg = isEditing ? liveTotals.avgBsPerKg : summary.avg_bs_per_kg;
    const displayCount = isEditing ? liveTotals.activeCount : summary.active_count;

    return (
        <AppLayout
            title="Control de Carga · Registro Mensual"
            subtitle={`Carga facturada por tramo único Origen → Destino (sin transbordos) · ${filters.monthName} ${filters.year}`}
        >
            <Head title="Registro de Carga" />

            {/* Sub-navigation + Primary Action */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href={`/app/carga/registro?anio=${filters.year}&mes=${filters.month}`}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <Package className="h-3.5 w-3.5" />
                        Registro de Carga
                    </Link>
                    <Link
                        href={`/app/carga/reporte?anio=${filters.year}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <BarChart3 className="h-3.5 w-3.5" />
                        Reporte Carga
                    </Link>
                </div>

                {canEdit && (
                    <button
                        type="button"
                        onClick={() => openNewMonthModal(nextPeriod.year, nextPeriod.month)}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-extrabold text-white shadow-xs shadow-emerald-600/20 transition-colors hover:bg-emerald-700"
                    >
                        <Plus className="h-4 w-4" />
                        Nuevo Registro Mensual
                    </button>
                )}
            </div>

            {/* Period Selector + 12-month Pill Strip */}
            <Card className="mb-6">
                <div className="space-y-4 p-4 sm:p-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <span className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 dark:text-slate-400">
                                <Calendar className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                                Gestión:
                            </span>
                            <select
                                value={filters.year}
                                onChange={(e) => navigatePeriod(Number(e.target.value), filters.month)}
                                className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-extrabold text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                {filters.years.map((y) => (
                                    <option key={y} value={y}>
                                        {y}
                                    </option>
                                ))}
                            </select>

                            {latestPeriod && (
                                <button
                                    type="button"
                                    onClick={() => navigatePeriod(latestPeriod.year, latestPeriod.month)}
                                    className="text-xs text-slate-500 transition-colors hover:text-sky-600 dark:text-slate-400 dark:hover:text-sky-400"
                                >
                                    Último mes con datos:{' '}
                                    <strong className="font-bold text-slate-800 dark:text-slate-200">
                                        {latestPeriod.label}
                                    </strong>
                                </button>
                            )}
                        </div>

                        <Link
                            href={`/app/carga/reporte?anio=${filters.year}`}
                            className="inline-flex items-center gap-1.5 text-xs font-bold text-sky-600 hover:underline dark:text-sky-400"
                        >
                            Ver consolidado anual {filters.year}
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div className="grid grid-cols-4 gap-1.5 sm:grid-cols-6 lg:grid-cols-12">
                        {monthsStatus.map((m) => {
                            const active = m.mes === filters.month;
                            return (
                                <button
                                    key={m.mes}
                                    type="button"
                                    onClick={() => navigatePeriod(filters.year, m.mes)}
                                    title={
                                        m.has_data
                                            ? `${m.name} ${filters.year}: ${m.rutas_count} rutas · ${formatNumber(m.total_kg, 2)} Kg · ${formatBs(m.total_bs)}`
                                            : `${m.name} ${filters.year}: Sin registros`
                                    }
                                    className={cn(
                                        'flex flex-col items-center justify-center rounded-xl border px-2 py-2 transition-all',
                                        active
                                            ? 'border-sky-600 bg-sky-600 text-white shadow-sm ring-2 ring-sky-600/25'
                                            : m.has_data
                                              ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900 hover:border-emerald-400 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200'
                                              : 'border-slate-200/80 bg-slate-50/60 text-slate-400 hover:border-slate-300 hover:text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-500 dark:hover:text-slate-300',
                                    )}
                                >
                                    <span className="text-xs font-extrabold">{m.short}</span>
                                    <span
                                        className={cn(
                                            'mt-0.5 text-[10px] font-semibold tabular-nums',
                                            active
                                                ? 'text-sky-100'
                                                : m.has_data
                                                  ? 'text-emerald-700 dark:text-emerald-400'
                                                  : 'text-slate-300 dark:text-slate-700',
                                        )}
                                    >
                                        {m.has_data ? formatBs(m.total_bs, true).replace('Bs. ', '') : '—'}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>
            </Card>

            {/* 4 KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card className="p-4">
                    <div className="flex items-start justify-between">
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Peso Total · {filters.monthName}
                            </p>
                            <p className="mt-2 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">
                                {formatNumber(displayKg, 2)} Kg
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                            <Scale className="h-5 w-5" />
                        </div>
                    </div>
                    <div className="mt-2.5 border-t border-slate-100 pt-2 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        {summary.kg_delta_pct !== null ? (
                            <span className="inline-flex items-center gap-1">
                                {summary.kg_delta_pct >= 0 ? (
                                    <TrendingUp className="h-3.5 w-3.5 text-emerald-500" />
                                ) : (
                                    <TrendingDown className="h-3.5 w-3.5 text-rose-500" />
                                )}
                                <strong
                                    className={
                                        summary.kg_delta_pct >= 0
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-rose-600 dark:text-rose-400'
                                    }
                                >
                                    {summary.kg_delta_pct >= 0 ? '+' : ''}
                                    {summary.kg_delta_pct}%
                                </strong>{' '}
                                vs. {summary.prev_month_label}
                            </span>
                        ) : (
                            <span>Sin referencia en {summary.prev_month_label}</span>
                        )}
                    </div>
                </Card>

                <Card className="p-4">
                    <div className="flex items-start justify-between">
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Ingresos · {filters.monthName}
                            </p>
                            <p className="mt-2 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400">
                                {formatBs(displayBs)}
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                            <Package className="h-5 w-5" />
                        </div>
                    </div>
                    <div className="mt-2.5 border-t border-slate-100 pt-2 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        {summary.bs_delta_pct !== null ? (
                            <span className="inline-flex items-center gap-1">
                                {summary.bs_delta_pct >= 0 ? (
                                    <TrendingUp className="h-3.5 w-3.5 text-emerald-500" />
                                ) : (
                                    <TrendingDown className="h-3.5 w-3.5 text-rose-500" />
                                )}
                                <strong
                                    className={
                                        summary.bs_delta_pct >= 0
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-rose-600 dark:text-rose-400'
                                    }
                                >
                                    {summary.bs_delta_pct >= 0 ? '+' : ''}
                                    {summary.bs_delta_pct}%
                                </strong>{' '}
                                vs. {summary.prev_month_label}
                            </span>
                        ) : (
                            <span>Sin referencia en {summary.prev_month_label}</span>
                        )}
                    </div>
                </Card>

                <Card className="p-4">
                    <div className="flex items-start justify-between">
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Tarifa Promedio
                            </p>
                            <p className="mt-2 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">
                                Bs. {formatNumber(displayAvg, 2)}{' '}
                                <span className="text-xs font-semibold text-slate-400">/ Kg</span>
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                            <Sparkles className="h-5 w-5" />
                        </div>
                    </div>
                    <p className="mt-2.5 border-t border-slate-100 pt-2 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        Rendimiento promedio mensual
                    </p>
                </Card>

                <Card className="p-4">
                    <div className="flex items-start justify-between">
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Rutas con Carga
                            </p>
                            <p className="mt-2 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">
                                {displayCount}
                            </p>
                        </div>
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                            <Check className="h-5 w-5" />
                        </div>
                    </div>
                    <p className="mt-2.5 truncate border-t border-slate-100 pt-2 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        {summary.leader_route
                            ? `Líder: ${summary.leader_route} (${formatBs(summary.leader_bs, true)})`
                            : `${filters.monthName} ${filters.year}`}
                    </p>
                </Card>
            </section>

            {/* Edit mode banner */}
            {isEditing && canEdit && (
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800 dark:border-amber-900/80 dark:bg-amber-950/50 dark:text-amber-200">
                    <span>
                        Modo edición activo para{' '}
                        <strong>
                            {filters.monthName} {filters.year}
                        </strong>
                        . Deja ambos campos en 0 o elimina una fila para quitar esa ruta del mes.
                    </span>
                    <button
                        type="button"
                        onClick={() => {
                            setDraftRows(buildDraftRows(rows));
                            setIsEditing(false);
                        }}
                        className="rounded-lg border border-amber-300 bg-white px-2.5 py-1 text-xs font-bold text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
                    >
                        Descartar cambios
                    </button>
                </div>
            )}

            {/* Main Monthly Table (ONLY routes with records) */}
            <Card className="overflow-hidden">
                <CardHeader
                    title={`Rutas con Carga · ${filters.monthName} ${filters.year}`}
                    subtitle={`Mostrando únicamente los ${displayCount} tramos Origen → Destino con movimiento`}
                    icon={<Package className="h-4 w-4" />}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            {(draftRows.length > 0 || isEditing) && (
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder="Buscar ruta o ciudad..."
                                        className="w-44 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    />
                                </div>
                            )}

                            {canEdit &&
                                (isEditing ? (
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setDraftRows(buildDraftRows(rows));
                                                setIsEditing(false);
                                            }}
                                            className="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        >
                                            Cancelar
                                        </button>
                                        <button
                                            type="button"
                                            disabled={saving}
                                            onClick={handleSaveInline}
                                            className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-1.5 text-xs font-extrabold text-white shadow-xs hover:bg-sky-700 disabled:opacity-60"
                                        >
                                            <Save className="h-3.5 w-3.5" />
                                            {saving ? 'Guardando...' : `Guardar ${filters.monthName}`}
                                        </button>
                                    </div>
                                ) : rows.length > 0 ? (
                                    <button
                                        type="button"
                                        onClick={() => setIsEditing(true)}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition-colors hover:bg-amber-600"
                                    >
                                        <Edit3 className="h-3.5 w-3.5" />
                                        Editar registros
                                    </button>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() => openNewMonthModal(filters.year, filters.month)}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-sky-700"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        Registrar {filters.monthName} {filters.year}
                                    </button>
                                ))}
                        </div>
                    }
                />

                {/* Add route bar in edit mode */}
                {isEditing && canEdit && remainingRoutesToAdd.length > 0 && (
                    <div className="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50/80 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                        <span className="text-xs font-bold text-slate-600 dark:text-slate-300">
                            Agregar otra ruta a este mes:
                        </span>
                        <select
                            value={routeToAdd}
                            onChange={(e) => setRouteToAdd(e.target.value)}
                            className="min-w-[260px] rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                        >
                            <option value="">Seleccionar Origen → Destino...</option>
                            {remainingRoutesToAdd.map((r) => (
                                <option key={r.ruta_id} value={r.ruta_id}>
                                    {r.full_label}
                                </option>
                            ))}
                        </select>
                        <button
                            type="button"
                            onClick={handleAddRoute}
                            disabled={!routeToAdd}
                            className="inline-flex items-center gap-1 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-100 disabled:opacity-50 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                        >
                            <Plus className="h-3.5 w-3.5" />
                            Agregar ruta
                        </button>
                    </div>
                )}

                {visibleRows.length === 0 ? (
                    <div className="p-10 text-center">
                        <Package className="mx-auto h-10 w-10 text-slate-300 dark:text-slate-700" />
                        <p className="mt-3 text-sm font-bold text-slate-700 dark:text-slate-200">
                            {rows.length === 0
                                ? `Sin carga registrada en ${filters.monthName} ${filters.year}`
                                : 'No se encontraron rutas con ese filtro'}
                        </p>
                        {rows.length === 0 && canEdit && (
                            <button
                                type="button"
                                onClick={() => openNewMonthModal(filters.year, filters.month)}
                                className="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700"
                            >
                                <Plus className="h-4 w-4" />
                                Registrar carga de {filters.monthName} {filters.year}
                            </button>
                        )}
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="px-5 py-3">Origen → Destino</th>
                                    <th className="w-40 px-4 py-3 text-right">Peso (Kg)</th>
                                    <th className="w-44 px-4 py-3 text-right">Ingresos (Bs.)</th>
                                    <th className="w-28 px-4 py-3 text-right">Bs. / Kg</th>
                                    <th className="w-44 px-5 py-3 text-right">Participación</th>
                                    {isEditing && <th className="w-14 px-3 py-3 text-center">Quitar</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {visibleRows.map((r) => {
                                    const kg = toNum(r.peso_kg);
                                    const bs = toNum(r.ingresos_bs);
                                    const ratio = kg > 0 ? bs / kg : 0;
                                    const pct = displayBs > 0 ? (bs / displayBs) * 100 : 0;

                                    return (
                                        <tr
                                            key={r.ruta_id}
                                            className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                        >
                                            <td className="px-5 py-3">
                                                <div className="flex items-center gap-2">
                                                    <span className="rounded-lg bg-sky-50 px-2 py-0.5 text-[11px] font-extrabold text-sky-700 dark:bg-sky-950/70 dark:text-sky-300">
                                                        {r.origen} → {r.destino}
                                                    </span>
                                                    <span className="font-medium text-slate-600 dark:text-slate-300">
                                                        {r.ori_city} → {r.dst_city}
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {isEditing ? (
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        placeholder="0.00"
                                                        value={r.peso_kg}
                                                        onChange={(e) =>
                                                            updateDraftField(r.ruta_id, 'peso_kg', e.target.value)
                                                        }
                                                        className="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right text-xs font-bold text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                                                    />
                                                ) : (
                                                    <span className="font-semibold text-slate-800 dark:text-slate-200">
                                                        {formatNumber(kg, 2)} Kg
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {isEditing ? (
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        placeholder="0.00"
                                                        value={r.ingresos_bs}
                                                        onChange={(e) =>
                                                            updateDraftField(r.ruta_id, 'ingresos_bs', e.target.value)
                                                        }
                                                        className="w-36 rounded-lg border border-emerald-300 bg-emerald-50/40 px-2.5 py-1.5 text-right text-xs font-extrabold text-emerald-900 focus:border-emerald-500 focus:outline-none dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200"
                                                    />
                                                ) : (
                                                    <span className="font-extrabold text-emerald-700 dark:text-emerald-400">
                                                        {formatBs(bs)}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                    {ratio > 0 ? `Bs. ${formatNumber(ratio, 2)}` : '—'}
                                                </span>
                                            </td>
                                            <td className="px-5 py-3 text-right">
                                                <div className="flex items-center justify-end gap-2">
                                                    <div className="h-1.5 w-20 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                        <div
                                                            className="h-full rounded-full bg-sky-500"
                                                            style={{ width: `${Math.min(100, Math.max(0, pct))}%` }}
                                                        />
                                                    </div>
                                                    <span className="w-11 text-right font-bold text-slate-600 dark:text-slate-300">
                                                        {pct.toFixed(1)}%
                                                    </span>
                                                </div>
                                            </td>
                                            {isEditing && (
                                                <td className="px-3 py-3 text-center">
                                                    <button
                                                        type="button"
                                                        onClick={() => removeDraftRow(r.ruta_id)}
                                                        title="Quitar ruta del mes"
                                                        className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </button>
                                                </td>
                                            )}
                                        </tr>
                                    );
                                })}
                            </tbody>
                            <tfoot className="border-t-2 border-slate-200 bg-slate-50 font-black tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800/80 dark:text-white">
                                <tr>
                                    <td className="px-5 py-3 uppercase">
                                        Total {filters.monthName} {filters.year} ({displayCount} rutas)
                                    </td>
                                    <td className="px-4 py-3 text-right">{formatNumber(displayKg, 2)} Kg</td>
                                    <td className="px-4 py-3 text-right text-emerald-700 dark:text-emerald-400">
                                        {formatBs(displayBs)}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {displayAvg > 0 ? `Bs. ${formatNumber(displayAvg, 2)}` : '—'}
                                    </td>
                                    <td className="px-5 py-3 text-right">100.0%</td>
                                    {isEditing && <td />}
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                )}
            </Card>

            {/* Modal: Nuevo Registro Mensual de Carga */}
            {modalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Registro Mensual de Carga en Lote
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    Ingresa Peso (Kg) e Ingresos (Bs.) solo en los tramos Origen → Destino con
                                    movimiento; los vacíos se omiten automáticamente.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setModalOpen(false)}
                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        {/* Modal controls */}
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <div className="flex flex-wrap items-center gap-2">
                                <select
                                    value={modalYear}
                                    onChange={(e) => handleModalPeriodChange(Number(e.target.value), modalMonth)}
                                    className="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                >
                                    {filters.years.map((y) => (
                                        <option key={y} value={y}>
                                            {y}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    value={modalMonth}
                                    onChange={(e) => handleModalPeriodChange(modalYear, Number(e.target.value))}
                                    className="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                >
                                    {MESES_LIST.map((m) => (
                                        <option key={m.value} value={m.value}>
                                            {m.label}
                                        </option>
                                    ))}
                                </select>
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="text"
                                        value={modalSearch}
                                        onChange={(e) => setModalSearch(e.target.value)}
                                        placeholder="Filtrar tramo..."
                                        className="w-44 rounded-xl border border-slate-200 bg-white py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div className="flex items-center gap-3 text-xs tabular-nums">
                                <span className="font-semibold text-slate-500 dark:text-slate-400">
                                    Rutas: <strong className="text-slate-900 dark:text-white">{modalSummary.count}</strong>
                                </span>
                                <span className="font-semibold text-slate-500 dark:text-slate-400">
                                    Peso:{' '}
                                    <strong className="text-slate-900 dark:text-white">
                                        {formatNumber(modalSummary.totalKg, 2)} Kg
                                    </strong>
                                </span>
                                <span className="font-semibold text-emerald-700 dark:text-emerald-400">
                                    {formatBs(modalSummary.totalBs)}
                                </span>
                            </div>
                        </div>

                        {/* Modal routes list */}
                        <div className="flex-1 overflow-y-auto px-5 py-3">
                            {modalLoading ? (
                                <div className="py-12 text-center text-xs font-semibold text-slate-500">
                                    Cargando datos del período...
                                </div>
                            ) : (
                                <table className="w-full text-left text-xs">
                                    <thead className="sticky top-0 bg-white text-[10px] font-bold uppercase text-slate-400 dark:bg-slate-900">
                                        <tr className="border-b border-slate-200 dark:border-slate-800">
                                            <th className="py-2">Tramo Origen → Destino</th>
                                            <th className="w-36 py-2 text-right">Peso (Kg)</th>
                                            <th className="w-40 py-2 text-right">Ingresos (Bs.)</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/70">
                                        {modalVisibleRoutes.map((r) => {
                                            const val = modalValues[r.ruta_id] ?? { peso_kg: '', ingresos_bs: '' };
                                            const filled = toNum(val.peso_kg) > 0 || toNum(val.ingresos_bs) > 0;
                                            return (
                                                <tr
                                                    key={r.ruta_id}
                                                    className={cn(
                                                        filled && 'bg-emerald-50/40 dark:bg-emerald-950/20',
                                                    )}
                                                >
                                                    <td className="py-2 pr-3">
                                                        <span className="rounded bg-sky-50 px-1.5 py-0.5 text-[11px] font-extrabold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                                            {r.label}
                                                        </span>
                                                        <span className="ml-2 text-slate-600 dark:text-slate-300">
                                                            {r.ori_city} → {r.dst_city}
                                                        </span>
                                                    </td>
                                                    <td className="py-1.5 text-right">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="0.00"
                                                            value={val.peso_kg}
                                                            onChange={(e) =>
                                                                setModalValues((prev) => ({
                                                                    ...prev,
                                                                    [r.ruta_id]: {
                                                                        ...(prev[r.ruta_id] ?? {
                                                                            peso_kg: '',
                                                                            ingresos_bs: '',
                                                                        }),
                                                                        peso_kg: e.target.value,
                                                                    },
                                                                }))
                                                            }
                                                            className="w-32 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-right text-xs font-bold tabular-nums focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                        />
                                                    </td>
                                                    <td className="py-1.5 text-right">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="0.00"
                                                            value={val.ingresos_bs}
                                                            onChange={(e) =>
                                                                setModalValues((prev) => ({
                                                                    ...prev,
                                                                    [r.ruta_id]: {
                                                                        ...(prev[r.ruta_id] ?? {
                                                                            peso_kg: '',
                                                                            ingresos_bs: '',
                                                                        }),
                                                                        ingresos_bs: e.target.value,
                                                                    },
                                                                }))
                                                            }
                                                            className="w-36 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-right text-xs font-bold tabular-nums focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                        />
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            )}
                        </div>

                        <div className="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-3.5 dark:border-slate-800">
                            <button
                                type="button"
                                onClick={() => setModalOpen(false)}
                                className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                disabled={modalSaving || modalLoading}
                                onClick={handleSaveModal}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-2 text-xs font-extrabold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <Save className="h-4 w-4" />
                                {modalSaving ? 'Guardando...' : 'Guardar Carga del Mes'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
