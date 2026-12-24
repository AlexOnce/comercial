import { useEffect, useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRightLeft,
    Calendar,
    Calculator,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    FileSpreadsheet,
    Globe2,
    MapPin,
    RefreshCw,
    Save,
    Search,
    Settings,
    Trash2,
    Wrench,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader } from '@/components/ui/Card';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface RegionalOption {
    id: number;
    name: string;
}

interface SavedLine {
    quantity: number;
    unit_price: number;
    currency: 'USD' | 'BOB';
    amount_bob_nacional: number;
    importe_internacional: number;
    observaciones: string;
}

interface ServiceItem {
    id: number;
    name: string;
    unit_price: number;
    currency: 'USD' | 'BOB';
    precio_variable: boolean;
    bloque: 'plataforma' | 'ruta' | 'carga';
    saved: SavedLine | null;
}

interface CategoryGroup {
    id: number;
    name: string;
    bloque: 'plataforma' | 'ruta' | 'carga';
    services: ServiceItem[];
}

interface DiaMesItem {
    day: number;
    date: string;
    has_data: boolean;
    total_bob: number;
    tc: number | null;
}

interface RegistroDiarioProps {
    canEdit: boolean;
    regionals: RegionalOption[];
    selectedRegionalId: number;
    fecha: string;
    latestFechaGlobal: string | null;
    exists: boolean;
    observacionesGeneral: string;
    tipoCambio: number;
    tcOrigen: string;
    sincronizarTcDia: boolean;
    categorias: CategoryGroup[];
    diasMes: DiaMesItem[];
    mesLabel: string;
    totalMesBob: number;
    diasCargadosCount: number;
}

interface EditableRow {
    service_id: number;
    name: string;
    category_id: number;
    category_name: string;
    bloque: 'plataforma' | 'ruta' | 'carga';
    currency: 'USD' | 'BOB';
    precio_variable: boolean;
    unit_price: string;
    quantity: string;
    amount_bob_nacional: string;
    importe_internacional: string;
    observaciones: string;
    manual_bob: boolean;
}

const BLOQUE_META = {
    plataforma: {
        label: 'Plataforma',
        badge: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-900',
        dot: 'bg-rose-500',
    },
    ruta: {
        label: 'Ruta Nacional',
        badge: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-900',
        dot: 'bg-amber-500',
    },
    carga: {
        label: 'Inspección Carga',
        badge: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-900',
        dot: 'bg-sky-500',
    },
};

function toNum(v: string): number {
    const n = parseFloat(v);
    return Number.isFinite(n) && n >= 0 ? n : 0;
}

function round2(n: number): number {
    return Math.round(n * 100) / 100;
}

function addDays(isoDate: string, delta: number): string {
    const [y, m, d] = isoDate.split('-').map(Number);
    const dt = new Date(Date.UTC(y, m - 1, d + delta));
    return dt.toISOString().slice(0, 10);
}

function buildRowsFromProps(categorias: CategoryGroup[]): Record<number, EditableRow> {
    const map: Record<number, EditableRow> = {};
    for (const cat of categorias) {
        for (const srv of cat.services) {
            const s = srv.saved;
            map[srv.id] = {
                service_id: srv.id,
                name: srv.name,
                category_id: cat.id,
                category_name: cat.name,
                bloque: srv.bloque,
                currency: srv.currency,
                precio_variable: srv.precio_variable,
                unit_price: String(srv.unit_price),
                quantity: s && s.quantity > 0 ? String(s.quantity) : '',
                amount_bob_nacional: s && s.amount_bob_nacional > 0 ? s.amount_bob_nacional.toFixed(2) : '',
                importe_internacional: s && s.importe_internacional > 0 ? s.importe_internacional.toFixed(2) : '',
                observaciones: s?.observaciones ?? '',
                manual_bob: Boolean(s && s.amount_bob_nacional > 0),
            };
        }
    }
    return map;
}

