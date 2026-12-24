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
    BarChart3,
    Building2,
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    Edit3,
    FileSpreadsheet,
    Plus,
    Power,
    Save,
    Sparkles,
    X,
    Zap,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { ChartTooltip } from '@/components/charts/ChartTooltip';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber, formatPct } from '@/lib/format';

interface AeropuertoItem {
    id: number;
    codigo: string;
    nombre: string;
    nombre_oficial: string | null;
}

interface EspacioItem {
    id: number;
    arrendamiento_aeropuerto_id: number;
    objeto: string;
    categoria: 'arrendamiento' | 'telefonia' | 'energia_electrica';
    canon_base_bs: number;
    descuento_pct: number;
    monto_mensual_fijo_bs: number;
    es_variable: boolean;
    orden: number;
    activo: boolean;
}

interface RegistroCell {
    id: number;
    monto_bs: number;
    estado: 'pagado' | 'pendiente';
    observaciones: string;
}

interface ArrendamientosPageProps {
    anio: number;
    availableYears: number[];
    initialAeropuertoId: number | null;
    initialTab: 'mensual' | 'resumen' | 'contratos';
    canEdit: boolean;
    aeropuertos: AeropuertoItem[];
    espaciosByAero: Record<number, EspacioItem[]>;
    registrosByEspacio: Record<number, Record<number, RegistroCell>>;
}

interface MonthEditItem {
    espacio_id: number;
    objeto: string;
    categoria: EspacioItem['categoria'];
    es_variable: boolean;
    monto_fijo: number;
    monto_bs: string;
    estado: 'pagado' | 'pendiente';
    observaciones: string;
}

const MESES = [
    'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
];

const MESES_CORTO = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

const CAT_LABELS: Record<EspacioItem['categoria'], string> = {
    arrendamiento: 'Espacio Comercial',
    telefonia: 'Telefonía',
    energia_electrica: 'Energía Eléctrica',
};

const CAT_STYLES: Record<EspacioItem['categoria'], string> = {
    arrendamiento: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
    telefonia: 'bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300',
    energia_electrica: 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
};

