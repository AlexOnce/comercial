import { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Calendar,
    CalendarClock,
    CheckCircle2,
    ClipboardList,
    Copy,
    Edit2,
    Layers,
    Plane,
    Play,
    Plus,
    Power,
    Save,
    Trash2,
    Zap,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader } from '@/components/ui/Card';
import { cn } from '@/lib/format';

interface PreviewLeg {
    itinerario_id: number;
    numero_vuelo: string;
    ruta_id: number;
    origen: string;
    destino: string;
    hora_despegue: string;
    tipo_vuelo: string;
    exists: boolean;
}

interface PreviewDay {
    fecha: string;
    fecha_fmt: string;
    dia_semana: number;
    dia_nombre: string;
    dia_corto: string;
    nuevos: number;
    existentes: number;
    legs: PreviewLeg[];
}

interface TemplateLeg {
    id: number;
    dia_semana: number;
    orden: number;
    numero_vuelo: string;
    ruta_id: number;
    origen: string;
    destino: string;
    ruta_label: string;
    hora_despegue: string;
    tipo_vuelo: 'comercial' | 'charter' | 'especial';
    activo: boolean;
    observaciones: string;
}

interface ChainStatus {
    ok: boolean;
    cadena: string[];
    alertas: string[];
}

interface DirectRouteOption {
    id: number;
    origen: string;
    destino: string;
    label: string;
}

type BatchRow = {
    numero_vuelo: string;
    tipo_vuelo: 'comercial' | 'charter' | 'especial';
    ruta_id: number | null;
    hora_despegue: string;
};

interface ItinerariosProps {
    canEdit: boolean;
    initialTab: 'generar' | 'plantilla' | 'dia';
    initialDay: number;
    genRange: {
        desde: string;
        hasta: string;
    };
    defaultBatchDate: string;
    defaultCloneDate: string;
    preview: {
        days: PreviewDay[];
        total_nuevos: number;
        total_existentes: number;
        total_dias_operativos: number;
    };
    legsByDay: Record<string, TemplateLeg[]>;
    chainsByDay: Record<string, ChainStatus>;
    directRoutes: DirectRouteOption[];
}

const DIAS_META = [
    { id: 1, short: 'Lun', full: 'Lunes' },
    { id: 2, short: 'Mar', full: 'Martes' },
    { id: 3, short: 'Mié', full: 'Miércoles' },
    { id: 4, short: 'Jue', full: 'Jueves' },
    { id: 5, short: 'Vie', full: 'Viernes' },
    { id: 6, short: 'Sáb', full: 'Sábado' },
    { id: 7, short: 'Dom', full: 'Domingo' },
];

function addMinutesHHMM(hhmm: string, mins: number): string {
    const [h, m] = hhmm.split(':').map(Number);
    if (!Number.isFinite(h) || !Number.isFinite(m)) return '08:00';
    const total = (h * 60 + m + mins) % (24 * 60);
    return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
}

function validateClientChain(
    rows: { numero_vuelo: string; origen: string; destino: string; hora_despegue: string }[],
): ChainStatus {
    if (rows.length === 0) return { ok: true, cadena: [], alertas: [] };
    const sorted = [...rows].sort((a, b) => a.hora_despegue.localeCompare(b.hora_despegue));
    const cadena: string[] = [];
    const alertas: string[] = [];
    let prevDest: string | null = null;
    let prevFlight: string | null = null;

    sorted.forEach((leg, idx) => {
        if (idx === 0 && leg.origen) cadena.push(leg.origen);
        if (prevDest && leg.origen && leg.origen !== prevDest) {
            alertas.push(`Salto entre vuelo ${prevFlight} (llega a ${prevDest}) y vuelo ${leg.numero_vuelo || '?'} (sale de ${leg.origen}).`);
            cadena.push(`⚠ ${leg.origen}`);
        }
        if (leg.destino) cadena.push(leg.destino);
        prevDest = leg.destino || prevDest;
        prevFlight = leg.numero_vuelo || '?';
    });

    return { ok: alertas.length === 0, cadena, alertas };
}

