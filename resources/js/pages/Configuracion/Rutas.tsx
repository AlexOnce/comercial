import { useMemo, useState, type FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Check,
    FileSpreadsheet,
    GitBranch,
    Layers,
    Pencil,
    Plane,
    Plus,
    Route as RouteIcon,
    Save,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { cn, formatNumber } from '@/lib/format';

interface RutaRow {
    id: number;
    origen: string;
    origen_ciudad: string;
    destino: string;
    destino_ciudad: string;
    via: string;
    es_directa: boolean;
    ruta_completa: string;
    sort_order: number;
    excluded_occupancy: boolean;
    vuelos_count: number;
    tarifas_count: number;
    cargas_count: number;
    itinerarios_count: number;
    transbordos_count: number;
    can_delete: boolean;
}

interface IataOption {
    code: string;
    city: string;
    name: string;
    label: string;
}

interface RutasPageProps {
    rutas: RutaRow[];
    iataOptions: IataOption[];
    kpis: {
        total: number;
        directas: number;
        con_escala: number;
        con_tarifas: number;
        sin_tarifas: number;
        excluidas_ocupacion: number;
    };
    canEdit: boolean;
    errors?: Record<string, string>;
}

export default function ConfiguracionRutas({ rutas, iataOptions, kpis, canEdit, errors = {} }: RutasPageProps) {
    const [tipoTab, setTipoTab] = useState<'all' | 'directo' | 'escala'>('all');
    const [filterOrigen, setFilterOrigen] = useState('');
    const [filterDestino, setFilterDestino] = useState('');
    const [search, setSearch] = useState('');

    // Reorder mode
    const [reorderMode, setReorderMode] = useState(false);
    const [orderedIds, setOrderedIds] = useState<number[]>([]);
    const [savingOrder, setSavingOrder] = useState(false);

    // Create / Edit modal
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<RutaRow | null>(null);
    const [origen, setOrigen] = useState('');
    const [destino, setDestino] = useState('');
    const [tipoRuta, setTipoRuta] = useState<'directo' | 'escala'>('directo');
    const [via, setVia] = useState('DIRECTO');
    const [sortOrder, setSortOrder] = useState<string>('');
    const [submitting, setSubmitting] = useState(false);

    // Delete modal
    const [deleting, setDeleting] = useState<RutaRow | null>(null);

    const origenList = useMemo(() => {
        const set = new Set(rutas.map((r) => r.origen));
        return iataOptions.filter((o) => set.has(o.code));
    }, [rutas, iataOptions]);

    const destinoList = useMemo(() => {
        const set = new Set(rutas.map((r) => r.destino));
        return iataOptions.filter((o) => set.has(o.code));
    }, [rutas, iataOptions]);

    const filteredRutas = useMemo(() => {
        if (reorderMode) {
            const byId = new Map(rutas.map((r) => [r.id, r]));
            return orderedIds.map((id) => byId.get(id)).filter((r): r is RutaRow => Boolean(r));
        }
        const q = search.trim().toLowerCase();
        return rutas.filter((r) => {
            if (tipoTab === 'directo' && !r.es_directa) return false;
            if (tipoTab === 'escala' && r.es_directa) return false;
            if (filterOrigen && r.origen !== filterOrigen) return false;
            if (filterDestino && r.destino !== filterDestino) return false;
            if (q) {
                const hay = `${r.origen} ${r.origen_ciudad} ${r.destino} ${r.destino_ciudad} ${r.via} ${r.ruta_completa}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }, [rutas, reorderMode, orderedIds, tipoTab, filterOrigen, filterDestino, search]);

    const openCreate = () => {
        setEditing(null);
        setOrigen(iataOptions[0]?.code ?? '');
        setDestino(iataOptions[1]?.code ?? '');
        setTipoRuta('directo');
        setVia('DIRECTO');
        setSortOrder('');
        setModalOpen(true);
    };

    const openEdit = (r: RutaRow) => {
        setEditing(r);
        setOrigen(r.origen);
        setDestino(r.destino);
        setTipoRuta(r.es_directa ? 'directo' : 'escala');
        setVia(r.es_directa ? 'DIRECTO' : r.via);
        setSortOrder(String(r.sort_order));
        setModalOpen(true);
    };

    const currentStops = useMemo(() => {
        if (tipoRuta !== 'escala') return [];
        return via
            .split('-')
            .map((s) => s.trim().toUpperCase())
            .filter((s) => s !== '' && s !== 'DIRECTO');
    }, [tipoRuta, via]);

    const toggleStop = (code: string) => {
        if (currentStops.includes(code)) {
            const next = currentStops.filter((c) => c !== code);
            setVia(next.join('-'));
        } else {
            setVia([...currentStops, code].join('-'));
        }
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        const payload = {
            origen: origen.trim().toUpperCase(),
            destino: destino.trim().toUpperCase(),
            tipo_ruta: tipoRuta,
            via: tipoRuta === 'directo' ? 'DIRECTO' : via.trim().toUpperCase(),
            sort_order: sortOrder !== '' ? Number(sortOrder) : null,
        };

        const opts = {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                setEditing(null);
            },
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(`/app/configuracion/rutas/${editing.id}`, payload, opts);
        } else {
            router.post('/app/configuracion/rutas', payload, opts);
        }
    };

    const startReorder = () => {
        setTipoTab('all');
        setFilterOrigen('');
        setFilterDestino('');
        setSearch('');
        setOrderedIds(rutas.map((r) => r.id));
        setReorderMode(true);
    };

    const moveRow = (idx: number, delta: number) => {
        const target = idx + delta;
        if (target < 0 || target >= orderedIds.length) return;
        const copy = [...orderedIds];
        const [item] = copy.splice(idx, 1);
        copy.splice(target, 0, item);
        setOrderedIds(copy);
    };

    const saveOrder = () => {
        setSavingOrder(true);
        router.post(
            '/app/configuracion/rutas/orden',
            { ids: orderedIds },
            {
                preserveScroll: true,
                onSuccess: () => setReorderMode(false),
                onFinish: () => setSavingOrder(false),
            },
        );
    };

    const confirmDelete = () => {
        if (!deleting) return;
        router.delete(`/app/configuracion/rutas/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleting(null),
        });
    };

    const previewLabel = useMemo(() => {
        const o = origen.trim().toUpperCase() || '---';
        const d = destino.trim().toUpperCase() || '---';
        const v = tipoRuta === 'directo' ? 'DIRECTO' : via.trim().toUpperCase() || 'VÍA';
        return `${o}-${v}-${d}`;
    }, [origen, destino, tipoRuta, via]);

    return (
        <AppLayout
            title="Configuración Comercial · Rutas"
            subtitle="Catálogo maestro de tramos directos y conexiones comerciales (vía) con resguardo referencial"
        >
            <Head title="Rutas Comerciales" />

            {/* Sub-Nav Configuración Comercial */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/configuracion/rutas"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <RouteIcon className="h-3.5 w-3.5" />
                        Rutas ({kpis.total})
                    </Link>
                    <Link
                        href="/app/configuracion/matriz-tarifaria"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <FileSpreadsheet className="h-3.5 w-3.5" />
                        Matriz Tarifaria y Catálogos
                    </Link>
                </div>

                {canEdit && (
                    <div className="flex flex-wrap items-center gap-2">
                        {reorderMode ? (
                            <>
                                <button
                                    type="button"
                                    onClick={() => setReorderMode(false)}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Cancelar
                                </button>
                                <button
                                    type="button"
                                    disabled={savingOrder}
                                    onClick={saveOrder}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50"
                                >
                                    <Save className="h-3.5 w-3.5" />
                                    {savingOrder ? 'Guardando...' : 'Guardar Orden'}
                                </button>
                            </>
                        ) : (
                            <>
                                <button
                                    type="button"
                                    onClick={startReorder}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    <ArrowUpDown className="h-3.5 w-3.5" />
                                    Reordenar
                                </button>
                                <button
                                    type="button"
                                    onClick={openCreate}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-700"
                                >
                                    <Plus className="h-3.5 w-3.5" />
                                    Nueva Ruta
                                </button>
                            </>
                        )}
                    </div>
                )}
            </div>

            {/* KPIs */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Total Rutas"
                    value={formatNumber(kpis.total)}
                    subtext={`${kpis.directas} directas · ${kpis.con_escala} con escala`}
                    tone="sky"
                    icon={<RouteIcon className="h-4 w-4" />}
                />
                <KpiCard
                    label="Tramos Directos"
                    value={formatNumber(kpis.directas)}
                    subtext="Operación física punto a punto"
                    tone="emerald"
                    icon={<Plane className="h-4 w-4" />}
                />
                <KpiCard
                    label="Rutas con Escala (Vía)"
                    value={formatNumber(kpis.con_escala)}
                    subtext="Conexiones y transbordos comerciales"
                    tone="amber"
                    icon={<GitBranch className="h-4 w-4" />}
                />
                <KpiCard
                    label="Cobertura Tarifaria"
                    value={`${kpis.con_tarifas} / ${kpis.total}`}
                    subtext={`${kpis.sin_tarifas} sin tarifas · ${kpis.excluidas_ocupacion} excl. ocupación`}
                    tone="indigo"
                    icon={<Layers className="h-4 w-4" />}
                />
            </section>

            {/* Reorder Banner */}
            {reorderMode && (
                <div className="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    <span>
                        Modo reordenamiento activo: usa las flechas ↑ / ↓ para ajustar el orden (`sort_order`) de visualización en reportes y selectores, luego presiona «Guardar Orden».
                    </span>
                </div>
            )}

            {/* Filter Card */}
            {!reorderMode && (
                <Card className="mb-6 p-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                            {(
                                [
                                    { key: 'all', label: 'Todas', count: kpis.total },
                                    { key: 'directo', label: 'Directas', count: kpis.directas },
                                    { key: 'escala', label: 'Con Escala', count: kpis.con_escala },
                                ] as const
                            ).map((t) => (
                                <button
                                    key={t.key}
                                    type="button"
                                    onClick={() => setTipoTab(t.key)}
                                    className={cn(
                                        'rounded-lg px-3 py-1.5 text-xs font-bold transition-all',
                                        tipoTab === t.key
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white',
                                    )}
                                >
                                    {t.label}{' '}
                                    <span className="ml-1 text-[11px] opacity-70 tabular-nums">{t.count}</span>
                                </button>
                            ))}
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <select
                                value={filterOrigen}
                                onChange={(e) => setFilterOrigen(e.target.value)}
                                className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value="">Origen: Todos</option>
                                {origenList.map((o) => (
                                    <option key={o.code} value={o.code}>
                                        {o.code} · {o.city}
                                    </option>
                                ))}
                            </select>

                            <select
                                value={filterDestino}
                                onChange={(e) => setFilterDestino(e.target.value)}
                                className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value="">Destino: Todos</option>
                                {destinoList.map((o) => (
                                    <option key={o.code} value={o.code}>
                                        {o.code} · {o.city}
                                    </option>
                                ))}
                            </select>

                            <div className="relative min-w-[200px]">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Buscar ruta, ciudad o vía..."
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            {(tipoTab !== 'all' || filterOrigen || filterDestino || search) && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setTipoTab('all');
                                        setFilterOrigen('');
                                        setFilterDestino('');
                                        setSearch('');
                                    }}
                                    className="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                >
                                    Limpiar
                                </button>
                            )}
                        </div>
                    </div>
                </Card>
            )}

            {/* Table */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Listado de Rutas Registradas"
                    subtitle={`Mostrando ${filteredRutas.length} de ${rutas.length} rutas · Las rutas con registros históricos están protegidas contra eliminación`}
                    icon={<RouteIcon className="h-4 w-4" />}
                />
                <div className="overflow-x-auto">
                    <table className="w-max min-w-full border-collapse text-left text-xs">
                        <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th className="whitespace-nowrap px-4 py-3 text-center">Orden</th>
                                <th className="whitespace-nowrap px-3 py-3">Origen</th>
                                <th className="whitespace-nowrap px-3 py-3">Destino</th>
                                <th className="whitespace-nowrap px-3 py-3">Modalidad</th>
                                <th className="whitespace-nowrap px-3 py-3">Ruta Completa</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Vuelos</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Tarifas</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Carga / Transb.</th>
                                {canEdit && <th className="whitespace-nowrap px-4 py-3 text-right">Acciones</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800/80">
                            {filteredRutas.length === 0 ? (
                                <tr>
                                    <td colSpan={canEdit ? 9 : 8} className="px-4 py-10 text-center text-slate-500">
                                        No se encontraron rutas con los filtros aplicados.
                                    </td>
                                </tr>
                            ) : (
                                filteredRutas.map((r, idx) => (
                                    <tr
                                        key={r.id}
                                        className="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-800/40"
                                    >
                                        <td className="whitespace-nowrap px-4 py-2.5 text-center font-mono text-[11px] font-bold text-slate-500 tabular-nums">
                                            {reorderMode ? (
                                                <div className="inline-flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        disabled={idx === 0}
                                                        onClick={() => moveRow(idx, -1)}
                                                        className="rounded-lg border border-slate-200 p-1 hover:bg-slate-100 disabled:opacity-30 dark:border-slate-700 dark:hover:bg-slate-800"
                                                    >
                                                        <ArrowUp className="h-3 w-3" />
                                                    </button>
                                                    <span className="w-6 text-center">{idx + 1}</span>
                                                    <button
                                                        type="button"
                                                        disabled={idx === filteredRutas.length - 1}
                                                        onClick={() => moveRow(idx, 1)}
                                                        className="rounded-lg border border-slate-200 p-1 hover:bg-slate-100 disabled:opacity-30 dark:border-slate-700 dark:hover:bg-slate-800"
                                                    >
                                                        <ArrowDown className="h-3 w-3" />
                                                    </button>
                                                </div>
                                            ) : (
                                                r.sort_order
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            <span className="inline-flex items-center rounded-lg bg-sky-50 px-2 py-0.5 font-extrabold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                                                {r.origen}
                                            </span>
                                            <span className="ml-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                                {r.origen_ciudad}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            <span className="inline-flex items-center rounded-lg bg-indigo-50 px-2 py-0.5 font-extrabold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                {r.destino}
                                            </span>
                                            <span className="ml-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                                {r.destino_ciudad}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            {r.es_directa ? (
                                                <span className="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                    Directo
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                                                    Vía {r.via}
                                                </span>
                                            )}
                                            {r.excluded_occupancy && (
                                                <span
                                                    title="Excluida del cálculo global de Factor Ocupacional"
                                                    className="ml-1.5 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                                >
                                                    Excl. Ocup.
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-mono text-xs font-bold text-slate-800 dark:text-slate-100">
                                            {r.ruta_completa}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums text-slate-700 dark:text-slate-300">
                                            {formatNumber(r.vuelos_count)}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">
                                            <span
                                                className={cn(
                                                    'inline-flex rounded-md px-2 py-0.5 text-[11px] font-bold',
                                                    r.tarifas_count > 0
                                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                        : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                                )}
                                            >
                                                {r.tarifas_count}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right text-[11px] text-slate-500 tabular-nums dark:text-slate-400">
                                            {r.cargas_count} cg · {r.transbordos_count} tr · {r.itinerarios_count} it
                                        </td>
                                        {canEdit && (
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(r)}
                                                        title="Editar ruta"
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/50 dark:hover:text-sky-400"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        disabled={!r.can_delete}
                                                        onClick={() => setDeleting(r)}
                                                        title={
                                                            r.can_delete
                                                                ? 'Eliminar ruta'
                                                                : 'No eliminable: tiene vuelos, tarifas, carga, itinerarios o transbordos asociados'
                                                        }
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30 dark:hover:bg-rose-950/50 dark:hover:text-rose-400"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </td>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>

            {/* Create / Edit Modal */}
            {modalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    {editing ? `Editar Ruta · ${editing.ruta_completa}` : 'Nueva Ruta Comercial'}
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    Define origen, destino y modalidad (directo o con escalas intermedias).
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

                        <form onSubmit={handleSubmit} className="space-y-4 p-5">
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                        Origen (IATA) *
                                    </label>
                                    <select
                                        required
                                        value={origen}
                                        onChange={(e) => setOrigen(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="">Seleccionar...</option>
                                        {iataOptions.map((o) => (
                                            <option key={o.code} value={o.code}>
                                                {o.label}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.origen && <p className="mt-1 text-[11px] text-rose-600">{errors.origen}</p>}
                                </div>

                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                        Destino (IATA) *
                                    </label>
                                    <select
                                        required
                                        value={destino}
                                        onChange={(e) => setDestino(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="">Seleccionar...</option>
                                        {iataOptions.map((o) => (
                                            <option key={o.code} value={o.code} disabled={o.code === origen}>
                                                {o.label}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.destino && <p className="mt-1 text-[11px] text-rose-600">{errors.destino}</p>}
                                </div>
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Tipo de Ruta *
                                </label>
                                <div className="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setTipoRuta('directo');
                                            setVia('DIRECTO');
                                        }}
                                        className={cn(
                                            'rounded-xl border px-3 py-2.5 text-left text-xs font-bold transition-all',
                                            tipoRuta === 'directo'
                                                ? 'border-emerald-500 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300',
                                        )}
                                    >
                                        <div>Directo</div>
                                        <div className="mt-0.5 text-[10px] font-medium opacity-75">Tramo físico sin escalas</div>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setTipoRuta('escala');
                                            if (via === 'DIRECTO') setVia('');
                                        }}
                                        className={cn(
                                            'rounded-xl border px-3 py-2.5 text-left text-xs font-bold transition-all',
                                            tipoRuta === 'escala'
                                                ? 'border-amber-500 bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
                                                : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300',
                                        )}
                                    >
                                        <div>Con Escala / Vía</div>
                                        <div className="mt-0.5 text-[10px] font-medium opacity-75">Conexión comercial intermedia</div>
                                    </button>
                                </div>
                            </div>

                            {tipoRuta === 'escala' && (
                                <div className="rounded-xl border border-amber-200/80 bg-amber-50/50 p-3 dark:border-amber-900/60 dark:bg-amber-950/20">
                                    <div className="mb-2 text-[11px] font-bold uppercase text-amber-800 dark:text-amber-300">
                                        Selecciona escalas en orden (clic para agregar / quitar)
                                    </div>
                                    <div className="flex flex-wrap gap-1.5">
                                        {iataOptions
                                            .filter((o) => o.code !== origen && o.code !== destino)
                                            .map((o) => {
                                                const active = currentStops.includes(o.code);
                                                return (
                                                    <button
                                                        key={o.code}
                                                        type="button"
                                                        onClick={() => toggleStop(o.code)}
                                                        className={cn(
                                                            'inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[11px] font-bold transition-colors',
                                                            active
                                                                ? 'border-amber-600 bg-amber-600 text-white'
                                                                : 'border-slate-200 bg-white text-slate-700 hover:border-amber-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                                        )}
                                                    >
                                                        {active && <Check className="h-3 w-3" />}
                                                        {o.code}
                                                    </button>
                                                );
                                            })}
                                    </div>
                                    <div className="mt-3">
                                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400">
                                            Vía (valor guardado, ej. LPB o VVI-TDD) *
                                        </label>
                                        <input
                                            type="text"
                                            required
                                            value={via}
                                            onChange={(e) => setVia(e.target.value.toUpperCase())}
                                            placeholder="VVI-TDD"
                                            className="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 font-mono text-xs font-bold uppercase dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                        />
                                    </div>
                                </div>
                            )}

                            {errors.via && <p className="text-xs font-semibold text-rose-600">{errors.via}</p>}

                            <div className="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                                <div>
                                    <div className="text-[10px] font-bold uppercase text-slate-400">Vista previa</div>
                                    <div className="font-mono text-sm font-extrabold text-sky-700 dark:text-sky-300">
                                        {previewLabel}
                                    </div>
                                </div>
                                <div className="w-28">
                                    <label className="mb-0.5 block text-[10px] font-bold uppercase text-slate-400">
                                        Orden (opcional)
                                    </label>
                                    <input
                                        type="number"
                                        min={0}
                                        value={sortOrder}
                                        onChange={(e) => setSortOrder(e.target.value)}
                                        placeholder="Auto"
                                        className="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold tabular-nums dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div className="flex items-center justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setModalOpen(false)}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={submitting}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-700 disabled:opacity-50"
                                >
                                    <Save className="h-3.5 w-3.5" />
                                    {submitting ? 'Guardando...' : editing ? 'Guardar Cambios' : 'Crear Ruta'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Confirmation Modal */}
            {deleting && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-start gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                                <AlertTriangle className="h-5 w-5" />
                            </div>
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Eliminar ruta {deleting.ruta_completa}
                                </h3>
                                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    Esta ruta no tiene vuelos, tarifas ni registros asociados. ¿Confirmas su eliminación definitiva?
                                </p>
                            </div>
                        </div>
                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setDeleting(null)}
                                className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                onClick={confirmDelete}
                                className="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700"
                            >
                                Eliminar Ruta
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
