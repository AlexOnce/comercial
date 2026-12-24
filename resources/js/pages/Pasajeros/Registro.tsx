import { Fragment, useEffect, useMemo, useRef, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    BarChart3,
    Calendar,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    FileUp,
    Info,
    Lock,
    Plane,
    Save,
    Search,
    Upload,
    Users,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface DesgloseRuta {
    ruta_id?: number;
    label: string;
    via?: string;
    es_directo: boolean;
    pax: number;
}

interface FilaDia {
    id: number;
    numero_vuelo: string;
    hora: string;
    tramo: string;
    origen: string;
    destino: string;
    propios: number;
    infantes: number;
    desglose: DesgloseRuta[];
    transito: number;
    detalle_transito: string;
    asientos_ocupados: number;
    ocupacion_pct: number;
    ingreso_total: number;
    tiene_detalles: boolean;
}

interface DiaMes {
    day: number;
    date: string;
    vuelos: number;
    cargados: number;
    pax: number;
}

interface GrupoItem {
    id: number;
    nombre: string;
    clases: { id: number; letra: string; nombre_militar: string }[];
}

interface TipoItem {
    id: number;
    codigo: string;
    descripcion: string;
    is_inf: boolean;
}

interface VirtualHist {
    id: number;
    numero_vuelo: string;
    ruta: string;
    total_pax: number;
    ingreso_total: number;
}

interface RutaDisponible {
    id: number;
    label: string;
    via: string | null;
    es_directo: boolean;
}

interface FlightDetailPayload {
    vuelo: {
        id: number;
        numero_vuelo: string;
        fecha_operacion: string;
        fecha_fmt: string;
        hora: string;
        origen: string;
        destino: string;
        tramo: string;
        ruta_id: number | null;
        pax_transito: number;
        detalle_transito: string;
    };
    rutasDisponibles: RutaDisponible[];
    cantidadesPorRuta: Record<string, Record<string, number>>;
    tarifasPorRuta: Record<string, Record<string, number>>;
    frozenKeys: Record<string, boolean>;
}

interface PdfPreviewFlight {
    archivo: string;
    status: 'new' | 'exists' | 'duplicate' | 'error';
    error: string | null;
    vuelo: string;
    fecha: string | null;
    hora: string | null;
    tramo: string;
    propios_count: number;
    inf_propios: number;
    transito_seated: number;
    inf_transito: number;
    asientos_ocupados: number;
    ocupacion_pct: number;
    ingreso_estimado: number;
    desglose: DesgloseRuta[];
    detalle_transito: string | null;
    missing_tarifas: Record<string, number>;
    unparsed: string[];
    existing_pax: number | null;
}

interface PdfPreviewPayload {
    flights: PdfPreviewFlight[];
    dates_found: string[];
    primary_date: string | null;
    warnings: string[];
    errors: string[];
    totals: {
        files: number;
        valid: number;
        new: number;
        exists: number;
        duplicates: number;
        errors: number;
        propios: number;
        inf_propios: number;
        transito: number;
        asientos: number;
        capacidad: number;
        ocupacion_pct: number;
        ingreso: number;
        unparsed: number;
    };
}

interface RegistroPasajerosProps {
    canEdit: boolean;
    fecha: string;
    fechaFmt: string;
    prevDate: string;
    nextDate: string;
    latestDate: string | null;
    diasMes: DiaMes[];
    filasDia: FilaDia[];
    virtualesHistoricos: VirtualHist[];
    totalsDia: {
        vuelos: number;
        propios: number;
        infantes: number;
        transito: number;
        asientos: number;
        capacidad: number;
        ocupacion_pct: number;
        ingreso: number;
    };
    grupos: GrupoItem[];
    tipos: TipoItem[];
    openVueloId: number | null;
}

function getXsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export default function PasajerosRegistro(props: RegistroPasajerosProps) {
    const {
        canEdit,
        fecha,
        fechaFmt,
        prevDate,
        nextDate,
        latestDate,
        diasMes,
        filasDia,
        virtualesHistoricos,
        totalsDia,
        grupos,
        tipos,
        openVueloId,
    } = props;

    const [searchFlight, setSearchFlight] = useState('');

    // Nivel 2: Editor de Vuelo
    const [loadingDetail, setLoadingDetail] = useState(false);
    const [detail, setDetail] = useState<FlightDetailPayload | null>(null);
    const [activeRutaId, setActiveRutaId] = useState<string>('');
    const [cantidades, setCantidades] = useState<Record<string, Record<string, number>>>({});
    const [paxTransito, setPaxTransito] = useState<number>(0);
    const [detalleTransito, setDetalleTransito] = useState<string>('');
    const [savingFlight, setSavingFlight] = useState(false);
    const [hideEmptyClasses, setHideEmptyClasses] = useState(false);

    // Importador PDF
    const [pdfOpen, setPdfOpen] = useState(false);
    const [pdfLoading, setPdfLoading] = useState(false);
    const [pdfConfirming, setPdfConfirming] = useState(false);
    const [pdfError, setPdfError] = useState<string | null>(null);
    const [pdfPreviewId, setPdfPreviewId] = useState<string | null>(null);
    const [pdfPreview, setPdfPreview] = useState<PdfPreviewPayload | null>(null);
    const [overwriteExisting, setOverwriteExisting] = useState(false);
    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const infTipoIds = useMemo(() => new Set(tipos.filter((t) => t.is_inf).map((t) => t.id)), [tipos]);

    const openFlight = async (vueloId: number) => {
        setLoadingDetail(true);
        setPdfOpen(false);
        try {
            const res = await fetch(`/app/pasajeros/vuelo/${vueloId}`, {
                headers: { Accept: 'application/json' },
            });
            const json: FlightDetailPayload = await res.json();
            setDetail(json);
            setCantidades(json.cantidadesPorRuta ?? {});
            setPaxTransito(json.vuelo.pax_transito ?? 0);
            setDetalleTransito(json.vuelo.detalle_transito ?? '');
            const defaultRuta = json.vuelo.ruta_id
                ? String(json.vuelo.ruta_id)
                : json.rutasDisponibles[0]
                  ? String(json.rutasDisponibles[0].id)
                  : '';
            setActiveRutaId(defaultRuta);
        } finally {
            setLoadingDetail(false);
        }
    };

    useEffect(() => {
        if (openVueloId) {
            void openFlight(openVueloId);
        }
    }, [openVueloId]);

    const navigateDate = (nextFecha: string) => {
        setDetail(null);
        router.get('/app/pasajeros/registro', { fecha: nextFecha }, { preserveScroll: false });
    };

    const filteredFilas = useMemo(() => {
        const q = searchFlight.trim().toLowerCase();
        if (!q) return filasDia;
        return filasDia.filter(
            (f) => f.numero_vuelo.toLowerCase().includes(q) || f.tramo.toLowerCase().includes(q),
        );
    }, [filasDia, searchFlight]);

    // Live calculations for Level 2 flight editor (exact cent-integers + INF excluded from occupied seats!)
    const editorStats = useMemo(() => {
        if (!detail) {
            return {
                byRoute: {} as Record<string, { pax: number; inf: number; revCents: number }>,
                totalPropios: 0,
                totalInf: 0,
                asientosOcupados: 0,
                ocupacionPct: 0,
                totalRev: 0,
            };
        }

        const byRoute: Record<string, { pax: number; inf: number; revCents: number }> = {};
        let totalPropios = 0;
        let totalInf = 0;
        let totalRevCents = 0;

        for (const r of detail.rutasDisponibles) {
            const rKey = String(r.id);
            const qtyMap = cantidades[rKey] ?? {};
            const priceMap = detail.tarifasPorRuta[rKey] ?? {};
            let rPax = 0;
            let rInf = 0;
            let rRevCents = 0;

            for (const [cellKey, rawQty] of Object.entries(qtyMap)) {
                const qty = Math.max(0, Math.floor(Number(rawQty) || 0));
                if (qty <= 0) continue;
                const tipoId = Number(cellKey.split('-')[1]);
                const price = Number(priceMap[cellKey] ?? 0);
                rPax += qty;
                if (infTipoIds.has(tipoId)) rInf += qty;
                rRevCents += Math.round(price * 100) * qty;
            }

            byRoute[rKey] = { pax: rPax, inf: rInf, revCents: rRevCents };
            totalPropios += rPax;
            totalInf += rInf;
            totalRevCents += rRevCents;
        }

        const seatedPropios = Math.max(0, totalPropios - totalInf);
        const asientosOcupados = seatedPropios + Math.max(0, Number(paxTransito) || 0);
        const ocupacionPct = Math.round((asientosOcupados / 70) * 1000) / 10;

        return {
            byRoute,
            totalPropios,
            totalInf,
            asientosOcupados,
            ocupacionPct,
            totalRev: totalRevCents / 100,
        };
    }, [detail, cantidades, paxTransito, infTipoIds]);

    const setQty = (rutaKey: string, cellKey: string, nextVal: number) => {
        const clean = Math.max(0, Math.floor(nextVal) || 0);
        setCantidades((prev) => ({
            ...prev,
            [rutaKey]: {
                ...(prev[rutaKey] ?? {}),
                [cellKey]: clean,
            },
        }));
    };

    const handleSaveFlight = () => {
        if (!canEdit || !detail || savingFlight) return;
        setSavingFlight(true);
        router.post(
            `/app/pasajeros/vuelo/${detail.vuelo.id}`,
            {
                pax_transito: Math.max(0, Number(paxTransito) || 0),
                detalle_transito: detalleTransito.trim() || null,
                cantidades,
            },
            {
                preserveScroll: true,
                onSuccess: () => setDetail(null),
                onFinish: () => setSavingFlight(false),
            },
        );
    };

    // PDF Importer upload & preview
    const handlePdfFilesChange = async (fileList: FileList | null) => {
        if (!fileList || fileList.length === 0) return;
        setPdfError(null);
        setPdfLoading(true);
        try {
            const fd = new FormData();
            Array.from(fileList).forEach((f) => fd.append('files[]', f));
            if (fecha) fd.append('expected_date', fecha);

            const res = await fetch('/app/pasajeros/pdf/preview', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': getXsrfToken(),
                },
                body: fd,
            });

            const json = await res.json();
            if (!res.ok) {
                setPdfError(json.message ?? 'Error al analizar los PDFs.');
                setPdfPreview(null);
                setPdfPreviewId(null);
                return;
            }
            setPdfPreviewId(json.preview_id);
            setPdfPreview(json.preview);
        } catch {
            setPdfError('No se pudo conectar con el servidor para analizar los PDFs.');
        } finally {
            setPdfLoading(false);
        }
    };

    const handleConfirmPdfImport = () => {
        if (!pdfPreviewId || pdfConfirming) return;
        setPdfConfirming(true);
        router.post(
            '/app/pasajeros/pdf/confirm',
            {
                preview_id: pdfPreviewId,
                overwrite_existing: overwriteExisting,
            },
            {
                onSuccess: () => {
                    setPdfOpen(false);
                    setPdfPreview(null);
                    setPdfPreviewId(null);
                    setOverwriteExisting(false);
                },
                onFinish: () => setPdfConfirming(false),
            },
        );
    };

    const activeRoutePrices = detail?.tarifasPorRuta[activeRutaId] ?? {};
    const activeRouteQtys = cantidades[activeRutaId] ?? {};
    const activeRouteStats = editorStats.byRoute[activeRutaId] ?? { pax: 0, inf: 0, revCents: 0 };

    return (
        <AppLayout
            title="Control de Pasajeros · Registro Diario"
            subtitle={`Carga por vuelo físico con transbordos, tránsito, infantes e importador de PDFs · ${fechaFmt}`}
        >
            <Head title="Registro Pasajeros" />

            {/* Sub-navigation + PDF Importer CTA */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href={`/app/pasajeros/registro?fecha=${fecha}`}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <Users className="h-3.5 w-3.5" />
                        Registro Pasajeros
                    </Link>
                    <Link
                        href={`/app/pasajeros/reporte?mes=${fecha.slice(0, 7)}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <BarChart3 className="h-3.5 w-3.5" />
                        Reporte Pasajeros
                    </Link>
                </div>

                {canEdit && !detail && (
                    <button
                        type="button"
                        onClick={() => {
                            setPdfOpen((v) => !v);
                            setPdfError(null);
                        }}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-extrabold text-white shadow-xs shadow-emerald-600/20 transition-colors hover:bg-emerald-700"
                    >
                        <FileUp className="h-4 w-4" />
                        {pdfOpen ? 'Cerrar Importador PDF' : 'Importar PDFs del Día'}
                    </button>
                )}
            </div>

            {/* =============================================================== */}
            {/* IMPORTADOR DE PDFs DEL DÍA                                      */}
            {/* =============================================================== */}
            {pdfOpen && !detail && (
                <Card className="mb-6 p-5">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 dark:border-slate-800">
                        <div>
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                Importador de PDFs de Pases de Abordar (Día Completo)
                            </h3>
                            <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                Sube los PDFs de vuelos del día (ej. <code>715 CBB-VVI.pdf</code>). Se separan
                                automáticamente propios, conexiones/transbordos, infantes (INF) y tránsito antes de
                                guardar.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => {
                                setPdfOpen(false);
                                setPdfPreview(null);
                                setPdfPreviewId(null);
                            }}
                            className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    </div>

                    <div className="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-6 text-center dark:border-slate-700 dark:bg-slate-800/40">
                        <Upload className="mx-auto h-8 w-8 text-emerald-600 dark:text-emerald-400" />
                        <p className="mt-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                            Selecciona uno o varios archivos PDF del día
                        </p>
                        <input
                            ref={fileInputRef}
                            type="file"
                            multiple
                            accept=".pdf,application/pdf"
                            onChange={(e) => void handlePdfFilesChange(e.target.files)}
                            className="mt-3 text-xs text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-sky-600 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-sky-700 dark:text-slate-300"
                        />
                        {pdfLoading && (
                            <p className="mt-3 text-xs font-bold text-sky-600 dark:text-sky-400">
                                Analizando PDFs y validando tarifas...
                            </p>
                        )}
                    </div>

                    {pdfError && (
                        <div className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300">
                            {pdfError}
                        </div>
                    )}

                    {pdfPreview && (
                        <div className="mt-5 space-y-4">
                            {pdfPreview.errors.length > 0 && (
                                <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200">
                                    <div className="font-extrabold">Errores detectados:</div>
                                    <ul className="mt-1 list-disc pl-5">
                                        {pdfPreview.errors.map((e, i) => (
                                            <li key={i}>{e}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {pdfPreview.warnings.length > 0 && (
                                <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                                    <div className="font-extrabold">Observaciones / Advertencias:</div>
                                    <ul className="mt-1 list-disc pl-5">
                                        {pdfPreview.warnings.map((w, i) => (
                                            <li key={i}>{w}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {/* Totals strip */}
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
                                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                                    <div className="text-[10px] font-bold uppercase text-slate-400">Vuelos Válidos</div>
                                    <div className="mt-1 text-base font-black text-slate-900 dark:text-white">
                                        {pdfPreview.totals.valid} ({pdfPreview.totals.new} nuevos)
                                    </div>
                                </div>
                                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                                    <div className="text-[10px] font-bold uppercase text-slate-400">Propios</div>
                                    <div className="mt-1 text-base font-black text-sky-700 dark:text-sky-400">
                                        {pdfPreview.totals.propios}{' '}
                                        {pdfPreview.totals.inf_propios > 0 && (
                                            <span className="text-xs font-bold text-slate-500">
                                                ({pdfPreview.totals.inf_propios} INF)
                                            </span>
                                        )}
                                    </div>
                                </div>
                                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                                    <div className="text-[10px] font-bold uppercase text-slate-400">Tránsito</div>
                                    <div className="mt-1 text-base font-black text-amber-700 dark:text-amber-400">
                                        {pdfPreview.totals.transito}
                                    </div>
                                </div>
                                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                                    <div className="text-[10px] font-bold uppercase text-slate-400">Ocupación</div>
                                    <div className="mt-1 text-base font-black text-slate-900 dark:text-white">
                                        {pdfPreview.totals.asientos}/{pdfPreview.totals.capacidad} (
                                        {pdfPreview.totals.ocupacion_pct}%)
                                    </div>
                                </div>
                                <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                                    <div className="text-[10px] font-bold uppercase text-slate-400">Ingreso Est.</div>
                                    <div className="mt-1 text-base font-black text-emerald-700 dark:text-emerald-400">
                                        {formatBs(pdfPreview.totals.ingreso)}
                                    </div>
                                </div>
                            </div>

                            {/* Preview Flights Table */}
                            <div className="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                <table className="w-max min-w-full border-collapse text-left text-xs">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70">
                                        <tr>
                                            <th className="whitespace-nowrap px-3 py-2.5">Estado</th>
                                            <th className="whitespace-nowrap px-3 py-2.5">Vuelo / Fecha</th>
                                            <th className="whitespace-nowrap px-3 py-2.5">Tramo</th>
                                            <th className="whitespace-nowrap px-3 py-2.5">Propios / Desglose</th>
                                            <th className="whitespace-nowrap px-3 py-2.5">Tránsito</th>
                                            <th className="whitespace-nowrap px-3 py-2.5 text-right">Asientos</th>
                                            <th className="whitespace-nowrap px-3 py-2.5 text-right">Ingreso</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800">
                                        {pdfPreview.flights.map((fl, i) => (
                                            <tr key={i}>
                                                <td className="whitespace-nowrap px-3 py-2">
                                                    <span
                                                        className={cn(
                                                            'rounded-md px-2 py-0.5 text-[10px] font-bold uppercase',
                                                            fl.status === 'new' &&
                                                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
                                                            fl.status === 'exists' &&
                                                                'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
                                                            fl.status === 'duplicate' &&
                                                                'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                                            fl.status === 'error' &&
                                                                'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
                                                        )}
                                                    >
                                                        {fl.status === 'new'
                                                            ? 'Nuevo'
                                                            : fl.status === 'exists'
                                                              ? `Existe (${fl.existing_pax} PAX)`
                                                              : fl.status === 'duplicate'
                                                                ? 'Duplicado'
                                                                : 'Error'}
                                                    </span>
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-2">
                                                    <div className="font-extrabold text-slate-900 dark:text-white">
                                                        {fl.vuelo}
                                                    </div>
                                                    <div className="text-[10px] text-slate-400">
                                                        {fl.fecha} {fl.hora?.slice(0, 5)}
                                                    </div>
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-2 font-bold">{fl.tramo}</td>
                                                <td className="px-3 py-2">
                                                    <div className="font-bold">
                                                        {fl.propios_count} PAX{' '}
                                                        {fl.inf_propios > 0 && (
                                                            <span className="text-[10px] text-slate-400">
                                                                ({fl.inf_propios} INF)
                                                            </span>
                                                        )}
                                                    </div>
                                                    <div className="mt-0.5 flex flex-wrap gap-1">
                                                        {fl.desglose.map((d, j) => (
                                                            <span
                                                                key={j}
                                                                className={cn(
                                                                    'rounded px-1.5 py-0.5 text-[10px] font-semibold',
                                                                    d.es_directo
                                                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                                        : 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                                                                )}
                                                            >
                                                                {d.label}: {d.pax}
                                                            </span>
                                                        ))}
                                                    </div>
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-2">
                                                    {fl.transito_seated > 0 ? (
                                                        <div>
                                                            <span className="font-bold text-amber-700 dark:text-amber-400">
                                                                +{fl.transito_seated}
                                                            </span>
                                                            {fl.detalle_transito && (
                                                                <div className="text-[10px] text-slate-400">
                                                                    {fl.detalle_transito}
                                                                </div>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <span className="text-slate-300">—</span>
                                                    )}
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-2 text-right font-bold">
                                                    {fl.asientos_ocupados}/70 ({fl.ocupacion_pct}%)
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-2 text-right font-extrabold text-emerald-700 dark:text-emerald-400">
                                                    {formatBs(fl.ingreso_estimado)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3 pt-2">
                                <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    <input
                                        type="checkbox"
                                        checked={overwriteExisting}
                                        onChange={(e) => setOverwriteExisting(e.target.checked)}
                                        className="rounded border-slate-300 text-amber-600"
                                    />
                                    Reemplazar vuelos ya existentes (conservando su combustible)
                                </label>

                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setPdfPreview(null);
                                            setPdfPreviewId(null);
                                            if (fileInputRef.current) fileInputRef.current.value = '';
                                        }}
                                        className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                    >
                                        Limpiar
                                    </button>
                                    <button
                                        type="button"
                                        disabled={pdfConfirming || pdfPreview.totals.valid === 0}
                                        onClick={handleConfirmPdfImport}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-2 text-xs font-extrabold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-50"
                                    >
                                        <CheckCircle2 className="h-4 w-4" />
                                        {pdfConfirming ? 'Importando...' : 'Confirmar e Importar'}
                                    </button>
                                </div>
                            </div>
                        </div>
                    )}
                </Card>
            )}

            {/* =============================================================== */}
            {/* NIVEL 1: RESUMEN DIARIO DE VUELOS FÍSICOS                       */}
            {/* =============================================================== */}
            {!detail && (
                <>
                    {/* Date Navigation + Monthly Strip */}
                    <Card className="mb-6">
                        <div className="space-y-4 p-4 sm:p-5">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 dark:text-slate-400">
                                        <Calendar className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                                        Fecha Operación:
                                    </span>
                                    <div className="inline-flex items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                                        <button
                                            type="button"
                                            onClick={() => navigateDate(prevDate)}
                                            title="Día operativo anterior"
                                            className="px-2.5 py-2 text-slate-600 hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-slate-700"
                                        >
                                            <ChevronLeft className="h-4 w-4" />
                                        </button>
                                        <input
                                            type="date"
                                            value={fecha}
                                            onChange={(e) => e.target.value && navigateDate(e.target.value)}
                                            className="bg-transparent px-2 py-1.5 text-xs font-bold text-slate-900 focus:outline-none dark:text-white"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => navigateDate(nextDate)}
                                            title="Día operativo siguiente"
                                            className="px-2.5 py-2 text-slate-600 hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-slate-700"
                                        >
                                            <ChevronRight className="h-4 w-4" />
                                        </button>
                                    </div>
                                    {latestDate && latestDate !== fecha && (
                                        <button
                                            type="button"
                                            onClick={() => navigateDate(latestDate)}
                                            className="text-xs font-bold text-sky-600 hover:underline dark:text-sky-400"
                                        >
                                            Ir al último ({latestDate})
                                        </button>
                                    )}
                                </div>

                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="text"
                                        value={searchFlight}
                                        onChange={(e) => setSearchFlight(e.target.value)}
                                        placeholder="Filtrar vuelo o tramo..."
                                        className="w-48 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            {/* Compact Monthly Day Strip */}
                            <div className="grid grid-cols-7 gap-1 sm:grid-cols-11 md:grid-cols-16">
                                {diasMes.map((d) => {
                                    const active = d.date === fecha;
                                    const allLoaded = d.vuelos > 0 && d.cargados === d.vuelos;
                                    const partial = d.vuelos > 0 && d.cargados > 0 && d.cargados < d.vuelos;
                                    const pendingOnly = d.vuelos > 0 && d.cargados === 0;
                                    return (
                                        <button
                                            key={d.date}
                                            type="button"
                                            onClick={() => navigateDate(d.date)}
                                            title={`${d.date}: ${d.cargados}/${d.vuelos} vuelos con PAX (${d.pax} PAX)`}
                                            className={cn(
                                                'flex flex-col items-center rounded-xl border px-1 py-1.5 text-center transition-all',
                                                active
                                                    ? 'border-sky-600 bg-sky-600 text-white shadow-sm ring-2 ring-sky-600/25'
                                                    : allLoaded
                                                      ? 'border-emerald-200 bg-emerald-50/80 text-emerald-800 hover:border-emerald-400 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                      : partial
                                                        ? 'border-amber-200 bg-amber-50/80 text-amber-800 hover:border-amber-400 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300'
                                                        : pendingOnly
                                                          ? 'border-slate-300 bg-white text-slate-700 hover:border-sky-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'
                                                          : 'border-slate-200/60 bg-slate-50/40 text-slate-400 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-600',
                                            )}
                                        >
                                            <span className="text-[11px] font-extrabold tabular-nums">
                                                {String(d.day).padStart(2, '0')}
                                            </span>
                                            <span
                                                className={cn(
                                                    'text-[9px] font-semibold tabular-nums',
                                                    active ? 'text-sky-100' : 'opacity-80',
                                                )}
                                            >
                                                {d.vuelos > 0 ? `${d.cargados}/${d.vuelos}` : '·'}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    </Card>

                    {/* 4 Day KPI Cards */}
                    <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <KpiCard
                            label={`Vuelos Físicos · ${fechaFmt}`}
                            value={formatNumber(totalsDia.vuelos)}
                            subtext={`Capacidad ofertada: ${formatNumber(totalsDia.capacidad)} asientos`}
                            tone="sky"
                            icon={<Plane className="h-5 w-5" />}
                        />
                        <KpiCard
                            label="Pasajeros Propios"
                            value={`${formatNumber(totalsDia.propios)} PAX`}
                            subtext={
                                totalsDia.infantes > 0
                                    ? `Incluye ${totalsDia.infantes} INF (no ocupan asiento)`
                                    : 'Boletos originados en estos vuelos'
                            }
                            tone="indigo"
                            icon={<Users className="h-5 w-5" />}
                        />
                        <KpiCard
                            label="Pasajeros en Tránsito"
                            value={`${formatNumber(totalsDia.transito)} PAX`}
                            subtext="Solo ocupan asiento (ya cobrados en origen)"
                            tone="amber"
                            icon={<Users className="h-5 w-5" />}
                        />
                        <KpiCard
                            label="Ocupación / Ingreso Día"
                            value={`${totalsDia.ocupacion_pct.toFixed(1)}%`}
                            subtext={`${totalsDia.asientos}/${totalsDia.capacidad} as. · ${formatBs(totalsDia.ingreso)}`}
                            tone={totalsDia.ocupacion_pct >= 70 ? 'emerald' : 'sky'}
                            icon={<CheckCircle2 className="h-5 w-5" />}
                        />
                    </section>

                    {/* Day Flights Table */}
                    <Card className="overflow-hidden">
                        <CardHeader
                            title={`Vuelos Comerciales Físicos · ${fechaFmt}`}
                            subtitle={
                                loadingDetail
                                    ? 'Cargando matriz tarifaria del vuelo...'
                                    : 'Haz clic en Cargar / Editar para gestionar categorías, transbordos y tránsito'
                            }
                            icon={<Plane className="h-4 w-4" />}
                        />

                        {filteredFilas.length === 0 ? (
                            <div className="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                                No hay vuelos comerciales físicos registrados para el <strong>{fechaFmt}</strong>.
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-max min-w-full border-collapse text-left text-xs">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                        <tr>
                                            <th className="whitespace-nowrap px-4 py-3">Vuelo / Hora</th>
                                            <th className="whitespace-nowrap px-3 py-3">Tramo Físico</th>
                                            <th className="px-3 py-3">Pasajeros Propios (Origen = Vuelo)</th>
                                            <th className="whitespace-nowrap px-3 py-3">En Tránsito</th>
                                            <th className="whitespace-nowrap px-3 py-3 text-right">Asientos / Ocup.</th>
                                            <th className="whitespace-nowrap px-3 py-3 text-right">Ingreso</th>
                                            <th className="whitespace-nowrap px-4 py-3 text-right">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                        {filteredFilas.map((f) => (
                                            <tr
                                                key={f.id}
                                                className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                            >
                                                <td className="whitespace-nowrap px-4 py-3">
                                                    <div className="font-extrabold text-sky-700 dark:text-sky-400">
                                                        Vuelo {f.numero_vuelo}
                                                    </div>
                                                    <div className="text-[10px] text-slate-400">{f.hora}</div>
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-3">
                                                    <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-800 dark:bg-slate-800 dark:text-slate-100">
                                                        {f.tramo}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-3">
                                                    <div className="font-bold text-slate-900 dark:text-white">
                                                        {f.propios} PAX
                                                        {f.infantes > 0 && (
                                                            <span className="ml-1.5 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                                {f.infantes} INF
                                                            </span>
                                                        )}
                                                    </div>
                                                    {f.desglose.length > 0 && (
                                                        <div className="mt-1 flex flex-wrap gap-1">
                                                            {f.desglose.map((d, idx) => (
                                                                <span
                                                                    key={idx}
                                                                    className={cn(
                                                                        'rounded-md px-1.5 py-0.5 text-[10px] font-bold',
                                                                        d.es_directo
                                                                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                                            : 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                                                                    )}
                                                                >
                                                                    {d.label}: {d.pax}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-3">
                                                    {f.transito > 0 ? (
                                                        <div>
                                                            <span className="rounded-md bg-amber-50 px-2 py-0.5 font-extrabold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                                                                +{f.transito} tráns.
                                                            </span>
                                                            {f.detalle_transito && (
                                                                <div className="mt-0.5 text-[10px] text-slate-400">
                                                                    {f.detalle_transito}
                                                                </div>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <span className="text-slate-300 dark:text-slate-700">—</span>
                                                    )}
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-3 text-right">
                                                    <span
                                                        className={cn(
                                                            'inline-block rounded-lg px-2 py-0.5 font-extrabold',
                                                            f.asientos_ocupados > 70
                                                                ? 'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300'
                                                                : f.ocupacion_pct >= 70
                                                                  ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                                  : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                                        )}
                                                    >
                                                        {f.asientos_ocupados}/70 ({f.ocupacion_pct.toFixed(1)}%)
                                                    </span>
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-3 text-right font-extrabold text-emerald-700 dark:text-emerald-400">
                                                    {f.ingreso_total > 0 ? formatBs(f.ingreso_total) : '—'}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                                    <button
                                                        type="button"
                                                        disabled={loadingDetail}
                                                        onClick={() => void openFlight(f.id)}
                                                        className={cn(
                                                            'rounded-xl px-3.5 py-1.5 text-xs font-bold transition-colors',
                                                            f.tiene_detalles
                                                                ? 'border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300'
                                                                : 'bg-sky-600 text-white hover:bg-sky-700',
                                                        )}
                                                    >
                                                        {f.tiene_detalles ? 'Editar PAX' : 'Cargar PAX'}
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                    <tfoot className="border-t-2 border-slate-200 bg-slate-50 font-black tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800/80 dark:text-white">
                                        <tr>
                                            <td className="px-4 py-3 uppercase">Total</td>
                                            <td className="px-3 py-3">{totalsDia.vuelos} vuelos</td>
                                            <td className="px-3 py-3">
                                                {formatNumber(totalsDia.propios)} boletos únicos
                                                {totalsDia.infantes > 0 && (
                                                    <span className="ml-1.5 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">
                                                        ({totalsDia.infantes} INF)
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-3 py-3">{formatNumber(totalsDia.transito)} tránsitos</td>
                                            <td className="whitespace-nowrap px-3 py-3 text-right">
                                                {totalsDia.asientos} / {totalsDia.capacidad} (
                                                {totalsDia.ocupacion_pct.toFixed(1)}%)
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-3 text-right text-emerald-700 dark:text-emerald-400">
                                                {formatBs(totalsDia.ingreso)}
                                            </td>
                                            <td />
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        )}
                    </Card>

                    {virtualesHistoricos.length > 0 && (
                        <div className="mt-4 flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <Info className="mt-0.5 h-4 w-4 shrink-0" />
                            <div>
                                <strong>Nota histórica ({fechaFmt}):</strong> existen {virtualesHistoricos.length}{' '}
                                registro(s) históricos de conexiones virtuales (
                                {virtualesHistoricos.map((v) => `${v.numero_vuelo}: ${v.total_pax} PAX`).join(', ')}).
                                Sus ingresos históricos se preservan en los reportes pero quedan excluidos de la
                                capacidad física.
                            </div>
                        </div>
                    )}
                </>
            )}

            {/* =============================================================== */}
            {/* NIVEL 2: MATRIZ DE CATEGORÍAS POR DESTINO + TRANSBORDOS + INF   */}
            {/* =============================================================== */}
            {detail && (
                <div className="space-y-5 pb-28">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <button
                            type="button"
                            onClick={() => setDetail(null)}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" />
                            Volver al resumen del {detail.vuelo.fecha_fmt}
                        </button>

                        <button
                            type="button"
                            onClick={() => setHideEmptyClasses((v) => !v)}
                            className={cn(
                                'rounded-xl border px-3 py-1.5 text-xs font-semibold',
                                hideEmptyClasses
                                    ? 'border-sky-600 bg-sky-600 text-white'
                                    : 'border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
                            )}
                        >
                            {hideEmptyClasses ? 'Mostrando solo clases con tarifa' : 'Ocultar clases sin tarifa'}
                        </button>
                    </div>

                    {/* Flight Hero Banner */}
                    <div className="rounded-2xl bg-gradient-to-r from-slate-900 via-sky-950 to-slate-900 p-5 text-white shadow-lg">
                        <div className="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <div className="text-[11px] font-bold uppercase tracking-wider text-sky-300">
                                    Vuelo Físico · {detail.vuelo.fecha_fmt} · {detail.vuelo.hora}
                                </div>
                                <h2 className="mt-1 text-xl font-black tracking-tight">
                                    VUELO {detail.vuelo.numero_vuelo} — {detail.vuelo.tramo}
                                </h2>
                            </div>

                            <div className="flex flex-wrap items-center gap-6 tabular-nums">
                                <div>
                                    <div className="text-[10px] font-bold uppercase text-sky-300">Propios</div>
                                    <div className="text-lg font-black">
                                        {editorStats.totalPropios} PAX
                                        {editorStats.totalInf > 0 && (
                                            <span className="ml-1.5 text-xs font-bold text-indigo-300">
                                                ({editorStats.totalInf} INF)
                                            </span>
                                        )}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-[10px] font-bold uppercase text-amber-300">En Tránsito</div>
                                    <div className="text-lg font-black text-amber-300">{paxTransito} PAX</div>
                                </div>
                                <div>
                                    <div className="text-[10px] font-bold uppercase text-sky-300">
                                        Asientos (sin INF)
                                    </div>
                                    <div
                                        className={cn(
                                            'text-lg font-black',
                                            editorStats.asientosOcupados > 70 ? 'text-rose-400' : 'text-white',
                                        )}
                                    >
                                        {editorStats.asientosOcupados} / 70 ({editorStats.ocupacionPct.toFixed(1)}%)
                                    </div>
                                </div>
                                <div>
                                    <div className="text-[10px] font-bold uppercase text-emerald-300">
                                        Ingreso Neto
                                    </div>
                                    <div className="text-lg font-black text-emerald-300">
                                        {formatBs(editorStats.totalRev)}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Tránsito Card */}
                    <Card className="p-4">
                        <div className="flex flex-wrap items-end gap-4">
                            <div>
                                <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Pasajeros en Tránsito (sentados)
                                </label>
                                <input
                                    type="number"
                                    min={0}
                                    max={70}
                                    disabled={!canEdit}
                                    value={paxTransito}
                                    onChange={(e) => setPaxTransito(Math.max(0, parseInt(e.target.value, 10) || 0))}
                                    className="w-28 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-right text-xs font-extrabold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <div className="min-w-[220px] flex-1">
                                <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Detalle / Procedencia de Tránsito (opcional)
                                </label>
                                <input
                                    type="text"
                                    maxLength={255}
                                    disabled={!canEdit}
                                    value={detalleTransito}
                                    onChange={(e) => setDetalleTransito(e.target.value)}
                                    placeholder="Ej. vienen de CBB  ó  18 CBB + 12 VVI"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <p className="max-w-xs text-[11px] text-slate-500 dark:text-slate-400">
                                Pasajeros con <strong>ORIGEN ≠ {detail.vuelo.origen}</strong>. Ya fueron cobrados en su
                                vuelo inicial; solo suman a la ocupación física.
                            </p>
                        </div>
                    </Card>

                    {/* Destination Tabs (Directo + Transbordos) */}
                    <div>
                        <div className="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Destino Comercial del Boleto (origen {detail.vuelo.origen}):
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {detail.rutasDisponibles.map((rd) => {
                                const rKey = String(rd.id);
                                const active = activeRutaId === rKey;
                                const st = editorStats.byRoute[rKey] ?? { pax: 0, inf: 0, revCents: 0 };
                                return (
                                    <button
                                        key={rd.id}
                                        type="button"
                                        onClick={() => setActiveRutaId(rKey)}
                                        className={cn(
                                            'inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition-all',
                                            active
                                                ? 'border-sky-600 bg-sky-600 text-white shadow-sm'
                                                : 'border-slate-200 bg-white text-slate-700 hover:border-sky-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200',
                                        )}
                                    >
                                        <span>
                                            {rd.label}{' '}
                                            <span className="text-[10px] font-medium opacity-80">
                                                {rd.es_directo ? '(Directo)' : rd.via ? `(${rd.via})` : ''}
                                            </span>
                                        </span>
                                        <span
                                            className={cn(
                                                'rounded-full px-2 py-0.5 text-[10px] font-extrabold',
                                                active
                                                    ? 'bg-white/25 text-white'
                                                    : st.pax > 0
                                                      ? 'bg-emerald-500 text-white'
                                                      : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                            )}
                                        >
                                            {st.pax}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    {/* Tariff Matrix for Active Destination */}
                    <Card className="overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="w-max min-w-full border-collapse text-left text-xs">
                                <thead className="border-b border-slate-200 bg-slate-900 text-[10px] font-bold uppercase text-white dark:border-slate-700 dark:bg-slate-950">
                                    <tr>
                                        <th className="sticky left-0 z-20 min-w-[165px] whitespace-nowrap border-r border-slate-700 bg-slate-900 px-4 py-3 dark:bg-slate-950">
                                            Clase / Grupo
                                        </th>
                                        {tipos.map((t) => (
                                            <th
                                                key={t.id}
                                                className="min-w-[110px] whitespace-nowrap px-2 py-2.5 text-center"
                                            >
                                                <div>{t.codigo}</div>
                                                <div className="text-[9px] font-normal normal-case text-slate-400">
                                                    {t.descripcion}
                                                </div>
                                            </th>
                                        ))}
                                        <th className="min-w-[82px] whitespace-nowrap border-l border-slate-700 px-3 py-3 text-center">
                                            Total PAX
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                    {grupos.map((g) => {
                                        const visibleClases = g.clases.filter((cl) => {
                                            if (!hideEmptyClasses) return true;
                                            return tipos.some((tp) => {
                                                const k = `${cl.id}-${tp.id}`;
                                                return (
                                                    activeRoutePrices[k] !== undefined ||
                                                    (activeRouteQtys[k] ?? 0) > 0
                                                );
                                            });
                                        });
                                        if (visibleClases.length === 0) return null;

                                        return (
                                            <Fragment key={g.id}>
                                                <tr className="bg-slate-100/90 dark:bg-slate-800/80">
                                                    <td
                                                        colSpan={tipos.length + 2}
                                                        className="sticky left-0 px-4 py-2 text-[10px] font-extrabold uppercase tracking-wider text-sky-800 dark:text-sky-300"
                                                    >
                                                        Grupo {g.nombre}
                                                    </td>
                                                </tr>
                                                {visibleClases.map((cl) => {
                                                    const rowTotal = tipos.reduce(
                                                        (acc, tp) => acc + (activeRouteQtys[`${cl.id}-${tp.id}`] ?? 0),
                                                        0,
                                                    );
                                                    return (
                                                        <tr
                                                            key={cl.id}
                                                            className="hover:bg-slate-50/70 dark:hover:bg-slate-800/30"
                                                        >
                                                            <td className="sticky left-0 z-10 whitespace-nowrap border-r border-slate-200 bg-white px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900">
                                                                <div className="font-extrabold text-slate-900 dark:text-white">
                                                                    Clase {cl.letra}
                                                                </div>
                                                                {cl.nombre_militar && (
                                                                    <div className="text-[10px] uppercase text-slate-400">
                                                                        {cl.nombre_militar}
                                                                    </div>
                                                                )}
                                                            </td>
                                                            {tipos.map((tp) => {
                                                                const k = `${cl.id}-${tp.id}`;
                                                                const price = activeRoutePrices[k];
                                                                const qty = activeRouteQtys[k] ?? 0;
                                                                const isFrozen = Boolean(
                                                                    detail.frozenKeys[`${activeRutaId}|${k}`],
                                                                );
                                                                const enabled = price !== undefined || qty > 0;

                                                                return (
                                                                    <td key={tp.id} className="px-2 py-2 text-center">
                                                                        {enabled ? (
                                                                            <div className="inline-flex flex-col items-center gap-1">
                                                                                {canEdit ? (
                                                                                    <div className="inline-flex items-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                                                                                        <button
                                                                                            type="button"
                                                                                            onClick={() =>
                                                                                                setQty(
                                                                                                    activeRutaId,
                                                                                                    k,
                                                                                                    qty - 1,
                                                                                                )
                                                                                            }
                                                                                            className="px-2 py-1 text-xs font-extrabold text-slate-600 hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-slate-700"
                                                                                        >
                                                                                            −
                                                                                        </button>
                                                                                        <input
                                                                                            type="number"
                                                                                            min={0}
                                                                                            value={qty}
                                                                                            onChange={(e) =>
                                                                                                setQty(
                                                                                                    activeRutaId,
                                                                                                    k,
                                                                                                    parseInt(
                                                                                                        e.target.value,
                                                                                                        10,
                                                                                                    ) || 0,
                                                                                                )
                                                                                            }
                                                                                            className={cn(
                                                                                                'w-10 border-x border-slate-200 py-1 text-center text-xs font-extrabold focus:outline-none dark:border-slate-700',
                                                                                                qty > 0
                                                                                                    ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200'
                                                                                                    : 'bg-white text-slate-800 dark:bg-slate-900 dark:text-white',
                                                                                            )}
                                                                                        />
                                                                                        <button
                                                                                            type="button"
                                                                                            onClick={() =>
                                                                                                setQty(
                                                                                                    activeRutaId,
                                                                                                    k,
                                                                                                    qty + 1,
                                                                                                )
                                                                                            }
                                                                                            className="px-2 py-1 text-xs font-extrabold text-slate-600 hover:bg-slate-200 dark:text-slate-300 dark:hover:bg-slate-700"
                                                                                        >
                                                                                            +
                                                                                        </button>
                                                                                    </div>
                                                                                ) : (
                                                                                    <span className="font-extrabold">
                                                                                        {qty}
                                                                                    </span>
                                                                                )}
                                                                                {price !== undefined ? (
                                                                                    <span
                                                                                        title={
                                                                                            isFrozen
                                                                                                ? 'Precio histórico congelado'
                                                                                                : 'Tarifa vigente'
                                                                                        }
                                                                                        className={cn(
                                                                                            'inline-flex items-center gap-0.5 rounded px-1.5 py-0.5 text-[10px] font-bold',
                                                                                            isFrozen
                                                                                                ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                                                                                                : 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                                                                                        )}
                                                                                    >
                                                                                        {isFrozen && (
                                                                                            <Lock className="h-2.5 w-2.5" />
                                                                                        )}
                                                                                        Bs. {price.toFixed(0)}
                                                                                    </span>
                                                                                ) : (
                                                                                    <span className="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950 dark:text-rose-300">
                                                                                        Sin tarifa
                                                                                    </span>
                                                                                )}
                                                                            </div>
                                                                        ) : (
                                                                            <span className="text-[10px] font-semibold text-slate-300 dark:text-slate-700">
                                                                                N/A
                                                                            </span>
                                                                        )}
                                                                    </td>
                                                                );
                                                            })}
                                                            <td className="border-l border-slate-100 px-3 py-2 text-center font-black text-sky-700 dark:border-slate-800 dark:text-sky-400">
                                                                {rowTotal > 0 ? rowTotal : '—'}
                                                            </td>
                                                        </tr>
                                                    );
                                                })}
                                            </Fragment>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </Card>

                    {/* Sticky Save Bar */}
                    <div className="fixed right-0 bottom-0 left-0 z-20 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-2xl backdrop-blur-md lg:left-[258px] dark:border-slate-800 dark:bg-slate-900/95">
                        <div className="mx-auto flex max-w-[1600px] flex-wrap items-center justify-between gap-3">
                            <div className="flex flex-wrap items-center gap-5 text-xs tabular-nums">
                                <div>
                                    <span className="text-[10px] font-bold uppercase text-slate-400">
                                        Destino Activo
                                    </span>
                                    <div className="font-extrabold text-slate-900 dark:text-white">
                                        {activeRouteStats.pax} PAX · {formatBs(activeRouteStats.revCents / 100)}
                                    </div>
                                </div>
                                <div className="border-l border-slate-200 pl-5 dark:border-slate-700">
                                    <span className="text-[10px] font-bold uppercase text-slate-400">
                                        Ocupación Física (excl. INF)
                                    </span>
                                    <div
                                        className={cn(
                                            'flex items-center gap-1.5 font-black',
                                            editorStats.asientosOcupados > 70
                                                ? 'text-rose-600 dark:text-rose-400'
                                                : 'text-emerald-700 dark:text-emerald-400',
                                        )}
                                    >
                                        {editorStats.asientosOcupados > 70 && <AlertTriangle className="h-3.5 w-3.5" />}
                                        {editorStats.asientosOcupados} / 70 ({editorStats.ocupacionPct.toFixed(1)}%) ·{' '}
                                        {formatBs(editorStats.totalRev)}
                                    </div>
                                </div>
                            </div>

                            {canEdit && (
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setDetail(null)}
                                        className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="button"
                                        disabled={savingFlight}
                                        onClick={handleSaveFlight}
                                        className="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-5 py-2 text-xs font-extrabold text-white shadow-sm shadow-sky-600/25 hover:bg-sky-700 disabled:opacity-60"
                                    >
                                        <Save className="h-4 w-4" />
                                        {savingFlight ? 'Guardando...' : 'Guardar Pasajeros del Vuelo'}
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