export default function SatRegistroDiario(props: RegistroDiarioProps) {
    const {
        canEdit,
        regionals,
        selectedRegionalId,
        fecha,
        latestFechaGlobal,
        exists,
        observacionesGeneral,
        tipoCambio,
        tcOrigen,
        sincronizarTcDia,
        categorias,
        diasMes,
        mesLabel,
        totalMesBob,
        diasCargadosCount,
    } = props;

    const [rows, setRows] = useState<Record<number, EditableRow>>(() => buildRowsFromProps(categorias));
    const [tcInput, setTcInput] = useState<string>(tipoCambio.toFixed(4));
    const [syncTc, setSyncTc] = useState<boolean>(sincronizarTcDia);
    const [obsGen, setObsGen] = useState<string>(observacionesGeneral);
    const [selectedCat, setSelectedCat] = useState<number | 'all'>('all');
    const [onlyActive, setOnlyActive] = useState<boolean>(false);
    const [showInt, setShowInt] = useState<boolean>(() =>
        categorias.some((c) => c.services.some((s) => (s.saved?.importe_internacional ?? 0) > 0)),
    );
    const [search, setSearch] = useState<string>('');
    const [saving, setSaving] = useState<boolean>(false);
    const [dirty, setDirty] = useState<boolean>(false);
    const [recalcToast, setRecalcToast] = useState<string | null>(null);

    // Modals
    const [moveOpen, setMoveOpen] = useState<boolean>(false);
    const [moveRegId, setMoveRegId] = useState<number>(selectedRegionalId);
    const [moveFecha, setMoveFecha] = useState<string>(fecha);
    const [deleteOpen, setDeleteOpen] = useState<boolean>(false);

    useEffect(() => {
        setRows(buildRowsFromProps(categorias));
        setTcInput(tipoCambio.toFixed(4));
        setSyncTc(sincronizarTcDia);
        setObsGen(observacionesGeneral);
        setShowInt(categorias.some((c) => c.services.some((s) => (s.saved?.importe_internacional ?? 0) > 0)));
        setDirty(false);
        setMoveRegId(selectedRegionalId);
        setMoveFecha(fecha);
    }, [selectedRegionalId, fecha, exists, tipoCambio, sincronizarTcDia, observacionesGeneral, categorias]);

    const tcNum = useMemo(() => {
        const v = parseFloat(tcInput);
        return Number.isFinite(v) && v > 0 ? v : tipoCambio;
    }, [tcInput, tipoCambio]);

    const currentRegional = useMemo(
        () => regionals.find((r) => r.id === selectedRegionalId),
        [regionals, selectedRegionalId],
    );

    const [yearPart, monthPart] = useMemo(() => {
        const parts = fecha.split('-');
        return [Number(parts[0]), Number(parts[1])];
    }, [fecha]);

    const navigateTo = (nextReg: number, nextFecha: string) => {
        router.get(
            '/app/sat/registro-diario',
            { regional: nextReg, fecha: nextFecha },
            { preserveScroll: false },
        );
    };

    const updateRow = (serviceId: number, patch: Partial<EditableRow>) => {
        setRows((prev) => {
            const cur = prev[serviceId];
            if (!cur) return prev;
            return { ...prev, [serviceId]: { ...cur, ...patch } };
        });
        setDirty(true);
    };

    const handleQuantityChange = (serviceId: number, val: string) => {
        setRows((prev) => {
            const cur = prev[serviceId];
            if (!cur) return prev;
            const qty = toNum(val);
            const up = toNum(cur.unit_price);
            let nextBob = '';
            if (qty > 0 && up > 0) {
                const computed = cur.currency === 'USD' ? round2(qty * up * tcNum) : round2(qty * up);
                nextBob = computed.toFixed(2);
            }
            return {
                ...prev,
                [serviceId]: {
                    ...cur,
                    quantity: val,
                    amount_bob_nacional: nextBob,
                    manual_bob: false,
                },
            };
        });
        setDirty(true);
    };

    const handleUnitPriceChange = (serviceId: number, val: string) => {
        setRows((prev) => {
            const cur = prev[serviceId];
            if (!cur) return prev;
            const qty = toNum(cur.quantity);
            const up = toNum(val);
            let nextBob = cur.amount_bob_nacional;
            if (qty > 0 && !cur.manual_bob) {
                const computed = cur.currency === 'USD' ? round2(qty * up * tcNum) : round2(qty * up);
                nextBob = computed > 0 ? computed.toFixed(2) : '';
            }
            return {
                ...prev,
                [serviceId]: { ...cur, unit_price: val, amount_bob_nacional: nextBob },
            };
        });
        setDirty(true);
    };

    const handleBobNacChange = (serviceId: number, val: string) => {
        updateRow(serviceId, { amount_bob_nacional: val, manual_bob: val.trim() !== '' });
    };

    const recalculateUsdWithTc = () => {
        let updated = 0;
        setRows((prev) => {
            const next = { ...prev };
            for (const key of Object.keys(next)) {
                const id = Number(key);
                const r = next[id];
                const qty = toNum(r.quantity);
                const up = toNum(r.unit_price);
                if (r.currency === 'USD' && qty > 0 && up > 0) {
                    const computed = round2(qty * up * tcNum);
                    next[id] = {
                        ...r,
                        amount_bob_nacional: computed.toFixed(2),
                        manual_bob: false,
                    };
                    updated++;
                }
            }
            return next;
        });
        setDirty(true);
        setRecalcToast(`Recalculados ${updated} servicios en USD con TC Bs. ${tcNum.toFixed(4)}`);
        setTimeout(() => setRecalcToast(null), 4000);
    };

    // Pure cent-integer totals
    const totals = useMemo(() => {
        const bloques = { plataforma: 0, ruta: 0, carga: 0 };
        const byCategory: Record<number, { cents: number; activeCount: number }> = {};
        let activeLines = 0;

        for (const r of Object.values(rows)) {
            const qty = toNum(r.quantity);
            const bobNacCents = Math.round(toNum(r.amount_bob_nacional) * 100);
            const bobIntCents = Math.round(toNum(r.importe_internacional) * 100);
            const lineCents = bobNacCents + bobIntCents;

            if (!byCategory[r.category_id]) {
                byCategory[r.category_id] = { cents: 0, activeCount: 0 };
            }
            byCategory[r.category_id].cents += lineCents;
            bloques[r.bloque] += lineCents;

            if (qty > 0 || lineCents > 0) {
                activeLines++;
                byCategory[r.category_id].activeCount++;
            }
        }

        const totalCents = bloques.plataforma + bloques.ruta + bloques.carga;
        return {
            plataforma: bloques.plataforma / 100,
            ruta: bloques.ruta / 100,
            carga: bloques.carga / 100,
            total: totalCents / 100,
            activeLines,
            byCategory,
        };
    }, [rows]);

    const visibleCategorias = useMemo(() => {
        const q = search.trim().toLowerCase();
        return categorias
            .filter((cat) => selectedCat === 'all' || cat.id === selectedCat)
            .map((cat) => {
                const svcs = cat.services.filter((srv) => {
                    const r = rows[srv.id];
                    if (q && !srv.name.toLowerCase().includes(q) && !cat.name.toLowerCase().includes(q)) {
                        return false;
                    }
                    if (onlyActive && r) {
                        const hasVal =
                            toNum(r.quantity) > 0 ||
                            toNum(r.amount_bob_nacional) > 0 ||
                            toNum(r.importe_internacional) > 0;
                        if (!hasVal) return false;
                    }
                    return true;
                });
                return { ...cat, services: svcs };
            })
            .filter((cat) => cat.services.length > 0);
    }, [categorias, selectedCat, search, onlyActive, rows]);

    const handleSave = () => {
        if (!canEdit || saving) return;
        const lines = Object.values(rows)
            .filter((r) => {
                return (
                    toNum(r.quantity) > 0 ||
                    toNum(r.amount_bob_nacional) > 0 ||
                    toNum(r.importe_internacional) > 0
                );
            })
            .map((r) => ({
                service_id: r.service_id,
                quantity: toNum(r.quantity),
                unit_price: toNum(r.unit_price),
                currency: r.currency,
                amount_bob_nacional: r.amount_bob_nacional.trim() !== '' ? toNum(r.amount_bob_nacional) : null,
                importe_internacional: toNum(r.importe_internacional),
                observaciones: r.observaciones.trim() || null,
            }));

        setSaving(true);
        router.post(
            '/app/sat/registro-diario',
            {
                regional_id: selectedRegionalId,
                fecha,
                tipo_cambio: tcNum,
                sincronizar_tc_dia: syncTc,
                observaciones_general: obsGen.trim() || null,
                lines,
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const handleMove = () => {
        router.post(
            '/app/sat/registro-diario/mover',
            {
                regional_id: selectedRegionalId,
                fecha,
                nueva_regional_id: moveRegId,
                nueva_fecha: moveFecha,
            },
            {
                onSuccess: () => setMoveOpen(false),
            },
        );
    };

    const handleDelete = () => {
        router.delete('/app/sat/registro-diario', {
            data: { regional_id: selectedRegionalId, fecha },
            onSuccess: () => setDeleteOpen(false),
        });
    };

    return (
        <AppLayout
            title="Servicios SAT · Registro Diario"
            subtitle={`Carga operativa diaria con suma exacta en centavos · ${currentRegional?.name ?? ''}`}
        >
            <Head title="SAT Registro Diario" />

            {/* Sub-navigation pills */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href={`/app/sat/registro-diario?regional=${selectedRegionalId}&fecha=${fecha}`}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <Wrench className="h-3.5 w-3.5" />
                        Registro Diario
                    </Link>
                    <Link
                        href={`/app/sat/reporte-mensual?regional=${selectedRegionalId}&ano=${yearPart}&mes=${monthPart}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <FileSpreadsheet className="h-3.5 w-3.5" />
                        Reporte Mensual
                    </Link>
                    <Link
                        href={`/app/sat/configuracion?regional=${selectedRegionalId}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Settings className="h-3.5 w-3.5" />
                        Configuración SAT
                    </Link>
                </div>

                {dirty && (
                    <span className="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300">
                        Cambios sin guardar
                    </span>
                )}
            </div>

            {recalcToast && (
                <div className="mb-4 flex items-center justify-between rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs font-semibold text-sky-800 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300">
                    <span>{recalcToast}</span>
                    <button type="button" onClick={() => setRecalcToast(null)}>
                        <X className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}

            {/* Regional Pills + Date + Tipo de Cambio */}
            <Card className="mb-5">
                <div className="space-y-4 p-4 sm:p-5">
                    {/* Regionales */}
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="mr-1 inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <MapPin className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                            Regional:
                        </span>
                        {regionals.map((reg) => {
                            const active = reg.id === selectedRegionalId;
                            return (
                                <button
                                    key={reg.id}
                                    type="button"
                                    onClick={() => navigateTo(reg.id, fecha)}
                                    className={cn(
                                        'rounded-xl border px-3 py-1.5 text-xs font-bold transition-all',
                                        active
                                            ? 'border-sky-600 bg-sky-600 text-white shadow-xs'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-sky-300 hover:bg-sky-50/60 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200 dark:hover:border-sky-800',
                                    )}
                                >
                                    {reg.name}
                                </button>
                            );
                        })}
                    </div>

                    {/* Fecha + Tipo de cambio */}
                    <div className="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 lg:grid-cols-12 dark:border-slate-800">
                        {/* Date picker */}
                        <div className="flex flex-wrap items-center gap-2 lg:col-span-5">
                            <span className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 dark:text-slate-300">
                                <Calendar className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                                Fecha:
                            </span>
                            <div className="inline-flex items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    onClick={() => navigateTo(selectedRegionalId, addDays(fecha, -1))}
                                    title="Día anterior"
                                    className="px-2.5 py-2 text-slate-600 transition-colors hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-slate-700"
                                >
                                    <ChevronLeft className="h-4 w-4" />
                                </button>
                                <input
                                    type="date"
                                    value={fecha}
                                    onChange={(e) => e.target.value && navigateTo(selectedRegionalId, e.target.value)}
                                    className="bg-transparent px-2 py-1.5 text-xs font-bold text-slate-900 focus:outline-none dark:text-white"
                                />
                                <button
                                    type="button"
                                    onClick={() => navigateTo(selectedRegionalId, addDays(fecha, 1))}
                                    title="Día siguiente"
                                    className="px-2.5 py-2 text-slate-600 transition-colors hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-slate-700"
                                >
                                    <ChevronRight className="h-4 w-4" />
                                </button>
                            </div>

                            {exists ? (
                                <span className="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                    Día registrado
                                </span>
                            ) : (
                                <span className="rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                                    Sin registro
                                </span>
                            )}

                            {latestFechaGlobal && latestFechaGlobal !== fecha && (
                                <button
                                    type="button"
                                    onClick={() => navigateTo(selectedRegionalId, latestFechaGlobal)}
                                    className="text-[11px] font-semibold text-sky-600 underline-offset-2 hover:underline dark:text-sky-400"
                                >
                                    Último ({latestFechaGlobal})
                                </button>
                            )}
                        </div>

                        {/* FX control */}
                        <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5 lg:col-span-7 dark:border-slate-700/80 dark:bg-slate-800/40">
                            <div className="flex flex-wrap items-center gap-2.5">
                                <label className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    TC Diario (Bs./USD):
                                </label>
                                <input
                                    type="number"
                                    step="0.0001"
                                    min="0.0001"
                                    disabled={!canEdit}
                                    value={tcInput}
                                    onChange={(e) => {
                                        setTcInput(e.target.value);
                                        setDirty(true);
                                    }}
                                    className="w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-right text-xs font-extrabold tabular-nums text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                                />
                                <span className="rounded-md bg-slate-200/80 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                    {tcOrigen}
                                </span>
                            </div>

                            {canEdit && (
                                <div className="flex flex-wrap items-center gap-3">
                                    <label className="inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                        <input
                                            type="checkbox"
                                            checked={syncTc}
                                            onChange={(e) => setSyncTc(e.target.checked)}
                                            className="rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                                        />
                                        Guardar TC oficial
                                    </label>
                                    <button
                                        type="button"
                                        onClick={recalculateUsdWithTc}
                                        className="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-700 transition-colors hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                                    >
                                        <RefreshCw className="h-3 w-3" />
                                        Recalcular USD
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </Card>

            {/* Tira de días del mes */}
            <Card className="mb-5">
                <CardHeader
                    title={`Calendario de Carga · ${mesLabel}`}
                    subtitle={`${diasCargadosCount} de ${diasMes.length} días registrados en ${currentRegional?.name ?? ''} · Acumulado del mes: ${formatBs(totalMesBob)}`}
                    icon={<Calendar className="h-4 w-4" />}
                    action={
                        <Link
                            href={`/app/sat/reporte-mensual?regional=${selectedRegionalId}&ano=${yearPart}&mes=${monthPart}`}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <FileSpreadsheet className="h-3.5 w-3.5" />
                            Ver Matriz Mensual
                        </Link>
                    }
                />
                <div className="grid grid-cols-7 gap-1.5 p-3 sm:grid-cols-11 md:grid-cols-16">
                    {diasMes.map((d) => {
                        const isSelected = d.date === fecha;
                        return (
                            <button
                                key={d.date}
                                type="button"
                                onClick={() => navigateTo(selectedRegionalId, d.date)}
                                title={
                                    d.has_data
                                        ? `${d.date} · ${formatBs(d.total_bob)}${d.tc ? ` · TC ${d.tc.toFixed(4)}` : ''}`
                                        : `${d.date} · Sin datos`
                                }
                                className={cn(
                                    'flex flex-col items-center justify-center rounded-xl border px-1 py-1.5 text-center transition-all',
                                    isSelected
                                        ? 'border-sky-600 bg-sky-600 text-white shadow-sm ring-2 ring-sky-600/30'
                                        : d.has_data
                                          ? 'border-emerald-200 bg-emerald-50/80 text-emerald-800 hover:border-emerald-400 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                          : 'border-slate-200/70 bg-slate-50/50 text-slate-400 hover:border-slate-300 hover:text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-500 dark:hover:text-slate-200',
                                )}
                            >
                                <span className="text-xs font-extrabold tabular-nums">
                                    {String(d.day).padStart(2, '0')}
                                </span>
                                <span
                                    className={cn(
                                        'mt-0.5 max-w-full truncate text-[9px] font-semibold tabular-nums',
                                        isSelected
                                            ? 'text-sky-100'
                                            : d.has_data
                                              ? 'text-emerald-700 dark:text-emerald-400'
                                              : 'text-transparent',
                                    )}
                                >
                                    {d.has_data ? formatBs(d.total_bob, true).replace('Bs. ', '') : '·'}
                                </span>
                            </button>
                        );
                    })}
                </div>
            </Card>

            {/* Filter & Search Bar */}
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        onClick={() => setSelectedCat('all')}
                        className={cn(
                            'rounded-xl border px-3 py-1.5 text-xs font-bold transition-colors',
                            selectedCat === 'all'
                                ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
                        )}
                    >
                        Todas ({Object.keys(rows).length})
                    </button>
                    {categorias.map((cat) => {
                        const info = totals.byCategory[cat.id];
                        const active = selectedCat === cat.id;
                        return (
                            <button
                                key={cat.id}
                                type="button"
                                onClick={() => setSelectedCat(cat.id)}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors',
                                    active
                                        ? 'border-sky-600 bg-sky-600 text-white'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
                                )}
                            >
                                <span className={cn('h-2 w-2 rounded-full', BLOQUE_META[cat.bloque].dot)} />
                                <span className="max-w-[160px] truncate">{cat.name}</span>
                                {(info?.activeCount ?? 0) > 0 && (
                                    <span
                                        className={cn(
                                            'rounded-md px-1.5 py-0.5 text-[10px] font-extrabold',
                                            active
                                                ? 'bg-white/20 text-white'
                                                : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
                                        )}
                                    >
                                        {info.activeCount}
                                    </span>
                                )}
                            </button>
                        );
                    })}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => setOnlyActive((v) => !v)}
                        className={cn(
                            'rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors',
                            onlyActive
                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
                        )}
                    >
                        Solo con movimiento ({totals.activeLines})
                    </button>
                    <button
                        type="button"
                        onClick={() => setShowInt((v) => !v)}
                        className={cn(
                            'inline-flex items-center gap-1 rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors',
                            showInt
                                ? 'border-indigo-600 bg-indigo-600 text-white'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
                        )}
                    >
                        <Globe2 className="h-3.5 w-3.5" />
                        Internacional
                    </button>
                    <div className="relative">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Buscar servicio..."
                            className="w-48 rounded-xl border border-slate-200 bg-white py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                        />
                    </div>
                </div>
            </div>

            {/* Services by Category */}
            <div className="space-y-4 pb-28">
                {visibleCategorias.length === 0 ? (
                    <Card className="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        No hay servicios que coincidan con los filtros actuales.
                    </Card>
                ) : (
                    visibleCategorias.map((cat) => {
                        const catSub = (totals.byCategory[cat.id]?.cents ?? 0) / 100;
                        const blkMeta = BLOQUE_META[cat.bloque];
                        return (
                            <Card key={cat.id} className="overflow-hidden">
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/60">
                                    <div className="flex items-center gap-2.5">
                                        <span
                                            className={cn(
                                                'rounded-lg border px-2 py-0.5 text-[10px] font-extrabold uppercase',
                                                blkMeta.badge,
                                            )}
                                        >
                                            {blkMeta.label}
                                        </span>
                                        <h3 className="text-xs font-extrabold uppercase tracking-wide text-slate-800 dark:text-slate-100">
                                            {cat.name}
                                        </h3>
                                    </div>
                                    <div className="text-xs font-extrabold tabular-nums text-slate-900 dark:text-white">
                                        Subtotal: {formatBs(catSub)}
                                    </div>
                                </div>

                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="border-b border-slate-100 bg-white text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-500">
                                            <tr>
                                                <th className="px-4 py-2.5">Servicio</th>
                                                <th className="w-32 px-2 py-2.5 text-right">Precio Unit.</th>
                                                <th className="w-28 px-2 py-2.5 text-right">Cantidad</th>
                                                <th className="w-36 px-2 py-2.5 text-right">Importe Nac. (Bs.)</th>
                                                {showInt && (
                                                    <th className="w-32 px-2 py-2.5 text-right">Internac. (Bs.)</th>
                                                )}
                                                <th className="w-44 px-2 py-2.5">Observación</th>
                                                <th className="w-32 px-4 py-2.5 text-right">Total Fila</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800/70">
                                            {cat.services.map((srv) => {
                                                const r = rows[srv.id];
                                                if (!r) return null;
                                                const rowCents =
                                                    Math.round(toNum(r.amount_bob_nacional) * 100) +
                                                    Math.round(toNum(r.importe_internacional) * 100);
                                                const hasVal = toNum(r.quantity) > 0 || rowCents > 0;

                                                return (
                                                    <tr
                                                        key={srv.id}
                                                        className={cn(
                                                            'transition-colors',
                                                            hasVal
                                                                ? 'bg-emerald-50/35 dark:bg-emerald-950/15'
                                                                : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/30',
                                                        )}
                                                    >
                                                        <td className="px-4 py-2">
                                                            <div className="font-semibold text-slate-800 dark:text-slate-100">
                                                                {srv.name}
                                                            </div>
                                                            <div className="mt-0.5 flex items-center gap-1.5">
                                                                <span
                                                                    className={cn(
                                                                        'rounded px-1.5 py-0.2 text-[9px] font-bold',
                                                                        r.currency === 'USD'
                                                                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                                                            : 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
                                                                    )}
                                                                >
                                                                    {r.currency}
                                                                </span>
                                                                {r.precio_variable && (
                                                                    <span className="rounded bg-amber-100 px-1.5 py-0.2 text-[9px] font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                                                        Variable
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </td>
                                                        <td className="px-2 py-2 text-right">
                                                            <input
                                                                type="number"
                                                                step="0.0001"
                                                                min="0"
                                                                disabled={!canEdit}
                                                                value={r.unit_price}
                                                                onChange={(e) =>
                                                                    handleUnitPriceChange(srv.id, e.target.value)
                                                                }
                                                                className="w-24 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-right text-xs font-medium tabular-nums text-slate-700 focus:border-sky-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200"
                                                            />
                                                        </td>
                                                        <td className="px-2 py-2 text-right">
                                                            <input
                                                                type="number"
                                                                step="0.01"
                                                                min="0"
                                                                placeholder="0"
                                                                disabled={!canEdit}
                                                                value={r.quantity}
                                                                onChange={(e) =>
                                                                    handleQuantityChange(srv.id, e.target.value)
                                                                }
                                                                className="w-24 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-right text-xs font-bold tabular-nums text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                            />
                                                        </td>
                                                        <td className="px-2 py-2 text-right">
                                                            <div className="relative inline-flex items-center">
                                                                <input
                                                                    type="number"
                                                                    step="0.01"
                                                                    min="0"
                                                                    placeholder="0.00"
                                                                    disabled={!canEdit}
                                                                    value={r.amount_bob_nacional}
                                                                    onChange={(e) =>
                                                                        handleBobNacChange(srv.id, e.target.value)
                                                                    }
                                                                    className={cn(
                                                                        'w-32 rounded-lg border px-2.5 py-1 text-right text-xs font-bold tabular-nums focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none',
                                                                        r.manual_bob && toNum(r.amount_bob_nacional) > 0
                                                                            ? 'border-emerald-300 bg-emerald-50/70 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200'
                                                                            : 'border-slate-200 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white',
                                                                    )}
                                                                />
                                                            </div>
                                                        </td>
                                                        {showInt && (
                                                            <td className="px-2 py-2 text-right">
                                                                <input
                                                                    type="number"
                                                                    step="0.01"
                                                                    min="0"
                                                                    placeholder="0.00"
                                                                    disabled={!canEdit}
                                                                    value={r.importe_internacional}
                                                                    onChange={(e) =>
                                                                        updateRow(srv.id, {
                                                                            importe_internacional: e.target.value,
                                                                        })
                                                                    }
                                                                    className="w-28 rounded-lg border border-indigo-200 bg-indigo-50/40 px-2.5 py-1 text-right text-xs font-bold tabular-nums text-indigo-900 focus:border-indigo-500 focus:outline-none dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-200"
                                                                />
                                                            </td>
                                                        )}
                                                        <td className="px-2 py-2">
                                                            <input
                                                                type="text"
                                                                maxLength={255}
                                                                placeholder="Nota..."
                                                                disabled={!canEdit}
                                                                value={r.observaciones}
                                                                onChange={(e) =>
                                                                    updateRow(srv.id, {
                                                                        observaciones: e.target.value,
                                                                    })
                                                                }
                                                                className="w-full rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                                            />
                                                        </td>
                                                        <td className="px-4 py-2 text-right font-extrabold tabular-nums text-slate-900 dark:text-white">
                                                            {rowCents > 0 ? formatNumber(rowCents / 100, 2) : '—'}
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>
                            </Card>
                        );
                    })
                )}

                {/* Observaciones Generales */}
                <Card className="p-4">
                    <label className="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                        Observaciones Generales del Día ({fecha})
                    </label>
                    <input
                        type="text"
                        maxLength={500}
                        disabled={!canEdit}
                        value={obsGen}
                        onChange={(e) => {
                            setObsGen(e.target.value);
                            setDirty(true);
                        }}
                        placeholder="Ej. Observaciones de planilla NAABOL, novedades operativas..."
                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs text-slate-800 focus:border-sky-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </Card>
            </div>

            {/* Sticky Bottom Totals & Save Bar */}
            <div className="fixed right-0 bottom-0 left-0 z-20 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-2xl backdrop-blur-md lg:left-[258px] dark:border-slate-800 dark:bg-slate-900/95">
                <div className="mx-auto flex max-w-[1600px] flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap items-center gap-4 text-xs">
                        <div className="hidden items-center gap-1.5 sm:flex">
                            <Calculator className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                            <span className="font-semibold text-slate-500 dark:text-slate-400">
                                {totals.activeLines} líneas
                            </span>
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase text-rose-600 dark:text-rose-400">
                                Plataforma
                            </span>
                            <div className="font-extrabold tabular-nums text-slate-800 dark:text-slate-100">
                                {formatBs(totals.plataforma)}
                            </div>
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase text-amber-600 dark:text-amber-400">
                                Ruta
                            </span>
                            <div className="font-extrabold tabular-nums text-slate-800 dark:text-slate-100">
                                {formatBs(totals.ruta)}
                            </div>
                        </div>
                        <div>
                            <span className="text-[10px] font-bold uppercase text-sky-600 dark:text-sky-400">
                                Carga
                            </span>
                            <div className="font-extrabold tabular-nums text-slate-800 dark:text-slate-100">
                                {formatBs(totals.carga)}
                            </div>
                        </div>
                        <div className="border-l border-slate-200 pl-4 dark:border-slate-700">
                            <span className="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400">
                                Total Día
                            </span>
                            <div className="text-base font-black tabular-nums text-slate-900 dark:text-white">
                                {formatBs(totals.total)}
                            </div>
                        </div>
                    </div>

                    {canEdit && (
                        <div className="flex flex-wrap items-center gap-2">
                            {exists && (
                                <>
                                    <button
                                        type="button"
                                        onClick={() => setMoveOpen(true)}
                                        className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                    >
                                        <ArrowRightLeft className="h-3.5 w-3.5" />
                                        Mover
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setDeleteOpen(true)}
                                        className="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                        Eliminar
                                    </button>
                                </>
                            )}
                            <button
                                type="button"
                                disabled={saving}
                                onClick={handleSave}
                                className="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-5 py-2 text-xs font-extrabold text-white shadow-sm shadow-sky-600/25 transition-all hover:bg-sky-700 disabled:opacity-60"
                            >
                                <Save className="h-4 w-4" />
                                {saving ? 'Guardando...' : 'Guardar Día'}
                            </button>
                        </div>
                    )}
                </div>
            </div>

            {/* Modal Mover Día */}
            {moveOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                Mover Registro Diario
                            </h3>
                            <button
                                type="button"
                                onClick={() => setMoveOpen(false)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <p className="mb-4 text-xs text-slate-500 dark:text-slate-400">
                            Origen: <strong>{currentRegional?.name}</strong> · <strong>{fecha}</strong>
                        </p>
                        <div className="space-y-3">
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Regional Destino
                                </label>
                                <select
                                    value={moveRegId}
                                    onChange={(e) => setMoveRegId(Number(e.target.value))}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    {regionals.map((r) => (
                                        <option key={r.id} value={r.id}>
                                            {r.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Fecha Destino
                                </label>
                                <input
                                    type="date"
                                    value={moveFecha}
                                    onChange={(e) => setMoveFecha(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>
                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setMoveOpen(false)}
                                className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                onClick={handleMove}
                                className="rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700"
                            >
                                Confirmar Traslado
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Modal Eliminar Día */}
            {deleteOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <h3 className="text-sm font-extrabold text-rose-600 dark:text-rose-400">
                            ¿Eliminar registro SAT del {fecha}?
                        </h3>
                        <p className="mt-2 text-xs text-slate-600 dark:text-slate-300">
                            Se eliminarán todas las líneas guardadas para <strong>{currentRegional?.name}</strong> en
                            esta fecha ({formatBs(totals.total)}). Esta acción no se puede deshacer.
                        </p>
                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setDeleteOpen(false)}
                                className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                onClick={handleDelete}
                                className="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700"
                            >
                                Sí, Eliminar Día
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