export default function OperativaItinerarios(props: ItinerariosProps) {
    const {
        canEdit,
        initialTab,
        initialDay,
        genRange,
        defaultBatchDate,
        defaultCloneDate,
        preview,
        legsByDay,
        chainsByDay,
        directRoutes,
    } = props;

    const [activeTab, setActiveTab] = useState<'generar' | 'plantilla' | 'dia'>(initialTab);

    // Tab 1: Generar Programación
    const [excludedDates, setExcludedDates] = useState<string[]>([]);
    const [generating, setGenerating] = useState(false);

    // Tab 2: Plantilla Semanal
    const [selectedDay, setSelectedDay] = useState<number>(initialDay);
    const [editLegId, setEditLegId] = useState<number | null>(null);
    const [legNum, setLegNum] = useState('');
    const [legRutaId, setLegRutaId] = useState<number>(directRoutes[0]?.id ?? 0);
    const [legHora, setLegHora] = useState('06:00');
    const [legTipo, setLegTipo] = useState<'comercial' | 'charter' | 'especial'>('comercial');
    const [legObs, setLegObs] = useState('');

    // Tab 3: Carga Rápida de un Día
    const [batchDate, setBatchDate] = useState(defaultBatchDate);
    const [cloneDate, setCloneDate] = useState(defaultCloneDate);
    const [cloning, setCloning] = useState(false);
    const [savingBatch, setSavingBatch] = useState(false);
    const [batchRows, setBatchRows] = useState<BatchRow[]>([
        { numero_vuelo: '', tipo_vuelo: 'comercial', ruta_id: directRoutes[0]?.id ?? null, hora_despegue: '06:00' },
    ]);

    const routesMap = useMemo(() => {
        const m = new Map<number, DirectRouteOption>();
        for (const r of directRoutes) m.set(r.id, r);
        return m;
    }, [directRoutes]);

    // Tab 1 helpers
    const reloadRange = (desde: string, hasta: string) => {
        setExcludedDates([]);
        router.get(
            '/app/operativa/itinerarios',
            { tab: 'generar', desde, hasta },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const applyPreset = (preset: 'semana' | 'resto_mes' | 'proximo_mes') => {
        const now = new Date();
        const fmt = (d: Date) => d.toISOString().slice(0, 10);
        if (preset === 'semana') {
            const diffToMon = (8 - now.getDay()) % 7 || 7;
            const mon = new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate() + diffToMon));
            const sun = new Date(Date.UTC(mon.getUTCFullYear(), mon.getUTCMonth(), mon.getUTCDate() + 6));
            reloadRange(fmt(mon), fmt(sun));
        } else if (preset === 'resto_mes') {
            const [y, m, d] = genRange.desde.split('-').map(Number);
            const end = new Date(Date.UTC(y, m, 0));
            reloadRange(genRange.desde, fmt(end));
        } else {
            const start = new Date(Date.UTC(now.getFullYear(), now.getMonth() + 1, 1));
            const end = new Date(Date.UTC(now.getFullYear(), now.getMonth() + 2, 0));
            reloadRange(fmt(start), fmt(end));
        }
    };

    const toggleExclude = (fecha: string) => {
        setExcludedDates((prev) =>
            prev.includes(fecha) ? prev.filter((f) => f !== fecha) : [...prev, fecha],
        );
    };

    const nuevosSeleccionados = useMemo(() => {
        return preview.days.reduce(
            (acc, d) => (excludedDates.includes(d.fecha) ? acc : acc + d.nuevos),
            0,
        );
    }, [preview.days, excludedDates]);

    const handleGenerate = () => {
        if (!canEdit || generating || nuevosSeleccionados === 0) return;
        setGenerating(true);
        router.post(
            '/app/operativa/itinerarios/generar',
            {
                desde: genRange.desde,
                hasta: genRange.hasta,
                excluded_dates: excludedDates,
            },
            {
                preserveScroll: true,
                onFinish: () => setGenerating(false),
            },
        );
    };

    // Tab 2 helpers
    const currentDayLegs = legsByDay[String(selectedDay)] ?? [];
    const currentDayChain = chainsByDay[String(selectedDay)] ?? { ok: true, cadena: [], alertas: [] };

    const resetLegForm = (dayNum = selectedDay) => {
        setEditLegId(null);
        setLegNum('');
        setLegTipo('comercial');
        setLegObs('');
        const legs = legsByDay[String(dayNum)] ?? [];
        const last = legs[legs.length - 1];
        if (last) {
            const nextRoute = directRoutes.find((r) => r.origen === last.destino);
            setLegRutaId(nextRoute?.id ?? last.ruta_id);
            setLegHora(addMinutesHHMM(last.hora_despegue, 80));
        } else {
            setLegRutaId(directRoutes[0]?.id ?? 0);
            setLegHora('06:00');
        }
    };

    const handleSaveLeg = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(
            '/app/operativa/itinerarios/tramo',
            {
                id: editLegId,
                dia_semana: selectedDay,
                numero_vuelo: legNum.trim(),
                ruta_id: legRutaId,
                hora_despegue: legHora,
                tipo_vuelo: legTipo,
                observaciones: legObs.trim() || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => resetLegForm(selectedDay),
            },
        );
    };

    // Tab 3 helpers
    const loadFromTemplate = () => {
        if (!batchDate) return;
        const [y, m, d] = batchDate.split('-').map(Number);
        const dt = new Date(Date.UTC(y, m - 1, d));
        const isoDay = dt.getUTCDay() === 0 ? 7 : dt.getUTCDay();
        const activeLegs = (legsByDay[String(isoDay)] ?? []).filter((l) => l.activo);
        if (activeLegs.length === 0) return;
        setBatchRows(
            activeLegs.map((l) => ({
                numero_vuelo: l.numero_vuelo,
                tipo_vuelo: l.tipo_vuelo,
                ruta_id: l.ruta_id,
                hora_despegue: l.hora_despegue,
            })),
        );
    };

    const cloneFromDate = async () => {
        if (!cloneDate) return;
        setCloning(true);
        try {
            const res = await fetch(`/app/operativa/itinerarios/clonar-fecha?fecha=${encodeURIComponent(cloneDate)}`, {
                headers: { Accept: 'application/json' },
            });
            const json = await res.json();
            const list: BatchRow[] = json.rows ?? [];
            if (list.length > 0) setBatchRows(list);
        } finally {
            setCloning(false);
        }
    };

    const addBatchRow = () => {
        const last = batchRows[batchRows.length - 1];
        let nextRuta = directRoutes[0]?.id ?? null;
        let nextHora = '08:00';
        if (last?.ruta_id) {
            const prevR = routesMap.get(last.ruta_id);
            if (prevR) {
                const conn = directRoutes.find((r) => r.origen === prevR.destino);
                if (conn) nextRuta = conn.id;
            }
            if (last.hora_despegue) {
                nextHora = addMinutesHHMM(last.hora_despegue, 80);
            }
        }
        setBatchRows((prev) => [
            ...prev,
            { numero_vuelo: '', tipo_vuelo: 'comercial', ruta_id: nextRuta, hora_despegue: nextHora },
        ]);
    };

    const batchChain = useMemo(() => {
        const mapped = batchRows
            .map((r) => {
                const rt = r.ruta_id ? routesMap.get(r.ruta_id) : null;
                return rt
                    ? {
                          numero_vuelo: r.numero_vuelo,
                          origen: rt.origen,
                          destino: rt.destino,
                          hora_despegue: r.hora_despegue || '00:00',
                      }
                    : null;
            })
            .filter(Boolean) as { numero_vuelo: string; origen: string; destino: string; hora_despegue: string }[];
        return validateClientChain(mapped);
    }, [batchRows, routesMap]);

    const handleSaveBatch = () => {
        if (!canEdit || savingBatch || !batchDate) return;
        setSavingBatch(true);
        router.post(
            '/app/operativa/itinerarios/lote-dia',
            { fecha: batchDate, rows: batchRows },
            {
                preserveScroll: true,
                onFinish: () => setSavingBatch(false),
            },
        );
    };

    const renderChainBanner = (chain: ChainStatus) => {
        if (chain.cadena.length === 0) return null;
        return (
            <div
                className={cn(
                    'rounded-xl border px-4 py-3 text-xs',
                    chain.ok
                        ? 'border-emerald-200 bg-emerald-50/70 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200'
                        : 'border-amber-200 bg-amber-50/80 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200',
                )}
            >
                <div className="flex flex-wrap items-center gap-2 font-bold">
                    {chain.ok ? (
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    ) : (
                        <AlertTriangle className="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                    )}
                    <span>Continuidad de aeronave:</span>
                    <span className="font-mono text-xs font-extrabold">{chain.cadena.join(' → ')}</span>
                </div>
                {chain.alertas.length > 0 && (
                    <ul className="mt-1.5 list-disc pl-5 text-[11px]">
                        {chain.alertas.map((a, i) => (
                            <li key={i}>{a}</li>
                        ))}
                    </ul>
                )}
            </div>
        );
    };

    return (
        <AppLayout
            title="Gestión Operativa · Itinerarios y Programación"
            subtitle="Generación automática de vuelos desde plantilla semanal, validación de continuidad y carga rápida diaria"
        >
            <Head title="Itinerarios y Programación" />

            {/* Top Module Nav + Internal Tabs */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/operativa/vuelos"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Plane className="h-3.5 w-3.5" />
                        Vuelos
                    </Link>
                    <Link
                        href="/app/operativa/itinerarios"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <CalendarClock className="h-3.5 w-3.5" />
                        Itinerarios y Programación
                    </Link>
                    <Link
                        href="/app/operativa/contratos-charter"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <ClipboardList className="h-3.5 w-3.5" />
                        Contratos Chárter
                    </Link>
                </div>

                <div className="inline-flex rounded-2xl border border-slate-200 bg-slate-100/80 p-1 dark:border-slate-700 dark:bg-slate-800/80">
                    <button
                        type="button"
                        onClick={() => setActiveTab('generar')}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all',
                            activeTab === 'generar'
                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                        )}
                    >
                        <Play className="h-3.5 w-3.5" />
                        Generar Programación
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('plantilla')}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all',
                            activeTab === 'plantilla'
                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                        )}
                    >
                        <Layers className="h-3.5 w-3.5" />
                        Plantilla Semanal
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('dia')}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all',
                            activeTab === 'dia'
                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                        )}
                    >
                        <Zap className="h-3.5 w-3.5" />
                        Carga Rápida de un Día
                    </button>
                </div>
            </div>

            {/* =============================================================== */}
            {/* TAB 1: GENERAR PROGRAMACIÓN POR RANGO                           */}
            {/* =============================================================== */}
            {activeTab === 'generar' && (
                <div className="space-y-5">
                    <Card className="p-4 sm:p-5">
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div className="flex flex-wrap items-end gap-3">
                                <div>
                                    <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                        Desde
                                    </label>
                                    <input
                                        type="date"
                                        value={genRange.desde}
                                        onChange={(e) => e.target.value && reloadRange(e.target.value, genRange.hasta)}
                                        className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                        Hasta
                                    </label>
                                    <input
                                        type="date"
                                        value={genRange.hasta}
                                        onChange={(e) => e.target.value && reloadRange(genRange.desde, e.target.value)}
                                        className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div className="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        onClick={() => applyPreset('semana')}
                                        className="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                    >
                                        Próx. Semana
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => applyPreset('resto_mes')}
                                        className="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                    >
                                        Resto del Mes
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => applyPreset('proximo_mes')}
                                        className="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                    >
                                        Próx. Mes
                                    </button>
                                </div>
                            </div>

                            {canEdit && (
                                <button
                                    type="button"
                                    disabled={generating || nuevosSeleccionados === 0}
                                    onClick={handleGenerate}
                                    className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-extrabold text-white shadow-sm shadow-emerald-600/20 hover:bg-emerald-700 disabled:opacity-50"
                                >
                                    <Play className="h-4 w-4" />
                                    {generating
                                        ? 'Generando...'
                                        : `Generar ${nuevosSeleccionados} Vuelo(s) Nuevos`}
                                </button>
                            )}
                        </div>

                        <div className="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                            <span className="rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                Días operativos: <strong>{preview.total_dias_operativos}</strong>
                            </span>
                            <span className="rounded-lg bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                Por crear: {nuevosSeleccionados}
                            </span>
                            <span className="rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                Ya existentes (se omiten): {preview.total_existentes}
                            </span>
                            {excludedDates.length > 0 && (
                                <span className="rounded-lg bg-amber-50 px-2.5 py-1 font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                                    {excludedDates.length} día(s) excluidos manualmente
                                </span>
                            )}
                        </div>
                    </Card>

                    {/* Preview Days Grid */}
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                        {preview.days.map((day) => {
                            const isExcluded = excludedDates.includes(day.fecha);
                            return (
                                <Card
                                    key={day.fecha}
                                    className={cn('p-4 transition-opacity', isExcluded && 'opacity-50')}
                                >
                                    <div className="mb-3 flex items-center justify-between gap-2">
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <span className="text-xs font-extrabold text-slate-900 dark:text-white">
                                                    {day.dia_nombre}
                                                </span>
                                                <span className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                                    {day.fecha_fmt}
                                                </span>
                                            </div>
                                            <div className="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                                {day.legs.length === 0
                                                    ? 'Sin plantilla configurada'
                                                    : `${day.nuevos} nuevos · ${day.existentes} ya existentes`}
                                            </div>
                                        </div>
                                        {day.legs.length > 0 && canEdit && (
                                            <button
                                                type="button"
                                                onClick={() => toggleExclude(day.fecha)}
                                                className={cn(
                                                    'rounded-lg border px-2.5 py-1 text-[11px] font-bold',
                                                    isExcluded
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                        : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                                )}
                                            >
                                                {isExcluded ? 'Incluir' : 'Omitir día'}
                                            </button>
                                        )}
                                    </div>

                                    {day.legs.length > 0 && (
                                        <div className="space-y-1.5">
                                            {day.legs.map((l) => (
                                                <div
                                                    key={l.itinerario_id}
                                                    className={cn(
                                                        'flex items-center justify-between rounded-lg border px-2.5 py-1.5 text-[11px]',
                                                        l.exists
                                                            ? 'border-slate-200/70 bg-slate-50 text-slate-400 dark:border-slate-800 dark:bg-slate-800/40'
                                                            : 'border-emerald-200/80 bg-emerald-50/50 text-slate-800 dark:border-emerald-900/60 dark:bg-emerald-950/25 dark:text-slate-200',
                                                    )}
                                                >
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-mono text-[10px] font-bold text-slate-500">
                                                            {l.hora_despegue}
                                                        </span>
                                                        <span className="font-extrabold">{l.numero_vuelo}</span>
                                                        <span className="font-semibold">
                                                            {l.origen} → {l.destino}
                                                        </span>
                                                    </div>
                                                    <span
                                                        className={cn(
                                                            'rounded px-1.5 py-0.5 text-[9px] font-bold uppercase',
                                                            l.exists
                                                                ? 'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400'
                                                                : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300',
                                                        )}
                                                    >
                                                        {l.exists ? 'Ya existe' : 'Nuevo'}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </Card>
                            );
                        })}
                    </div>
                </div>
            )}

            {/* =============================================================== */}
            {/* TAB 2: ITINERARIO MAESTRO SEMANAL                               */}
            {/* =============================================================== */}
            {activeTab === 'plantilla' && (
                <div className="space-y-5">
                    {/* 7 Day Pills */}
                    <div className="grid grid-cols-7 gap-2">
                        {DIAS_META.map((d) => {
                            const legs = legsByDay[String(d.id)] ?? [];
                            const activeCount = legs.filter((l) => l.activo).length;
                            const chain = chainsByDay[String(d.id)];
                            const isSelected = selectedDay === d.id;
                            return (
                                <button
                                    key={d.id}
                                    type="button"
                                    onClick={() => {
                                        setSelectedDay(d.id);
                                        resetLegForm(d.id);
                                    }}
                                    className={cn(
                                        'flex flex-col items-center rounded-2xl border px-2 py-2.5 transition-all',
                                        isSelected
                                            ? 'border-sky-600 bg-sky-600 text-white shadow-sm'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-sky-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200',
                                    )}
                                >
                                    <span className="text-xs font-extrabold">{d.short}</span>
                                    <div className="mt-1 flex items-center gap-1">
                                        <span
                                            className={cn(
                                                'rounded-md px-1.5 py-0.5 text-[10px] font-bold',
                                                isSelected
                                                    ? 'bg-white/20 text-white'
                                                    : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                            )}
                                        >
                                            {activeCount} tr.
                                        </span>
                                        {activeCount > 0 && (
                                            <span
                                                className={cn(
                                                    'h-2 w-2 rounded-full',
                                                    chain?.ok ? 'bg-emerald-400' : 'bg-amber-400',
                                                )}
                                            />
                                        )}
                                    </div>
                                </button>
                            );
                        })}
                    </div>

                    {renderChainBanner(currentDayChain)}

                    <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                        {/* Legs list */}
                        <Card className={cn('overflow-hidden', canEdit ? 'xl:col-span-8' : 'xl:col-span-12')}>
                            <CardHeader
                                title={`Plantilla de ${DIAS_META.find((d) => d.id === selectedDay)?.full ?? ''}`}
                                subtitle={`${currentDayLegs.filter((l) => l.activo).length} tramos activos de ${currentDayLegs.length}`}
                                icon={<Layers className="h-4 w-4" />}
                            />
                            {currentDayLegs.length === 0 ? (
                                <div className="p-10 text-center text-xs text-slate-500">
                                    Sin tramos configurados para este día.
                                </div>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                            <tr>
                                                <th className="px-4 py-2.5">Hora</th>
                                                <th className="px-3 py-2.5">N° Vuelo</th>
                                                <th className="px-3 py-2.5">Tramo Directo</th>
                                                <th className="px-3 py-2.5">Tipo</th>
                                                <th className="px-3 py-2.5">Estado</th>
                                                {canEdit && <th className="px-4 py-2.5 text-right">Acciones</th>}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800/70">
                                            {currentDayLegs.map((leg) => (
                                                <tr
                                                    key={leg.id}
                                                    className={cn(
                                                        'transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/40',
                                                        !leg.activo && 'opacity-50',
                                                    )}
                                                >
                                                    <td className="px-4 py-2.5 font-mono font-bold text-slate-700 dark:text-slate-300">
                                                        {leg.hora_despegue}
                                                    </td>
                                                    <td className="px-3 py-2.5 font-extrabold text-sky-700 dark:text-sky-400">
                                                        {leg.numero_vuelo}
                                                    </td>
                                                    <td className="px-3 py-2.5 font-bold text-slate-900 dark:text-white">
                                                        {leg.ruta_label}
                                                        {leg.observaciones && (
                                                            <div className="text-[10px] font-normal text-slate-400">
                                                                {leg.observaciones}
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2.5 capitalize text-slate-600 dark:text-slate-300">
                                                        {leg.tipo_vuelo}
                                                    </td>
                                                    <td className="px-3 py-2.5">
                                                        <span
                                                            className={cn(
                                                                'rounded-md px-2 py-0.5 text-[10px] font-bold',
                                                                leg.activo
                                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                                    : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                                            )}
                                                        >
                                                            {leg.activo ? 'Activo' : 'Inactivo'}
                                                        </span>
                                                    </td>
                                                    {canEdit && (
                                                        <td className="px-4 py-2.5 text-right">
                                                            <div className="inline-flex items-center gap-1">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => {
                                                                        setEditLegId(leg.id);
                                                                        setLegNum(leg.numero_vuelo);
                                                                        setLegRutaId(leg.ruta_id);
                                                                        setLegHora(leg.hora_despegue);
                                                                        setLegTipo(leg.tipo_vuelo);
                                                                        setLegObs(leg.observaciones);
                                                                    }}
                                                                    title="Editar"
                                                                    className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                                >
                                                                    <Edit2 className="h-3.5 w-3.5" />
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        router.post(
                                                                            `/app/operativa/itinerarios/tramo/${leg.id}/toggle`,
                                                                            {},
                                                                            { preserveScroll: true },
                                                                        )
                                                                    }
                                                                    title={leg.activo ? 'Desactivar' : 'Activar'}
                                                                    className="rounded-lg p-1.5 text-slate-500 hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-950/60"
                                                                >
                                                                    <Power className="h-3.5 w-3.5" />
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        router.delete(
                                                                            `/app/operativa/itinerarios/tramo/${leg.id}`,
                                                                            { preserveScroll: true },
                                                                        )
                                                                    }
                                                                    title="Eliminar"
                                                                    className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60"
                                                                >
                                                                    <Trash2 className="h-3.5 w-3.5" />
                                                                </button>
                                                            </div>
                                                        </td>
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </Card>

                        {/* Add / Edit Leg Form */}
                        {canEdit && (
                            <Card className="p-4 xl:col-span-4">
                                <div className="mb-3 flex items-center justify-between">
                                    <h3 className="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-white">
                                        {editLegId ? 'Editar Tramo' : 'Agregar Tramo al Día'}
                                    </h3>
                                    {editLegId && (
                                        <button
                                            type="button"
                                            onClick={() => resetLegForm(selectedDay)}
                                            className="text-[11px] font-semibold text-slate-500 hover:underline"
                                        >
                                            Cancelar
                                        </button>
                                    )}
                                </div>

                                <form onSubmit={handleSaveLeg} className="space-y-3">
                                    <div className="grid grid-cols-2 gap-2.5">
                                        <div>
                                            <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                N° Vuelo
                                            </label>
                                            <input
                                                type="text"
                                                required
                                                value={legNum}
                                                onChange={(e) => setLegNum(e.target.value)}
                                                placeholder="Ej. 715"
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                Hora
                                            </label>
                                            <input
                                                type="time"
                                                required
                                                value={legHora}
                                                onChange={(e) => setLegHora(e.target.value)}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            Tramo Físico Directo
                                        </label>
                                        <select
                                            required
                                            value={legRutaId}
                                            onChange={(e) => setLegRutaId(Number(e.target.value))}
                                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        >
                                            {directRoutes.map((r) => (
                                                <option key={r.id} value={r.id}>
                                                    {r.label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            Tipo
                                        </label>
                                        <select
                                            value={legTipo}
                                            onChange={(e) =>
                                                setLegTipo(e.target.value as 'comercial' | 'charter' | 'especial')
                                            }
                                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        >
                                            <option value="comercial">Comercial</option>
                                            <option value="especial">Especial</option>
                                            <option value="charter">Chárter</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            Observaciones (opcional)
                                        </label>
                                        <input
                                            type="text"
                                            value={legObs}
                                            onChange={(e) => setLegObs(e.target.value)}
                                            placeholder="Ej. Conexión norte..."
                                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                    </div>
                                    <button
                                        type="submit"
                                        className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-extrabold text-white hover:bg-sky-700"
                                    >
                                        <Save className="h-3.5 w-3.5" />
                                        {editLegId ? 'Actualizar Tramo' : 'Agregar a Plantilla'}
                                    </button>
                                </form>
                            </Card>
                        )}
                    </div>
                </div>
            )}

            {/* =============================================================== */}
            {/* TAB 3: CARGA RÁPIDA DE UN DÍA                                   */}
            {/* =============================================================== */}
            {activeTab === 'dia' && (
                <div className="space-y-5">
                    <Card className="p-4 sm:p-5">
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div className="flex flex-wrap items-end gap-3">
                                <div>
                                    <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                        Fecha a Cargar
                                    </label>
                                    <input
                                        type="date"
                                        value={batchDate}
                                        onChange={(e) => setBatchDate(e.target.value)}
                                        className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <button
                                    type="button"
                                    onClick={loadFromTemplate}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-bold text-sky-700 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                                >
                                    <Calendar className="h-3.5 w-3.5" />
                                    Traer de Plantilla
                                </button>
                            </div>

                            <div className="flex flex-wrap items-end gap-2">
                                <div>
                                    <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                        Clonar desde Fecha
                                    </label>
                                    <input
                                        type="date"
                                        value={cloneDate}
                                        onChange={(e) => setCloneDate(e.target.value)}
                                        className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <button
                                    type="button"
                                    disabled={cloning}
                                    onClick={cloneFromDate}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                >
                                    <Copy className="h-3.5 w-3.5" />
                                    {cloning ? 'Clonando...' : 'Clonar'}
                                </button>
                            </div>
                        </div>
                    </Card>

                    {renderChainBanner(batchChain)}

                    <Card className="overflow-hidden">
                        <CardHeader
                            title={`Vuelos a Crear para ${batchDate}`}
                            subtitle={`${batchRows.length} filas preparadas (los duplicados ya existentes se omiten automáticamente)`}
                            icon={<Zap className="h-4 w-4" />}
                            action={
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={addBatchRow}
                                        className="inline-flex items-center gap-1 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        Agregar Tramo
                                    </button>
                                    {canEdit && (
                                        <button
                                            type="button"
                                            disabled={savingBatch}
                                            onClick={handleSaveBatch}
                                            className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-1.5 text-xs font-extrabold text-white hover:bg-emerald-700 disabled:opacity-50"
                                        >
                                            <Save className="h-3.5 w-3.5" />
                                            {savingBatch ? 'Guardando...' : 'Guardar Vuelos del Día'}
                                        </button>
                                    )}
                                </div>
                            }
                        />
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                    <tr>
                                        <th className="w-32 px-4 py-2.5">N° Vuelo</th>
                                        <th className="w-36 px-2 py-2.5">Tipo</th>
                                        <th className="px-2 py-2.5">Tramo Directo</th>
                                        <th className="w-32 px-2 py-2.5">Hora</th>
                                        <th className="w-16 px-4 py-2.5 text-center">Quitar</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 dark:divide-slate-800/70">
                                    {batchRows.map((row, idx) => (
                                        <tr key={idx}>
                                            <td className="px-4 py-2">
                                                <input
                                                    type="text"
                                                    value={row.numero_vuelo}
                                                    onChange={(e) =>
                                                        setBatchRows((prev) =>
                                                            prev.map((r, i) =>
                                                                i === idx ? { ...r, numero_vuelo: e.target.value } : r,
                                                            ),
                                                        )
                                                    }
                                                    placeholder="Ej. 715"
                                                    className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                />
                                            </td>
                                            <td className="px-2 py-2">
                                                <select
                                                    value={row.tipo_vuelo}
                                                    onChange={(e) =>
                                                        setBatchRows((prev) =>
                                                            prev.map((r, i) =>
                                                                i === idx
                                                                    ? {
                                                                          ...r,
                                                                          tipo_vuelo: e.target.value as
                                                                              | 'comercial'
                                                                              | 'charter'
                                                                              | 'especial',
                                                                      }
                                                                    : r,
                                                            ),
                                                        )
                                                    }
                                                    className="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                >
                                                    <option value="comercial">Comercial</option>
                                                    <option value="especial">Especial</option>
                                                    <option value="charter">Chárter</option>
                                                </select>
                                            </td>
                                            <td className="px-2 py-2">
                                                <select
                                                    value={row.ruta_id ?? ''}
                                                    onChange={(e) =>
                                                        setBatchRows((prev) =>
                                                            prev.map((r, i) =>
                                                                i === idx
                                                                    ? {
                                                                          ...r,
                                                                          ruta_id: e.target.value
                                                                              ? Number(e.target.value)
                                                                              : null,
                                                                      }
                                                                    : r,
                                                            ),
                                                        )
                                                    }
                                                    className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                >
                                                    <option value="">Seleccionar tramo...</option>
                                                    {directRoutes.map((rt) => (
                                                        <option key={rt.id} value={rt.id}>
                                                            {rt.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                            <td className="px-2 py-2">
                                                <input
                                                    type="time"
                                                    value={row.hora_despegue}
                                                    onChange={(e) =>
                                                        setBatchRows((prev) =>
                                                            prev.map((r, i) =>
                                                                i === idx
                                                                    ? { ...r, hora_despegue: e.target.value }
                                                                    : r,
                                                            ),
                                                        )
                                                    }
                                                    className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                />
                                            </td>
                                            <td className="px-4 py-2 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setBatchRows((prev) => prev.filter((_, i) => i !== idx))
                                                    }
                                                    className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60"
                                                >
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                </div>
            )}
        </AppLayout>
    );
}