export default function ArrendamientosIndex({
    anio,
    availableYears,
    initialAeropuertoId,
    initialTab,
    canEdit,
    aeropuertos,
    espaciosByAero,
    registrosByEspacio,
}: ArrendamientosPageProps) {
    const { isDark } = useTheme();
    const [activeTab, setActiveTab] = useState<'mensual' | 'resumen' | 'contratos'>(initialTab);
    const [selectedAeroId, setSelectedAeroId] = useState<number | null>(
        initialAeropuertoId ?? aeropuertos[0]?.id ?? null,
    );
    const [filtroEstado, setFiltroEstado] = useState<'todos' | 'pagado' | 'pendiente'>('todos');

    // Slide-over editor mensual independiente
    const [editingMes, setEditingMes] = useState<number | null>(null);
    const [monthItems, setMonthItems] = useState<MonthEditItem[]>([]);
    const [savingMonth, setSavingMonth] = useState(false);

    // Nuevo aeropuerto
    const [showAeroForm, setShowAeroForm] = useState(false);
    const [aeroCodigo, setAeroCodigo] = useState('');
    const [aeroNombre, setAeroNombre] = useState('');
    const [aeroOficial, setAeroOficial] = useState('');
    const [savingAero, setSavingAero] = useState(false);

    // CRUD espacios / contratos
    const [editingEspId, setEditingEspId] = useState<number | null>(null);
    const [espObjeto, setEspObjeto] = useState('');
    const [espCategoria, setEspCategoria] = useState<EspacioItem['categoria']>('arrendamiento');
    const [espCanonBase, setEspCanonBase] = useState('0.00');
    const [espDescuento, setEspDescuento] = useState('0.00');
    const [espMontoFijo, setEspMontoFijo] = useState('0.00');
    const [espEsVariable, setEspEsVariable] = useState(false);
    const [savingEsp, setSavingEsp] = useState(false);

    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const selectedAero = useMemo(
        () => aeropuertos.find((a) => a.id === selectedAeroId) ?? aeropuertos[0] ?? null,
        [aeropuertos, selectedAeroId],
    );

    const espaciosAero = useMemo(
        () => (selectedAero ? espaciosByAero[selectedAero.id] ?? [] : []),
        [selectedAero, espaciosByAero],
    );

    // Cálculos consolidados instantáneos en cliente (0ms)
    const computed = useMemo(() => {
        const totalsByAero: Record<
            number,
            {
                arrendamiento: number;
                telefonia: number;
                energia_electrica: number;
                pagado: number;
                pendiente: number;
                total: number;
                monthly: number[];
            }
        > = {};

        const monthlyGlobal = Array.from({ length: 12 }, (_, idx) => ({
            mes: idx + 1,
            label: MESES_CORTO[idx],
            pagado: 0,
            pendiente: 0,
            total: 0,
        }));

        const allTotalsByAeroUnfiltered: Record<number, { total: number; pagado: number; pendiente: number }> = {};

        for (const a of aeropuertos) {
            totalsByAero[a.id] = {
                arrendamiento: 0,
                telefonia: 0,
                energia_electrica: 0,
                pagado: 0,
                pendiente: 0,
                total: 0,
                monthly: Array(12).fill(0),
            };
            allTotalsByAeroUnfiltered[a.id] = { total: 0, pagado: 0, pendiente: 0 };

            const list = espaciosByAero[a.id] ?? [];
            for (const esp of list) {
                const regs = registrosByEspacio[esp.id] ?? {};
                for (let m = 1; m <= 12; m++) {
                    const cell = regs[m];
                    if (!cell || cell.monto_bs <= 0) continue;

                    const val = cell.monto_bs;
                    allTotalsByAeroUnfiltered[a.id].total += val;
                    if (cell.estado === 'pagado') allTotalsByAeroUnfiltered[a.id].pagado += val;
                    else allTotalsByAeroUnfiltered[a.id].pendiente += val;

                    if (filtroEstado !== 'todos' && cell.estado !== filtroEstado) continue;

                    totalsByAero[a.id][esp.categoria] += val;
                    totalsByAero[a.id].total += val;
                    totalsByAero[a.id].monthly[m - 1] += val;
                    if (cell.estado === 'pagado') {
                        totalsByAero[a.id].pagado += val;
                        monthlyGlobal[m - 1].pagado += val;
                    } else {
                        totalsByAero[a.id].pendiente += val;
                        monthlyGlobal[m - 1].pendiente += val;
                    }
                    monthlyGlobal[m - 1].total += val;
                }
            }
        }

        const resumenGlobal = {
            arrendamiento: 0,
            telefonia: 0,
            energia_electrica: 0,
            pagado: 0,
            pendiente: 0,
            total: 0,
        };
        const chartByAirport = aeropuertos.map((a) => {
            const t = totalsByAero[a.id];
            resumenGlobal.arrendamiento += t.arrendamiento;
            resumenGlobal.telefonia += t.telefonia;
            resumenGlobal.energia_electrica += t.energia_electrica;
            resumenGlobal.pagado += t.pagado;
            resumenGlobal.pendiente += t.pendiente;
            resumenGlobal.total += t.total;
            return {
                id: a.id,
                codigo: a.codigo,
                nombre: a.nombre,
                pagado: Math.round(t.pagado * 100) / 100,
                pendiente: Math.round(t.pendiente * 100) / 100,
                total: Math.round(t.total * 100) / 100,
            };
        });

        return {
            totalsByAero,
            allTotalsByAeroUnfiltered,
            monthlyGlobal: monthlyGlobal.map((x) => ({
                ...x,
                pagado: Math.round(x.pagado * 100) / 100,
                pendiente: Math.round(x.pendiente * 100) / 100,
                total: Math.round(x.total * 100) / 100,
            })),
            resumenGlobal,
            chartByAirport,
        };
    }, [aeropuertos, espaciosByAero, registrosByEspacio, filtroEstado]);

    // Matriz del aeropuerto seleccionado
    const selectedMatrix = useMemo(() => {
        const rowTotals: Record<number, number> = {};
        const colTotals = Array(12).fill(0) as number[];
        const colStatus: ('pagado' | 'parcial' | 'pendiente' | 'vacio')[] = Array(12).fill('vacio');

        const pagCount = Array(12).fill(0) as number[];
        const penCount = Array(12).fill(0) as number[];

        for (const esp of espaciosAero) {
            let sum = 0;
            const regs = registrosByEspacio[esp.id] ?? {};
            for (let m = 1; m <= 12; m++) {
                const c = regs[m];
                if (c && c.monto_bs > 0) {
                    sum += c.monto_bs;
                    colTotals[m - 1] += c.monto_bs;
                    if (c.estado === 'pagado') pagCount[m - 1]++;
                    else penCount[m - 1]++;
                }
            }
            rowTotals[esp.id] = sum;
        }

        for (let i = 0; i < 12; i++) {
            if (pagCount[i] > 0 && penCount[i] === 0) colStatus[i] = 'pagado';
            else if (pagCount[i] > 0 && penCount[i] > 0) colStatus[i] = 'parcial';
            else if (penCount[i] > 0) colStatus[i] = 'pendiente';
            else colStatus[i] = 'vacio';
        }

        const mesesConDatos = colTotals.filter((v) => v > 0).length;
        return { rowTotals, colTotals, colStatus, mesesConDatos };
    }, [espaciosAero, registrosByEspacio]);

    const changeYear = (nextAnio: number) => {
        setEditingMes(null);
        router.get(
            '/app/arrendamientos-naabol',
            {
                anio: nextAnio,
                ...(selectedAero ? { aeropuerto: selectedAero.id } : {}),
                tab: activeTab,
            },
            { preserveScroll: true, replace: true },
        );
    };

    // --- Editor mensual ---
    const openMonthDrawer = (mes: number) => {
        if (!canEdit || !selectedAero) return;
        const items: MonthEditItem[] = [];
        for (const esp of espaciosAero) {
            const cell = registrosByEspacio[esp.id]?.[mes];
            if (!esp.activo && !cell) continue;
            items.push({
                espacio_id: esp.id,
                objeto: esp.objeto,
                categoria: esp.categoria,
                es_variable: esp.es_variable,
                monto_fijo: esp.monto_mensual_fijo_bs,
                monto_bs: cell ? cell.monto_bs.toFixed(2) : '',
                estado: cell ? cell.estado : 'pendiente',
                observaciones: cell ? cell.observaciones : '',
            });
        }
        setMonthItems(items);
        setEditingMes(mes);
    };

    const updateMonthItem = (idx: number, patch: Partial<MonthEditItem>) => {
        setMonthItems((prev) => prev.map((it, i) => (i === idx ? { ...it, ...patch } : it)));
    };

    const fillFixedInDrawer = () => {
        setMonthItems((prev) =>
            prev.map((it) => {
                if (it.monto_bs.trim() === '' && !it.es_variable && it.monto_fijo > 0) {
                    return { ...it, monto_bs: it.monto_fijo.toFixed(2) };
                }
                return it;
            }),
        );
    };

    const markAllPaidInDrawer = () => {
        setMonthItems((prev) =>
            prev.map((it) => {
                const n = Number(it.monto_bs.replace(',', '.'));
                if (!Number.isNaN(n) && n > 0) {
                    return { ...it, estado: 'pagado' };
                }
                return it;
            }),
        );
    };

    const drawerLiveTotal = useMemo(
        () =>
            monthItems.reduce((acc, it) => {
                const n = Number(it.monto_bs.replace(',', '.'));
                return acc + (!Number.isNaN(n) && n > 0 ? n : 0);
            }, 0),
        [monthItems],
    );

    const submitMonth = () => {
        if (!selectedAero || !editingMes) return;
        setSavingMonth(true);
        router.post(
            '/app/arrendamientos-naabol/mes',
            {
                aeropuerto_id: selectedAero.id,
                anio,
                mes: editingMes,
                items: monthItems.map((it) => {
                    const n = Number(it.monto_bs.replace(',', '.'));
                    return {
                        espacio_id: it.espacio_id,
                        monto_bs: !Number.isNaN(n) && n > 0 ? n : 0,
                        estado: it.estado,
                        observaciones: it.observaciones,
                    };
                }),
            },
            {
                preserveScroll: true,
                onSuccess: () => setEditingMes(null),
                onFinish: () => setSavingMonth(false),
            },
        );
    };

    // --- Contratos / Aeropuertos ---
    const recalcNeto = (baseStr: string, descStr: string) => {
        const b = Number(baseStr.replace(',', '.')) || 0;
        const d = Math.max(0, Math.min(100, Number(descStr.replace(',', '.')) || 0));
        setEspMontoFijo((b * (1 - d / 100)).toFixed(2));
    };

    const resetEspacioForm = () => {
        setEditingEspId(null);
        setEspObjeto('');
        setEspCategoria('arrendamiento');
        setEspCanonBase('0.00');
        setEspDescuento('0.00');
        setEspMontoFijo('0.00');
        setEspEsVariable(false);
    };

    const startEditEspacio = (esp: EspacioItem) => {
        setEditingEspId(esp.id);
        setEspObjeto(esp.objeto);
        setEspCategoria(esp.categoria);
        setEspCanonBase(esp.canon_base_bs.toFixed(2));
        setEspDescuento(esp.descuento_pct.toFixed(2));
        setEspMontoFijo(esp.monto_mensual_fijo_bs.toFixed(2));
        setEspEsVariable(esp.es_variable);
    };

    const submitAeropuerto = (e: React.FormEvent) => {
        e.preventDefault();
        if (!aeroCodigo.trim() || !aeroNombre.trim()) return;
        setSavingAero(true);
        router.post(
            '/app/arrendamientos-naabol/aeropuertos',
            {
                codigo: aeroCodigo.trim().toUpperCase(),
                nombre: aeroNombre.trim().toUpperCase(),
                nombre_oficial: aeroOficial.trim() || null,
                anio,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setAeroCodigo('');
                    setAeroNombre('');
                    setAeroOficial('');
                    setShowAeroForm(false);
                },
                onFinish: () => setSavingAero(false),
            },
        );
    };

    const submitEspacio = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedAero || !espObjeto.trim()) return;
        setSavingEsp(true);
        router.post(
            '/app/arrendamientos-naabol/espacios',
            {
                id: editingEspId,
                arrendamiento_aeropuerto_id: selectedAero.id,
                objeto: espObjeto.trim(),
                categoria: espCategoria,
                canon_base_bs: Number(espCanonBase.replace(',', '.')) || 0,
                descuento_pct: Number(espDescuento.replace(',', '.')) || 0,
                monto_mensual_fijo_bs: espEsVariable ? 0 : Number(espMontoFijo.replace(',', '.')) || 0,
                es_variable: espEsVariable,
                activo: true,
                anio,
            },
            {
                preserveScroll: true,
                onSuccess: () => resetEspacioForm(),
                onFinish: () => setSavingEsp(false),
            },
        );
    };

    const toggleEspacio = (esp: EspacioItem) => {
        router.post(`/app/arrendamientos-naabol/espacios/${esp.id}/toggle`, {}, { preserveScroll: true });
    };

    const selectedAeroTotals = selectedAero
        ? computed.allTotalsByAeroUnfiltered[selectedAero.id] ?? { total: 0, pagado: 0, pendiente: 0 }
        : { total: 0, pagado: 0, pendiente: 0 };

    const selectedPagPct =
        selectedAeroTotals.total > 0
            ? Math.round((selectedAeroTotals.pagado / selectedAeroTotals.total) * 1000) / 10
            : 0;

    return (
        <AppLayout
            title="Arrendamientos NAABOL"
            subtitle="Control mensual independiente de espacios comerciales, telefonía y energía eléctrica por aeropuerto"
        >
            <Head title="Arrendamientos NAABOL" />

            {/* Barra de pestañas y gestión */}
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm dark:border-slate-800 dark:bg-slate-900/90">
                <div className="flex flex-wrap items-center gap-2">
                    {[
                        { key: 'mensual' as const, label: 'Control Mensual (Ene–Dic)', icon: <FileSpreadsheet className="h-4 w-4" /> },
                        { key: 'resumen' as const, label: 'Resumen Consolidado', icon: <BarChart3 className="h-4 w-4" /> },
                        { key: 'contratos' as const, label: 'Espacios y Contratos', icon: <Building2 className="h-4 w-4" /> },
                    ].map((t) => (
                        <button
                            key={t.key}
                            type="button"
                            onClick={() => {
                                setActiveTab(t.key);
                                setEditingMes(null);
                            }}
                            className={cn(
                                'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-all',
                                activeTab === t.key
                                    ? 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'
                                    : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700',
                            )}
                        >
                            {t.icon}
                            <span>{t.label}</span>
                        </button>
                    ))}
                </div>

                <div className="flex items-center gap-2">
                    <Calendar className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                    <span className="text-xs font-bold text-slate-500 dark:text-slate-400">Gestión:</span>
                    <select
                        value={anio}
                        onChange={(e) => changeYear(Number(e.target.value))}
                        className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-800 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        {availableYears.map((y) => (
                            <option key={y} value={y}>
                                {y}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            {/* ===================== TAB 1: CONTROL MENSUAL ===================== */}
            {activeTab === 'mensual' && (
                <>
                    {/* Selector de Aeropuertos */}
                    <div className="mb-5 flex flex-wrap gap-2">
                        {aeropuertos.map((a) => {
                            const active = selectedAero?.id === a.id;
                            const tot = computed.allTotalsByAeroUnfiltered[a.id]?.total ?? 0;
                            return (
                                <button
                                    key={a.id}
                                    type="button"
                                    onClick={() => {
                                        setSelectedAeroId(a.id);
                                        setEditingMes(null);
                                    }}
                                    className={cn(
                                        'inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition-all',
                                        active
                                            ? 'border-slate-900 bg-slate-900 text-white shadow-sm dark:border-sky-500 dark:bg-sky-600'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800',
                                    )}
                                >
                                    <span>{a.nombre}</span>
                                    <span
                                        className={cn(
                                            'rounded-md px-1.5 py-0.5 text-[11px] font-bold tabular-nums',
                                            active
                                                ? 'bg-white/20 text-white'
                                                : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                        )}
                                    >
                                        {formatBs(tot)}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    {selectedAero && (
                        <>
                            {/* KPIs del aeropuerto */}
                            <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                <KpiCard
                                    label={`${selectedAero.nombre} · ${anio}`}
                                    value={formatBs(selectedAeroTotals.total)}
                                    subtext={`${espaciosAero.filter((e) => e.activo).length} contratos activos`}
                                    badge={selectedAero.codigo}
                                    tone="sky"
                                    icon={<Building2 className="h-5 w-5" />}
                                />
                                <KpiCard
                                    label="Pagado / Ejecutado"
                                    value={formatBs(selectedAeroTotals.pagado)}
                                    subtext={`${formatPct(selectedPagPct)} del total anual`}
                                    tone="emerald"
                                    icon={<CheckCircle2 className="h-5 w-5" />}
                                />
                                <KpiCard
                                    label="Pendiente / Proyectado"
                                    value={formatBs(selectedAeroTotals.pendiente)}
                                    subtext={`${formatPct(Math.max(0, 100 - selectedPagPct))} por regularizar`}
                                    tone="amber"
                                    icon={<Clock className="h-5 w-5" />}
                                />
                                <KpiCard
                                    label="Cobertura Mensual"
                                    value={`${selectedMatrix.mesesConDatos} / 12 meses`}
                                    subtext="Registros mensuales independientes"
                                    tone="slate"
                                    icon={<Calendar className="h-5 w-5" />}
                                />
                            </div>

                            {/* Matriz Mensual Independiente */}
                            <Card>
                                <CardHeader
                                    title={`${selectedAero.nombre_oficial ?? selectedAero.nombre} — Gestión ${anio}`}
                                    subtitle={
                                        canEdit
                                            ? 'Haz clic en cualquier mes o celda para editar sus importes independientes'
                                            : 'Vista de solo lectura'
                                    }
                                    icon={<FileSpreadsheet className="h-4 w-4" />}
                                    action={
                                        <div className="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                            <span className="inline-flex items-center gap-1.5">
                                                <span className="h-2.5 w-2.5 rounded-full bg-emerald-500" /> Pagado
                                            </span>
                                            <span className="inline-flex items-center gap-1.5">
                                                <span className="h-2.5 w-2.5 rounded-full bg-amber-500" /> Pendiente
                                            </span>
                                            <span className="inline-flex items-center gap-1.5">
                                                <span className="h-2.5 w-2.5 rounded-full bg-slate-300 dark:bg-slate-600" /> Sin registro
                                            </span>
                                        </div>
                                    }
                                />

                                <div className="overflow-x-auto">
                                    <table className="w-full border-collapse text-xs">
                                        <thead>
                                            <tr className="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-300">
                                                <th className="sticky left-0 z-20 min-w-[260px] border-r border-slate-200 bg-slate-50 px-4 py-3 text-left dark:border-slate-800 dark:bg-slate-800">
                                                    Objeto / Concepto
                                                </th>
                                                {MESES_CORTO.map((mLabel, idx) => {
                                                    const st = selectedMatrix.colStatus[idx];
                                                    const dotCls =
                                                        st === 'pagado'
                                                            ? 'bg-emerald-500'
                                                            : st === 'parcial'
                                                              ? 'bg-sky-500'
                                                              : st === 'pendiente'
                                                                ? 'bg-amber-500'
                                                                : 'bg-slate-300 dark:bg-slate-600';
                                                    return (
                                                        <th key={mLabel} className="min-w-[82px] px-2 py-2.5 text-right">
                                                            <button
                                                                type="button"
                                                                disabled={!canEdit}
                                                                onClick={() => openMonthDrawer(idx + 1)}
                                                                title={canEdit ? `Editar ${MESES[idx]} ${anio}` : undefined}
                                                                className={cn(
                                                                    'inline-flex w-full flex-col items-end gap-1 rounded-lg px-1.5 py-1 transition-colors',
                                                                    canEdit && 'hover:bg-sky-50 hover:text-sky-700 dark:hover:bg-sky-950/60 dark:hover:text-sky-300',
                                                                )}
                                                            >
                                                                <span className="flex items-center gap-1.5">
                                                                    <span>{mLabel}</span>
                                                                    <span className={cn('h-2 w-2 rounded-full', dotCls)} />
                                                                </span>
                                                            </button>
                                                        </th>
                                                    );
                                                })}
                                                <th className="min-w-[110px] px-4 py-3 text-right">Total {anio}</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/80">
                                            {espaciosAero
                                                .filter((esp) => esp.activo || (selectedMatrix.rowTotals[esp.id] ?? 0) > 0)
                                                .map((esp) => (
                                                    <tr key={esp.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                                        <td className="sticky left-0 z-10 border-r border-slate-200 bg-white px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900">
                                                            <div className="font-semibold leading-snug text-slate-900 dark:text-slate-100">
                                                                {esp.objeto}
                                                            </div>
                                                            <div className="mt-1 flex flex-wrap items-center gap-1.5">
                                                                <span
                                                                    className={cn(
                                                                        'rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase',
                                                                        CAT_STYLES[esp.categoria],
                                                                    )}
                                                                >
                                                                    {CAT_LABELS[esp.categoria]}
                                                                </span>
                                                                {esp.descuento_pct > 0 && (
                                                                    <span className="rounded-md bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                                                        -{formatNumber(esp.descuento_pct)}%
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </td>
                                                        {Array.from({ length: 12 }, (_, idx) => {
                                                            const m = idx + 1;
                                                            const cell = registrosByEspacio[esp.id]?.[m];
                                                            const cellCls = !cell
                                                                ? 'text-slate-300 hover:border-slate-300 dark:text-slate-600 dark:hover:border-slate-700'
                                                                : cell.estado === 'pagado'
                                                                  ? 'bg-emerald-50/90 text-emerald-800 hover:border-emerald-400 dark:bg-emerald-950/50 dark:text-emerald-300 dark:hover:border-emerald-700'
                                                                  : 'bg-amber-50/90 text-amber-800 hover:border-amber-400 dark:bg-amber-950/50 dark:text-amber-300 dark:hover:border-amber-700';

                                                            return (
                                                                <td key={m} className="px-1.5 py-1.5 text-right">
                                                                    <button
                                                                        type="button"
                                                                        disabled={!canEdit}
                                                                        onClick={() => openMonthDrawer(m)}
                                                                        title={
                                                                            cell
                                                                                ? `${MESES[idx]}: ${formatBs(cell.monto_bs)} (${cell.estado})${cell.observaciones ? ' · ' + cell.observaciones : ''}`
                                                                                : `${MESES[idx]}: sin registro`
                                                                        }
                                                                        className={cn(
                                                                            'w-full rounded-lg border border-transparent px-2 py-1.5 text-right font-semibold transition-all',
                                                                            cellCls,
                                                                            !canEdit && 'cursor-default',
                                                                        )}
                                                                    >
                                                                        {cell ? formatNumber(cell.monto_bs, 2) : '—'}
                                                                    </button>
                                                                </td>
                                                            );
                                                        })}
                                                        <td className="px-4 py-2.5 text-right font-extrabold text-slate-900 dark:text-white">
                                                            {formatBs(selectedMatrix.rowTotals[esp.id] ?? 0)}
                                                        </td>
                                                    </tr>
                                                ))}
                                            <tr className="border-t-2 border-slate-300 bg-slate-100/90 font-extrabold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                <td className="sticky left-0 z-10 border-r border-slate-300 bg-slate-100 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                                                    TOTAL MENSUAL (BS.)
                                                </td>
                                                {selectedMatrix.colTotals.map((tot, idx) => (
                                                    <td key={idx} className="px-2.5 py-3 text-right">
                                                        {tot > 0 ? formatNumber(tot, 2) : '—'}
                                                    </td>
                                                ))}
                                                <td className="px-4 py-3 text-right text-sky-700 dark:text-sky-400">
                                                    {formatBs(selectedAeroTotals.total)}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </Card>
                        </>
                    )}
                </>
            )}

            {/* ===================== TAB 2: RESUMEN CONSOLIDADO ===================== */}
            {activeTab === 'resumen' && (
                <>
                    <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <KpiCard
                            label={`Total Arrendamientos ${anio}`}
                            value={formatBs(computed.resumenGlobal.total)}
                            subtext={`${aeropuertos.length} aeropuertos activos`}
                            tone="sky"
                            icon={<Building2 className="h-5 w-5" />}
                        />
                        <KpiCard
                            label="Espacios Comerciales"
                            value={formatBs(computed.resumenGlobal.arrendamiento)}
                            subtext="Oficinas, counters, SAT y publicidad"
                            tone="indigo"
                            icon={<FileSpreadsheet className="h-5 w-5" />}
                        />
                        <KpiCard
                            label="Energía + Telefonía"
                            value={formatBs(computed.resumenGlobal.energia_electrica + computed.resumenGlobal.telefonia)}
                            subtext={`Luz: ${formatBs(computed.resumenGlobal.energia_electrica)} · Tel: ${formatBs(computed.resumenGlobal.telefonia)}`}
                            tone="amber"
                            icon={<Zap className="h-5 w-5" />}
                        />
                        <KpiCard
                            label="Pagado vs. Pendiente"
                            value={formatBs(computed.resumenGlobal.pagado)}
                            subtext={`Pendiente: ${formatBs(computed.resumenGlobal.pendiente)}`}
                            tone="emerald"
                            icon={<CheckCircle2 className="h-5 w-5" />}
                        />
                    </div>

                    {/* Gráficos Recharts side-by-side */}
                    <div className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
                        <Card className="xl:col-span-6">
                            <CardHeader
                                title="Arrendamientos por Aeropuerto (Pagado vs. Pendiente)"
                                subtitle={`Gestión ${anio}`}
                                icon={<Building2 className="h-4 w-4" />}
                            />
                            <div className="h-[290px] w-full p-4">
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart data={computed.chartByAirport} margin={{ top: 8, right: 12, left: 4, bottom: 0 }}>
                                        <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                        <XAxis dataKey="nombre" tick={{ fill: axisStroke, fontSize: 11 }} axisLine={false} tickLine={false} />
                                        <YAxis
                                            tick={{ fill: axisStroke, fontSize: 11 }}
                                            axisLine={false}
                                            tickLine={false}
                                            tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                            width={58}
                                        />
                                        <Tooltip content={<ChartTooltip valueType="bs" />} />
                                        <Legend wrapperStyle={{ fontSize: '12px' }} />
                                        <Bar dataKey="pagado" name="Pagado" stackId="a" fill="#10b981" maxBarSize={36} />
                                        <Bar dataKey="pendiente" name="Pendiente" stackId="a" fill="#f59e0b" radius={[6, 6, 0, 0]} maxBarSize={36} />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        </Card>

                        <Card className="xl:col-span-6">
                            <CardHeader
                                title="Evolución Mensual Independiente (Ene–Dic)"
                                subtitle="Total mensual sumado de los 7 aeropuertos"
                                icon={<BarChart3 className="h-4 w-4" />}
                            />
                            <div className="h-[290px] w-full p-4">
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart data={computed.monthlyGlobal} margin={{ top: 8, right: 12, left: 4, bottom: 0 }}>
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
                                        <Bar dataKey="pagado" name="Pagado" stackId="m" fill="#10b981" maxBarSize={32} />
                                        <Bar dataKey="pendiente" name="Pendiente" stackId="m" fill="#f59e0b" radius={[6, 6, 0, 0]} maxBarSize={32} />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        </Card>
                    </div>

                    {/* Tabla 1: Consolidado por Aeropuerto y Categoría */}
                    <Card className="mb-6">
                        <CardHeader
                            title={`Consolidado por Aeropuerto y Categoría — ${anio}`}
                            subtitle="Haz clic en un aeropuerto para abrir su matriz mensual"
                            icon={<FileSpreadsheet className="h-4 w-4" />}
                            action={
                                <select
                                    value={filtroEstado}
                                    onChange={(e) => setFiltroEstado(e.target.value as 'todos' | 'pagado' | 'pendiente')}
                                    className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                >
                                    <option value="todos">Todos (Pagado + Pendiente)</option>
                                    <option value="pagado">Solo Pagado</option>
                                    <option value="pendiente">Solo Pendiente</option>
                                </select>
                            }
                        />
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs">
                                <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-300">
                                    <tr>
                                        <th className="px-5 py-3 text-left">Aeropuerto</th>
                                        <th className="px-3 py-3 text-right">Espacios Comerciales</th>
                                        <th className="px-3 py-3 text-right">Telefonía</th>
                                        <th className="px-3 py-3 text-right">Energía Eléctrica</th>
                                        <th className="px-3 py-3 text-right">Pagado</th>
                                        <th className="px-3 py-3 text-right">Pendiente</th>
                                        <th className="px-5 py-3 text-right">Total {anio} (Bs.)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/80">
                                    {aeropuertos.map((a) => {
                                        const t = computed.totalsByAero[a.id];
                                        return (
                                            <tr key={a.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                                <td className="px-5 py-2.5 font-bold">
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setSelectedAeroId(a.id);
                                                            setActiveTab('mensual');
                                                        }}
                                                        className="text-sky-700 underline decoration-sky-300 underline-offset-2 hover:text-sky-900 dark:text-sky-400 dark:hover:text-sky-300"
                                                    >
                                                        {a.nombre} ({a.codigo})
                                                    </button>
                                                </td>
                                                <td className="px-3 py-2.5 text-right">{formatNumber(t.arrendamiento, 2)}</td>
                                                <td className="px-3 py-2.5 text-right">{t.telefonia > 0 ? formatNumber(t.telefonia, 2) : '—'}</td>
                                                <td className="px-3 py-2.5 text-right">
                                                    {t.energia_electrica > 0 ? formatNumber(t.energia_electrica, 2) : '—'}
                                                </td>
                                                <td className="px-3 py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                                    {formatNumber(t.pagado, 2)}
                                                </td>
                                                <td className="px-3 py-2.5 text-right font-semibold text-amber-600 dark:text-amber-400">
                                                    {formatNumber(t.pendiente, 2)}
                                                </td>
                                                <td className="px-5 py-2.5 text-right font-extrabold text-slate-900 dark:text-white">
                                                    {formatBs(t.total)}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    <tr className="border-t-2 border-slate-300 bg-slate-100 font-extrabold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        <td className="px-5 py-3">TOTAL GENERAL {anio}</td>
                                        <td className="px-3 py-3 text-right">{formatNumber(computed.resumenGlobal.arrendamiento, 2)}</td>
                                        <td className="px-3 py-3 text-right">{formatNumber(computed.resumenGlobal.telefonia, 2)}</td>
                                        <td className="px-3 py-3 text-right">{formatNumber(computed.resumenGlobal.energia_electrica, 2)}</td>
                                        <td className="px-3 py-3 text-right text-emerald-700 dark:text-emerald-400">
                                            {formatNumber(computed.resumenGlobal.pagado, 2)}
                                        </td>
                                        <td className="px-3 py-3 text-right text-amber-700 dark:text-amber-400">
                                            {formatNumber(computed.resumenGlobal.pendiente, 2)}
                                        </td>
                                        <td className="px-5 py-3 text-right text-sky-700 dark:text-sky-400">
                                            {formatBs(computed.resumenGlobal.total)}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </Card>

                    {/* Tabla 2: Desglose Mensual Independiente por Aeropuerto */}
                    <Card>
                        <CardHeader
                            title={`Desglose Mensual Independiente por Aeropuerto — ${anio} (Bs.)`}
                            icon={<Calendar className="h-4 w-4" />}
                        />
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs">
                                <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-300">
                                    <tr>
                                        <th className="sticky left-0 z-10 border-r border-slate-200 bg-slate-50 px-4 py-3 text-left dark:border-slate-800 dark:bg-slate-800">
                                            Aeropuerto
                                        </th>
                                        {MESES_CORTO.map((m) => (
                                            <th key={m} className="px-2.5 py-3 text-right">
                                                {m}
                                            </th>
                                        ))}
                                        <th className="px-4 py-3 text-right">Total {anio}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/80">
                                    {aeropuertos.map((a) => {
                                        const t = computed.totalsByAero[a.id];
                                        return (
                                            <tr key={a.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                                <td className="sticky left-0 z-10 border-r border-slate-200 bg-white px-4 py-2.5 font-bold text-slate-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
                                                    {a.nombre}
                                                </td>
                                                {t.monthly.map((mv, idx) => (
                                                    <td key={idx} className="px-2.5 py-2.5 text-right">
                                                        {mv > 0 ? formatNumber(mv, 2) : '—'}
                                                    </td>
                                                ))}
                                                <td className="px-4 py-2.5 text-right font-extrabold text-slate-900 dark:text-white">
                                                    {formatNumber(t.total, 2)}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    <tr className="border-t-2 border-slate-300 bg-slate-100 font-extrabold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        <td className="sticky left-0 z-10 border-r border-slate-300 bg-slate-100 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                                            TOTAL MENSUAL
                                        </td>
                                        {computed.monthlyGlobal.map((m) => (
                                            <td key={m.mes} className="px-2.5 py-3 text-right">
                                                {m.total > 0 ? formatNumber(m.total, 2) : '—'}
                                            </td>
                                        ))}
                                        <td className="px-4 py-3 text-right text-sky-700 dark:text-sky-400">
                                            {formatBs(computed.resumenGlobal.total)}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </Card>
                </>
            )}

            {/* ===================== TAB 3: ESPACIOS Y CONTRATOS ===================== */}
            {activeTab === 'contratos' && (
                <>
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap gap-2">
                            {aeropuertos.map((a) => (
                                <button
                                    key={a.id}
                                    type="button"
                                    onClick={() => {
                                        setSelectedAeroId(a.id);
                                        resetEspacioForm();
                                    }}
                                    className={cn(
                                        'rounded-xl border px-3.5 py-2 text-xs font-bold transition-all',
                                        selectedAero?.id === a.id
                                            ? 'border-slate-900 bg-slate-900 text-white dark:border-sky-500 dark:bg-sky-600'
                                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200',
                                    )}
                                >
                                    {a.nombre} ({a.codigo})
                                </button>
                            ))}
                        </div>
                        {canEdit && (
                            <button
                                type="button"
                                onClick={() => setShowAeroForm((v) => !v)}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition-colors hover:bg-sky-700"
                            >
                                <Plus className="h-4 w-4" />
                                Nuevo Aeropuerto
                            </button>
                        )}
                    </div>

                    {showAeroForm && canEdit && (
                        <Card className="mb-5 border-sky-200 dark:border-sky-800">
                            <CardHeader title="Registrar Nuevo Aeropuerto" subtitle="Ej. Riberalta (RIB)" icon={<Building2 className="h-4 w-4" />} />
                            <form onSubmit={submitAeropuerto} className="grid grid-cols-1 gap-4 p-5 sm:grid-cols-4">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Código IATA</label>
                                    <input
                                        type="text"
                                        required
                                        maxLength={10}
                                        value={aeroCodigo}
                                        onChange={(e) => setAeroCodigo(e.target.value)}
                                        placeholder="RIB"
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold uppercase focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Nombre Corto</label>
                                    <input
                                        type="text"
                                        required
                                        value={aeroNombre}
                                        onChange={(e) => setAeroNombre(e.target.value)}
                                        placeholder="RIBERALTA"
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold uppercase focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Nombre Oficial</label>
                                    <input
                                        type="text"
                                        value={aeroOficial}
                                        onChange={(e) => setAeroOficial(e.target.value)}
                                        placeholder="Aeropuerto Cap. Selin Zeitun López"
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                                    />
                                </div>
                                <div className="flex items-end gap-2">
                                    <button
                                        type="submit"
                                        disabled={savingAero}
                                        className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                                    >
                                        <Save className="h-3.5 w-3.5" />
                                        Guardar
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setShowAeroForm(false)}
                                        className="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold dark:border-slate-700"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </Card>
                    )}

                    {selectedAero && (
                        <>
                            {canEdit && (
                                <Card className="mb-5">
                                    <CardHeader
                                        title={editingEspId ? 'Editar Contrato / Espacio' : `Agregar Espacio en ${selectedAero.nombre}`}
                                        subtitle="Los cambios en cánones solo aplican al precargar meses nuevos; el historial mensual nunca se altera."
                                        icon={<Edit3 className="h-4 w-4" />}
                                    />
                                    <form onSubmit={submitEspacio} className="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-6">
                                        <div className="lg:col-span-2">
                                            <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Objeto / Descripción</label>
                                            <input
                                                type="text"
                                                required
                                                value={espObjeto}
                                                onChange={(e) => setEspObjeto(e.target.value)}
                                                placeholder="Ej. OFICINA ADMINISTRATIVA"
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Categoría</label>
                                            <select
                                                value={espCategoria}
                                                onChange={(e) => setEspCategoria(e.target.value as EspacioItem['categoria'])}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                                            >
                                                <option value="arrendamiento">Espacio Comercial</option>
                                                <option value="telefonia">Telefonía</option>
                                                <option value="energia_electrica">Energía Eléctrica</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Canon Base (Bs.)</label>
                                            <input
                                                type="text"
                                                disabled={espEsVariable}
                                                value={espCanonBase}
                                                onChange={(e) => {
                                                    setEspCanonBase(e.target.value);
                                                    recalcNeto(e.target.value, espDescuento);
                                                }}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-right text-xs font-semibold tabular-nums disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Descuento (%)</label>
                                            <input
                                                type="text"
                                                disabled={espEsVariable}
                                                value={espDescuento}
                                                onChange={(e) => {
                                                    setEspDescuento(e.target.value);
                                                    recalcNeto(espCanonBase, e.target.value);
                                                }}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-right text-xs font-semibold tabular-nums disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300">Canon Neto (Bs.)</label>
                                            <input
                                                type="text"
                                                disabled={espEsVariable}
                                                value={espEsVariable ? 'Variable' : espMontoFijo}
                                                onChange={(e) => setEspMontoFijo(e.target.value)}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-right text-xs font-extrabold tabular-nums text-sky-700 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-sky-400"
                                            />
                                        </div>
                                        <div className="flex flex-wrap items-center justify-between gap-3 sm:col-span-2 lg:col-span-6">
                                            <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                                <input
                                                    type="checkbox"
                                                    checked={espEsVariable}
                                                    onChange={(e) => setEspEsVariable(e.target.checked)}
                                                    className="h-4 w-4 rounded border-slate-300 text-sky-600"
                                                />
                                                Monto variable cada mes (ej. consumo de Energía Eléctrica)
                                            </label>
                                            <div className="flex items-center gap-2">
                                                {editingEspId && (
                                                    <button
                                                        type="button"
                                                        onClick={resetEspacioForm}
                                                        className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold dark:border-slate-700"
                                                    >
                                                        Cancelar edición
                                                    </button>
                                                )}
                                                <button
                                                    type="submit"
                                                    disabled={savingEsp}
                                                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-700 disabled:opacity-50"
                                                >
                                                    <Save className="h-3.5 w-3.5" />
                                                    {editingEspId ? 'Actualizar Contrato' : 'Agregar Espacio'}
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </Card>
                            )}

                            <Card>
                                <CardHeader
                                    title={`Contratos configurados en ${selectedAero.nombre} (${espaciosAero.length})`}
                                    icon={<Building2 className="h-4 w-4" />}
                                />
                                <div className="overflow-x-auto">
                                    <table className="w-full text-xs">
                                        <thead className="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70 dark:text-slate-300">
                                            <tr>
                                                <th className="px-5 py-3 text-left">Objeto</th>
                                                <th className="px-3 py-3 text-left">Categoría</th>
                                                <th className="px-3 py-3 text-right">Canon Base</th>
                                                <th className="px-3 py-3 text-right">Desc.</th>
                                                <th className="px-3 py-3 text-right">Canon Neto Mensual</th>
                                                <th className="px-3 py-3 text-center">Estado</th>
                                                {canEdit && <th className="px-5 py-3 text-right">Acciones</th>}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/80">
                                            {espaciosAero.map((esp) => (
                                                <tr key={esp.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                                    <td className="px-5 py-3 font-semibold text-slate-900 dark:text-slate-100">{esp.objeto}</td>
                                                    <td className="px-3 py-3">
                                                        <span className={cn('rounded-md px-2 py-0.5 text-[10px] font-bold uppercase', CAT_STYLES[esp.categoria])}>
                                                            {CAT_LABELS[esp.categoria]}
                                                        </span>
                                                    </td>
                                                    <td className="px-3 py-3 text-right">{esp.es_variable ? '—' : formatNumber(esp.canon_base_bs, 2)}</td>
                                                    <td className="px-3 py-3 text-right">{esp.descuento_pct > 0 ? `${formatNumber(esp.descuento_pct)}%` : '0%'}</td>
                                                    <td className="px-3 py-3 text-right font-bold text-slate-900 dark:text-white">
                                                        {esp.es_variable ? 'Variable' : formatBs(esp.monto_mensual_fijo_bs)}
                                                    </td>
                                                    <td className="px-3 py-3 text-center">
                                                        <span
                                                            className={cn(
                                                                'rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                                                esp.activo
                                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                                    : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
                                                            )}
                                                        >
                                                            {esp.activo ? 'Activo' : 'Inactivo'}
                                                        </span>
                                                    </td>
                                                    {canEdit && (
                                                        <td className="px-5 py-3 text-right">
                                                            <div className="inline-flex items-center gap-1.5">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => startEditEspacio(esp)}
                                                                    className="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                                                                >
                                                                    <Edit3 className="h-3 w-3" /> Editar
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => toggleEspacio(esp)}
                                                                    className="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800"
                                                                >
                                                                    <Power className="h-3 w-3" /> {esp.activo ? 'Desactivar' : 'Activar'}
                                                                </button>
                                                            </div>
                                                        </td>
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </Card>
                        </>
                    )}
                </>
            )}

            {/* ===================== SLIDE-OVER EDITOR MENSUAL INDEPENDIENTE ===================== */}
            {editingMes !== null && selectedAero && (
                <div className="fixed inset-0 z-50 flex justify-end">
                    <div
                        className="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"
                        onClick={() => !savingMonth && setEditingMes(null)}
                    />
                    <div className="relative z-10 flex h-full w-full max-w-2xl flex-col bg-white shadow-2xl dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                            <div>
                                <div className="text-[11px] font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">
                                    {selectedAero.nombre} ({selectedAero.codigo}) · Mes Independiente
                                </div>
                                <h2 className="text-lg font-extrabold text-slate-900 dark:text-white">
                                    Editar {MESES[editingMes - 1]} {anio}
                                </h2>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditingMes(null)}
                                className="rounded-xl p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>

                        {/* Acciones rápidas del mes */}
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/80 px-6 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                            <div className="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    onClick={fillFixedInDrawer}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                >
                                    <Sparkles className="h-3.5 w-3.5 text-sky-600" />
                                    Precargar cánones fijos
                                </button>
                                <button
                                    type="button"
                                    onClick={markAllPaidInDrawer}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                                >
                                    <Check className="h-3.5 w-3.5" />
                                    Marcar todo Pagado
                                </button>
                            </div>
                            <div className="text-right">
                                <span className="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total {MESES_CORTO[editingMes - 1]}: </span>
                                <span className="text-sm font-extrabold tabular-nums text-sky-700 dark:text-sky-400">
                                    {formatBs(drawerLiveTotal)}
                                </span>
                            </div>
                        </div>

                        {/* Lista de conceptos */}
                        <div className="flex-1 space-y-3 overflow-y-auto p-6">
                            {monthItems.map((it, idx) => (
                                <div
                                    key={it.espacio_id}
                                    className="rounded-2xl border border-slate-200/80 bg-slate-50/40 p-4 dark:border-slate-800 dark:bg-slate-800/30"
                                >
                                    <div className="mb-3 flex items-start justify-between gap-3">
                                        <div>
                                            <div className="text-xs font-bold text-slate-900 dark:text-slate-100">{it.objeto}</div>
                                            <div className="mt-1 flex items-center gap-2">
                                                <span className={cn('rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase', CAT_STYLES[it.categoria])}>
                                                    {CAT_LABELS[it.categoria]}
                                                </span>
                                                <span className="text-[11px] text-slate-500 dark:text-slate-400">
                                                    {it.es_variable ? 'Monto variable (factura)' : `Canon ref.: ${formatBs(it.monto_fijo)}`}
                                                </span>
                                            </div>
                                        </div>
                                        <div className="inline-flex rounded-xl border border-slate-200 bg-white p-0.5 text-[11px] dark:border-slate-700 dark:bg-slate-900">
                                            <button
                                                type="button"
                                                onClick={() => updateMonthItem(idx, { estado: 'pendiente' })}
                                                className={cn(
                                                    'rounded-lg px-2.5 py-1 font-bold transition-colors',
                                                    it.estado === 'pendiente'
                                                        ? 'bg-amber-500 text-white'
                                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                                )}
                                            >
                                                Pendiente
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => updateMonthItem(idx, { estado: 'pagado' })}
                                                className={cn(
                                                    'rounded-lg px-2.5 py-1 font-bold transition-colors',
                                                    it.estado === 'pagado'
                                                        ? 'bg-emerald-600 text-white'
                                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                                )}
                                            >
                                                Pagado
                                            </button>
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-12">
                                        <div className="sm:col-span-5">
                                            <label className="mb-1 block text-[11px] font-bold text-slate-500 dark:text-slate-400">
                                                Monto {MESES[editingMes - 1]} (Bs.)
                                            </label>
                                            <input
                                                type="text"
                                                value={it.monto_bs}
                                                onChange={(e) => updateMonthItem(idx, { monto_bs: e.target.value })}
                                                placeholder="0.00 (vacío = sin registro)"
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-right text-sm font-extrabold tabular-nums text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                            />
                                        </div>
                                        <div className="sm:col-span-7">
                                            <label className="mb-1 block text-[11px] font-bold text-slate-500 dark:text-slate-400">
                                                Observaciones (opcional)
                                            </label>
                                            <input
                                                type="text"
                                                value={it.observaciones}
                                                onChange={(e) => updateMonthItem(idx, { observaciones: e.target.value })}
                                                placeholder="Ej. Nro. factura, prorrateo..."
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                            />
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>

                        {/* Footer Guardar */}
                        <div className="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-900/90">
                            <span className="text-xs text-slate-500 dark:text-slate-400">
                                Solo actualiza <strong>{MESES[editingMes - 1]} {anio}</strong>.
                            </span>
                            <div className="flex items-center gap-2.5">
                                <button
                                    type="button"
                                    disabled={savingMonth}
                                    onClick={() => setEditingMes(null)}
                                    className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="button"
                                    disabled={savingMonth}
                                    onClick={submitMonth}
                                    className="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-700 disabled:opacity-50"
                                >
                                    <Save className="h-4 w-4" />
                                    {savingMonth ? 'Guardando...' : `Guardar ${MESES[editingMes - 1]}`}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
