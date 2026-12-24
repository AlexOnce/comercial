import { useMemo, useState, type FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    FileSpreadsheet,
    Layers,
    Pencil,
    Plus,
    Route as RouteIcon,
    Save,
    Search,
    Tag,
    Trash2,
    Users,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { cn, formatNumber } from '@/lib/format';

interface RutaItem {
    id: number;
    origen: string;
    destino: string;
    via: string;
    es_directa: boolean;
    ruta_completa: string;
}

interface IataFilterOpt {
    code: string;
    label: string;
}

interface TipoCol {
    codigo: string;
    tipo_id: number;
    tipo_ids: number[];
    descripcion: string;
}

interface ClaseCol {
    id: number;
    letra: string;
    nombre_militar: string;
    tipos: TipoCol[];
}

interface GrupoMatrix {
    id: number;
    nombre: string;
    sort: number;
    clases: ClaseCol[];
}

interface GrupoCatalogRow {
    id: number;
    nombre: string;
    sort: number;
    clases_count: number;
    can_delete: boolean;
}

interface ClaseCatalogRow {
    id: number;
    grupo_tarifario_id: number;
    grupo_nombre: string;
    letra: string;
    nombre_militar: string;
    tipo_ids: number[];
    tipos_codigos: string[];
    tarifas_count: number;
    detalles_count: number;
    can_delete: boolean;
}

interface TipoCatalogRow {
    id: number;
    codigo: string;
    descripcion: string;
    clases_count: number;
    tarifas_count: number;
    detalles_count: number;
    can_delete: boolean;
}

interface MatrizPageProps {
    initialTab: 'matriz' | 'grupos' | 'clases' | 'tipos';
    rutas: RutaItem[];
    origenOptions: IataFilterOpt[];
    destinoOptions: IataFilterOpt[];
    gruposMatrix: GrupoMatrix[];
    tarifasMap: Record<string, number>;
    gruposCatalog: GrupoCatalogRow[];
    clasesCatalog: ClaseCatalogRow[];
    tiposCatalog: TipoCatalogRow[];
    kpis: {
        total_rutas: number;
        total_directas: number;
        total_con_escala: number;
        total_tarifas: number;
        total_grupos: number;
        total_clases: number;
        total_tipos: number;
    };
    canEdit: boolean;
    errors?: Record<string, string>;
}

interface CellModalTarget {
    ruta: RutaItem;
    grupoNombre: string;
    claseId: number;
    claseLetra: string;
    tipoId: number;
    tipoCodigo: string;
    tipoDescripcion: string;
    currentPrice: number | null;
}

function getGroupHeaderTone(nombre: string): string {
    const n = nombre.toLowerCase();
    if (n.includes('gold')) return 'bg-blue-950 text-amber-100';
    if (n.includes('silver')) return 'bg-slate-800 text-slate-100';
    if (n.includes('copper')) return 'bg-indigo-950 text-orange-200';
    if (n.includes('desc')) return 'bg-emerald-950 text-emerald-100';
    if (n.includes('especial')) return 'bg-violet-950 text-violet-100';
    return 'bg-orange-950 text-orange-100';
}

export default function ConfiguracionMatrizTarifaria({
    initialTab,
    rutas,
    origenOptions,
    destinoOptions,
    gruposMatrix,
    tarifasMap,
    gruposCatalog,
    clasesCatalog,
    tiposCatalog,
    kpis,
    canEdit,
    errors = {},
}: MatrizPageProps) {
    const [activeTab, setActiveTab] = useState<'matriz' | 'grupos' | 'clases' | 'tipos'>(initialTab);

    // Matrix filters
    const [filterTipoRuta, setFilterTipoRuta] = useState<'all' | 'directo' | 'escala'>('all');
    const [filterOrigen, setFilterOrigen] = useState('');
    const [filterDestino, setFilterDestino] = useState('');
    const [filterGrupo, setFilterGrupo] = useState('');
    const [searchRuta, setSearchRuta] = useState('');

    // Cell Edit Modal
    const [cellTarget, setCellTarget] = useState<CellModalTarget | null>(null);
    const [cellPrice, setCellPrice] = useState('');
    const [savingCell, setSavingCell] = useState(false);

    // Grupo CRUD Modal
    const [grupoModal, setGrupoModal] = useState<GrupoCatalogRow | 'new' | null>(null);
    const [grupoNombre, setGrupoNombre] = useState('');
    const [grupoSort, setGrupoSort] = useState('0');
    const [savingCatalog, setSavingCatalog] = useState(false);

    // Clase CRUD Modal
    const [claseModal, setClaseModal] = useState<ClaseCatalogRow | 'new' | null>(null);
    const [claseGrupoId, setClaseGrupoId] = useState('');
    const [claseLetra, setClaseLetra] = useState('');
    const [claseNombre, setClaseNombre] = useState('');
    const [claseTipoIds, setClaseTipoIds] = useState<number[]>([]);
    const [filterClasesGrupo, setFilterClasesGrupo] = useState('');

    // Tipo CRUD Modal
    const [tipoModal, setTipoModal] = useState<TipoCatalogRow | 'new' | null>(null);
    const [tipoCodigo, setTipoCodigo] = useState('');
    const [tipoDescripcion, setTipoDescripcion] = useState('');

    // Delete confirm for catalogs
    const [deleteTarget, setDeleteTarget] = useState<{ kind: 'grupo' | 'clase' | 'tipo'; id: number; label: string } | null>(
        null,
    );

    const visibleGrupos = useMemo(() => {
        if (!filterGrupo) return gruposMatrix;
        return gruposMatrix.filter((g) => String(g.id) === filterGrupo);
    }, [gruposMatrix, filterGrupo]);

    const filteredRutas = useMemo(() => {
        const q = searchRuta.trim().toLowerCase();
        return rutas.filter((r) => {
            if (filterTipoRuta === 'directo' && !r.es_directa) return false;
            if (filterTipoRuta === 'escala' && r.es_directa) return false;
            if (filterOrigen && r.origen !== filterOrigen) return false;
            if (filterDestino && r.destino !== filterDestino) return false;
            if (q && !`${r.origen} ${r.destino} ${r.via} ${r.ruta_completa}`.toLowerCase().includes(q)) return false;
            return true;
        });
    }, [rutas, filterTipoRuta, filterOrigen, filterDestino, searchRuta]);

    const filteredClases = useMemo(() => {
        if (!filterClasesGrupo) return clasesCatalog;
        return clasesCatalog.filter((c) => String(c.grupo_tarifario_id) === filterClasesGrupo);
    }, [clasesCatalog, filterClasesGrupo]);

    const hasMatrixFilters =
        filterTipoRuta !== 'all' || filterOrigen !== '' || filterDestino !== '' || filterGrupo !== '' || searchRuta !== '';

    const openCellModal = (
        ruta: RutaItem,
        grupoNombre: string,
        clase: ClaseCol,
        tipo: TipoCol,
        currentPrice: number | null,
        resolvedTipoId: number,
    ) => {
        if (!canEdit) return;
        setCellTarget({
            ruta,
            grupoNombre,
            claseId: clase.id,
            claseLetra: clase.letra,
            tipoId: resolvedTipoId,
            tipoCodigo: tipo.codigo,
            tipoDescripcion: tipo.descripcion,
            currentPrice,
        });
        setCellPrice(currentPrice !== null ? String(currentPrice) : '');
    };

    const submitCell = (e: FormEvent, clearPrice = false) => {
        e.preventDefault();
        if (!cellTarget) return;
        setSavingCell(true);
        router.post(
            '/app/configuracion/tarifas/celda',
            {
                ruta_id: cellTarget.ruta.id,
                clase_tarifaria_id: cellTarget.claseId,
                tipo_pasajero_id: cellTarget.tipoId,
                precio_boleto: clearPrice || cellPrice.trim() === '' ? null : Number(cellPrice),
            },
            {
                preserveScroll: true,
                onSuccess: () => setCellTarget(null),
                onFinish: () => setSavingCell(false),
            },
        );
    };

    // --- Grupo handlers ---
    const openGrupoModal = (g: GrupoCatalogRow | 'new') => {
        setGrupoModal(g);
        if (g === 'new') {
            setGrupoNombre('');
            setGrupoSort(String((gruposCatalog.at(-1)?.sort ?? 0) + 1));
        } else {
            setGrupoNombre(g.nombre);
            setGrupoSort(String(g.sort));
        }
    };

    const submitGrupo = (e: FormEvent) => {
        e.preventDefault();
        setSavingCatalog(true);
        const payload = { nombre: grupoNombre.trim(), sort: Number(grupoSort) || 0 };
        const opts = {
            preserveScroll: true,
            onSuccess: () => setGrupoModal(null),
            onFinish: () => setSavingCatalog(false),
        };
        if (grupoModal && grupoModal !== 'new') {
            router.put(`/app/configuracion/grupos/${grupoModal.id}`, payload, opts);
        } else {
            router.post('/app/configuracion/grupos', payload, opts);
        }
    };

    // --- Clase handlers ---
    const openClaseModal = (c: ClaseCatalogRow | 'new') => {
        setClaseModal(c);
        if (c === 'new') {
            setClaseGrupoId(String(gruposCatalog[0]?.id ?? ''));
            setClaseLetra('');
            setClaseNombre('');
            setClaseTipoIds(tiposCatalog.slice(0, 2).map((t) => t.id));
        } else {
            setClaseGrupoId(String(c.grupo_tarifario_id));
            setClaseLetra(c.letra);
            setClaseNombre(c.nombre_militar);
            setClaseTipoIds([...c.tipo_ids]);
        }
    };

    const toggleClaseTipo = (id: number) => {
        setClaseTipoIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
    };

    const submitClase = (e: FormEvent) => {
        e.preventDefault();
        setSavingCatalog(true);
        const payload = {
            grupo_tarifario_id: Number(claseGrupoId),
            letra: claseLetra.trim().toUpperCase(),
            nombre_militar: claseNombre.trim(),
            tipo_ids: claseTipoIds,
        };
        const opts = {
            preserveScroll: true,
            onSuccess: () => setClaseModal(null),
            onFinish: () => setSavingCatalog(false),
        };
        if (claseModal && claseModal !== 'new') {
            router.put(`/app/configuracion/clases/${claseModal.id}`, payload, opts);
        } else {
            router.post('/app/configuracion/clases', payload, opts);
        }
    };

    // --- Tipo handlers ---
    const openTipoModal = (t: TipoCatalogRow | 'new') => {
        setTipoModal(t);
        if (t === 'new') {
            setTipoCodigo('');
            setTipoDescripcion('');
        } else {
            setTipoCodigo(t.codigo);
            setTipoDescripcion(t.descripcion);
        }
    };

    const submitTipo = (e: FormEvent) => {
        e.preventDefault();
        setSavingCatalog(true);
        const payload = {
            codigo: tipoCodigo.trim().toUpperCase(),
            descripcion: tipoDescripcion.trim(),
        };
        const opts = {
            preserveScroll: true,
            onSuccess: () => setTipoModal(null),
            onFinish: () => setSavingCatalog(false),
        };
        if (tipoModal && tipoModal !== 'new') {
            router.put(`/app/configuracion/tipos/${tipoModal.id}`, payload, opts);
        } else {
            router.post('/app/configuracion/tipos', payload, opts);
        }
    };

    const confirmCatalogDelete = () => {
        if (!deleteTarget) return;
        const urlMap = {
            grupo: `/app/configuracion/grupos/${deleteTarget.id}`,
            clase: `/app/configuracion/clases/${deleteTarget.id}`,
            tipo: `/app/configuracion/tipos/${deleteTarget.id}`,
        };
        router.delete(urlMap[deleteTarget.kind], {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    const parsedCellNum = cellPrice.trim() !== '' && !Number.isNaN(Number(cellPrice)) ? Number(cellPrice) : null;
    const isInfModal = cellTarget?.tipoCodigo.toUpperCase() === 'INF';

    return (
        <AppLayout
            title="Configuración Comercial · Matriz Tarifaria"
            subtitle="Estructura tarifaria EPTAM (tarifas netas sin DUA) y catálogos de grupos, clases y tipos de pasajero"
        >
            <Head title="Matriz Tarifaria" />

            {/* Sub-Nav Configuración Comercial + Tabs */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/configuracion/rutas"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <RouteIcon className="h-3.5 w-3.5" />
                        Rutas ({kpis.total_rutas})
                    </Link>
                    <Link
                        href="/app/configuracion/matriz-tarifaria"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <FileSpreadsheet className="h-3.5 w-3.5" />
                        Matriz Tarifaria y Catálogos
                    </Link>
                </div>

                {/* Inner 4-tab bar */}
                <div className="inline-flex flex-wrap rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    {(
                        [
                            { key: 'matriz', label: 'Matriz Tarifaria', count: kpis.total_tarifas, icon: FileSpreadsheet },
                            { key: 'grupos', label: 'Grupos', count: kpis.total_grupos, icon: Layers },
                            { key: 'clases', label: 'Clases', count: kpis.total_clases, icon: Tag },
                            { key: 'tipos', label: 'Tipos PAX', count: kpis.total_tipos, icon: Users },
                        ] as const
                    ).map((t) => {
                        const Icon = t.icon;
                        const active = activeTab === t.key;
                        return (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => setActiveTab(t.key)}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs transition-colors',
                                    active
                                        ? 'bg-slate-900 font-bold text-white shadow-xs dark:bg-sky-600'
                                        : 'font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                                )}
                            >
                                <Icon className="h-3.5 w-3.5" />
                                {t.label}
                                <span
                                    className={cn(
                                        'rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums',
                                        active
                                            ? 'bg-white/20 text-white'
                                            : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                    )}
                                >
                                    {formatNumber(t.count)}
                                </span>
                            </button>
                        );
                    })}
                </div>
            </div>

            {/* KPIs Strip */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Tarifas Activas"
                    value={formatNumber(kpis.total_tarifas)}
                    subtext="Precios netos sin DUA (Bs.)"
                    tone="emerald"
                    icon={<FileSpreadsheet className="h-4 w-4" />}
                />
                <KpiCard
                    label="Rutas Configuradas"
                    value={formatNumber(kpis.total_rutas)}
                    subtext={`${kpis.total_directas} directas · ${kpis.total_con_escala} con escala`}
                    tone="sky"
                    icon={<RouteIcon className="h-4 w-4" />}
                />
                <KpiCard
                    label="Grupos y Clases"
                    value={`${kpis.total_grupos} gr · ${kpis.total_clases} cl`}
                    subtext="Familias y letras tarifarias"
                    tone="indigo"
                    icon={<Tag className="h-4 w-4" />}
                />
                <KpiCard
                    label="Tipos de Pasajero"
                    value={formatNumber(kpis.total_tipos)}
                    subtext={canEdit ? 'Edición habilitada (con auditoría)' : 'Modo solo lectura'}
                    tone="amber"
                    icon={<Users className="h-4 w-4" />}
                />
            </section>

            {/* ============================================================== */}
            {/* TAB 1: MATRIZ TARIFARIA                                         */}
            {/* ============================================================== */}
            {activeTab === 'matriz' && (
                <Card className="overflow-hidden">
                    {/* Toolbar */}
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                        <div className="inline-flex rounded-xl bg-slate-200/80 p-0.5 dark:bg-slate-900">
                            {(
                                [
                                    { key: 'all', label: 'Todas', count: kpis.total_rutas },
                                    { key: 'directo', label: 'Directas', count: kpis.total_directas },
                                    { key: 'escala', label: 'Con Escala', count: kpis.total_con_escala },
                                ] as const
                            ).map((tab) => (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => setFilterTipoRuta(tab.key)}
                                    className={cn(
                                        'rounded-lg px-3 py-1.5 text-xs font-bold transition-all',
                                        filterTipoRuta === tab.key
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                            : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white',
                                    )}
                                >
                                    {tab.label} <span className="ml-0.5 opacity-70 tabular-nums">{tab.count}</span>
                                </button>
                            ))}
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <select
                                value={filterOrigen}
                                onChange={(e) => setFilterOrigen(e.target.value)}
                                className="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            >
                                <option value="">Origen: Todos</option>
                                {origenOptions.map((o) => (
                                    <option key={o.code} value={o.code}>
                                        {o.label}
                                    </option>
                                ))}
                            </select>

                            <select
                                value={filterDestino}
                                onChange={(e) => setFilterDestino(e.target.value)}
                                className="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            >
                                <option value="">Destino: Todos</option>
                                {destinoOptions.map((o) => (
                                    <option key={o.code} value={o.code}>
                                        {o.label}
                                    </option>
                                ))}
                            </select>

                            <select
                                value={filterGrupo}
                                onChange={(e) => setFilterGrupo(e.target.value)}
                                className="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            >
                                <option value="">Grupo: Todos</option>
                                {gruposMatrix.map((g) => (
                                    <option key={g.id} value={String(g.id)}>
                                        {g.nombre}
                                    </option>
                                ))}
                            </select>

                            <div className="relative w-44">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={searchRuta}
                                    onChange={(e) => setSearchRuta(e.target.value)}
                                    placeholder="Buscar ruta..."
                                    className="w-full rounded-xl border border-slate-200 bg-white py-1.5 pr-2.5 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                />
                            </div>

                            {hasMatrixFilters && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setFilterTipoRuta('all');
                                        setFilterOrigen('');
                                        setFilterDestino('');
                                        setFilterGrupo('');
                                        setSearchRuta('');
                                    }}
                                    className="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                                >
                                    Limpiar
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Subbar */}
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-white px-4 py-2 text-[11px] text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                        <span>
                            <strong className="text-slate-700 dark:text-slate-200">Tarifas netas sin DUA (Bs.)</strong> · Agrupadas por origen (directas primero, luego con escala). Los vuelos históricos mantienen su precio congelado.
                        </span>
                        <span className="font-semibold text-sky-700 dark:text-sky-400">
                            {canEdit
                                ? `Mostrando ${filteredRutas.length} rutas · Clic en cualquier celda para editar`
                                : `Mostrando ${filteredRutas.length} rutas · Solo lectura`}
                        </span>
                    </div>

                    {/* Sticky Matrix */}
                    {filteredRutas.length === 0 ? (
                        <div className="p-10 text-center text-xs text-slate-500">
                            No se encontraron rutas con los filtros seleccionados.
                        </div>
                    ) : (
                        <div className="relative max-h-[72vh] overflow-auto">
                            <table className="w-max min-w-full border-separate border-spacing-0 text-center text-xs">
                                <thead>
                                    {/* Header Row 1: Grupos */}
                                    <tr className="h-9">
                                        <th
                                            colSpan={3}
                                            className="sticky top-0 left-0 z-30 min-w-[228px] border-r-2 border-b border-slate-700 bg-slate-900 px-3 text-[11px] font-extrabold uppercase tracking-wider text-white dark:bg-slate-950"
                                        >
                                            Matriz sin DUAS
                                        </th>
                                        {visibleGrupos.map((grupo) => {
                                            const totalCols = grupo.clases.reduce(
                                                (acc, cl) => acc + Math.max(1, cl.tipos.length),
                                                0,
                                            );
                                            return (
                                                <th
                                                    key={grupo.id}
                                                    colSpan={Math.max(1, totalCols)}
                                                    className={cn(
                                                        'sticky top-0 z-20 whitespace-nowrap border-r border-b border-l-2 border-slate-600/60 px-3 text-[11px] font-extrabold uppercase tracking-wider',
                                                        getGroupHeaderTone(grupo.nombre),
                                                    )}
                                                >
                                                    {grupo.nombre}
                                                </th>
                                            );
                                        })}
                                    </tr>

                                    {/* Header Row 2: Clases */}
                                    <tr className="h-8">
                                        <th
                                            colSpan={3}
                                            className="sticky top-9 left-0 z-30 border-r-2 border-b border-slate-300 bg-slate-100 px-3 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                        >
                                            Ruta ({filteredRutas.length})
                                        </th>
                                        {visibleGrupos.map((grupo) =>
                                            grupo.clases.map((clase, cIdx) => (
                                                <th
                                                    key={clase.id}
                                                    colSpan={Math.max(1, clase.tipos.length)}
                                                    title={clase.nombre_militar || `Clase ${clase.letra}`}
                                                    className={cn(
                                                        'sticky top-9 z-20 whitespace-nowrap border-r border-b border-slate-200 bg-slate-50 px-2 text-xs font-extrabold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white',
                                                        cIdx === 0 && 'border-l-2 border-l-slate-400 dark:border-l-slate-600',
                                                    )}
                                                >
                                                    {clase.letra}
                                                </th>
                                            )),
                                        )}
                                    </tr>

                                    {/* Header Row 3: DE | A | VÍA | Tipos */}
                                    <tr className="h-7">
                                        <th className="sticky top-[68px] left-0 z-30 w-[56px] min-w-[56px] border-r border-b border-slate-200 bg-slate-100 px-2 text-[10px] font-extrabold uppercase text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                            DE
                                        </th>
                                        <th className="sticky top-[68px] left-[56px] z-30 w-[56px] min-w-[56px] border-r border-b border-slate-200 bg-slate-100 px-2 text-[10px] font-extrabold uppercase text-sky-700 dark:border-slate-700 dark:bg-slate-900 dark:text-sky-400">
                                            A
                                        </th>
                                        <th className="sticky top-[68px] left-[112px] z-30 w-[116px] min-w-[116px] border-r-2 border-b border-slate-300 bg-slate-100 px-2 text-[10px] font-extrabold uppercase text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                            VÍA
                                        </th>
                                        {visibleGrupos.map((grupo) =>
                                            grupo.clases.map((clase, cIdx) =>
                                                clase.tipos.length > 0 ? (
                                                    clase.tipos.map((tipo, tIdx) => (
                                                        <th
                                                            key={`${clase.id}-${tipo.codigo}`}
                                                            title={tipo.descripcion}
                                                            className={cn(
                                                                'sticky top-[68px] z-20 min-w-[58px] whitespace-nowrap border-r border-b border-slate-200 bg-slate-100 px-2 text-[10px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400',
                                                                cIdx === 0 &&
                                                                    tIdx === 0 &&
                                                                    'border-l-2 border-l-slate-400 dark:border-l-slate-600',
                                                            )}
                                                        >
                                                            {tipo.codigo}
                                                        </th>
                                                    ))
                                                ) : (
                                                    <th
                                                        key={`${clase.id}-empty`}
                                                        className={cn(
                                                            'sticky top-[68px] z-20 min-w-[52px] border-r border-b border-slate-200 bg-slate-100 px-2 text-[10px] text-slate-400 dark:border-slate-700 dark:bg-slate-900',
                                                            cIdx === 0 && 'border-l-2 border-l-slate-400 dark:border-l-slate-600',
                                                        )}
                                                    >
                                                        —
                                                    </th>
                                                ),
                                            ),
                                        )}
                                    </tr>
                                </thead>

                                <tbody>
                                    {filteredRutas.map((ruta, rIdx) => {
                                        const isNewOrigin = rIdx > 0 && filteredRutas[rIdx - 1].origen !== ruta.origen;
                                        const topBorder = isNewOrigin
                                            ? 'border-t-2 border-t-slate-300 dark:border-t-slate-700'
                                            : '';
                                        const viaTxt = ruta.es_directa ? 'Directo' : `Vía ${ruta.via}`;

                                        return (
                                            <tr
                                                key={ruta.id}
                                                className="group transition-colors hover:bg-sky-50/40 dark:hover:bg-slate-800/60"
                                            >
                                                <td
                                                    className={cn(
                                                        'sticky left-0 z-10 w-[56px] min-w-[56px] whitespace-nowrap border-r border-b border-slate-200 bg-slate-50 px-2 py-1.5 text-xs font-extrabold text-slate-700 group-hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:group-hover:bg-slate-800',
                                                        topBorder,
                                                    )}
                                                >
                                                    {ruta.origen}
                                                </td>
                                                <td
                                                    className={cn(
                                                        'sticky left-[56px] z-10 w-[56px] min-w-[56px] whitespace-nowrap border-r border-b border-slate-200 bg-white px-2 py-1.5 text-xs font-extrabold text-sky-700 group-hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-sky-400 dark:group-hover:bg-slate-800',
                                                        topBorder,
                                                    )}
                                                >
                                                    {ruta.destino}
                                                </td>
                                                <td
                                                    className={cn(
                                                        'sticky left-[112px] z-10 w-[116px] min-w-[116px] whitespace-nowrap border-r-2 border-b border-slate-300 bg-white px-2 py-1.5 group-hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:group-hover:bg-slate-800',
                                                        topBorder,
                                                    )}
                                                >
                                                    {ruta.es_directa ? (
                                                        <span className="inline-block rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                            Directo
                                                        </span>
                                                    ) : (
                                                        <span className="inline-block rounded-md bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                                                            Vía {ruta.via}
                                                        </span>
                                                    )}
                                                </td>

                                                {visibleGrupos.map((grupo) =>
                                                    grupo.clases.map((clase, cIdx) =>
                                                        clase.tipos.length > 0 ? (
                                                            clase.tipos.map((tipo, tIdx) => {
                                                                let price: number | null = null;
                                                                let resolvedTipoId = tipo.tipo_id;
                                                                for (const tid of tipo.tipo_ids) {
                                                                    const k = `${ruta.id}-${clase.id}-${tid}`;
                                                                    if (tarifasMap[k] !== undefined) {
                                                                        price = tarifasMap[k];
                                                                        resolvedTipoId = tid;
                                                                        break;
                                                                    }
                                                                }
                                                                const isGroupStart = cIdx === 0 && tIdx === 0;
                                                                const tooltip = `${ruta.origen} → ${ruta.destino} (${viaTxt}) · Clase ${clase.letra} · ${tipo.codigo}${
                                                                    price !== null ? `: Bs. ${formatNumber(price)}` : ' (Sin tarifa)'
                                                                }`;

                                                                return (
                                                                    <td
                                                                        key={`${ruta.id}-${clase.id}-${tipo.codigo}`}
                                                                        title={tooltip}
                                                                        onClick={() =>
                                                                            openCellModal(
                                                                                ruta,
                                                                                grupo.nombre,
                                                                                clase,
                                                                                tipo,
                                                                                price,
                                                                                resolvedTipoId,
                                                                            )
                                                                        }
                                                                        className={cn(
                                                                            'min-w-[58px] whitespace-nowrap border-r border-b border-slate-200 px-2 py-1.5 font-mono text-xs tabular-nums transition-colors dark:border-slate-800',
                                                                            topBorder,
                                                                            isGroupStart &&
                                                                                'border-l-2 border-l-slate-300 dark:border-l-slate-700',
                                                                            price !== null
                                                                                ? 'bg-white font-semibold text-slate-900 dark:bg-slate-900/90 dark:text-slate-100'
                                                                                : 'bg-slate-50/40 text-slate-300 dark:bg-slate-950/30 dark:text-slate-700',
                                                                            canEdit &&
                                                                                'cursor-pointer hover:bg-sky-50 hover:text-sky-700 hover:shadow-[inset_0_0_0_1.5px_#0284c7] dark:hover:bg-sky-950/60 dark:hover:text-sky-300',
                                                                        )}
                                                                    >
                                                                        {price !== null ? formatNumber(price) : '—'}
                                                                    </td>
                                                                );
                                                            })
                                                        ) : (
                                                            <td
                                                                key={`${ruta.id}-${clase.id}-none`}
                                                                className={cn(
                                                                    'min-w-[52px] border-r border-b border-slate-200 bg-slate-50/40 px-2 py-1.5 text-slate-300 dark:border-slate-800 dark:bg-slate-950/30 dark:text-slate-700',
                                                                    topBorder,
                                                                    cIdx === 0 &&
                                                                        'border-l-2 border-l-slate-300 dark:border-l-slate-700',
                                                                )}
                                                            >
                                                                —
                                                            </td>
                                                        ),
                                                    ),
                                                )}
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>
            )}

            {/* ============================================================== */}
            {/* TAB 2: GRUPOS TARIFARIOS                                        */}
            {/* ============================================================== */}
            {activeTab === 'grupos' && (
                <Card className="overflow-hidden">
                    <CardHeader
                        title="Grupos / Familias Tarifarias"
                        subtitle="Ordenan las columnas principales de la matriz tarifaria"
                        icon={<Layers className="h-4 w-4" />}
                        action={
                            canEdit && (
                                <button
                                    type="button"
                                    onClick={() => openGrupoModal('new')}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-sky-700"
                                >
                                    <Plus className="h-3.5 w-3.5" />
                                    Nuevo Grupo
                                </button>
                            )
                        }
                    />
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3 text-center">Orden</th>
                                    <th className="whitespace-nowrap px-3 py-3">Nombre del Grupo</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Clases Asignadas</th>
                                    {canEdit && <th className="whitespace-nowrap px-4 py-3 text-right">Acciones</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {gruposCatalog.map((g) => (
                                    <tr key={g.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td className="whitespace-nowrap px-4 py-3 text-center font-mono font-bold text-slate-500 tabular-nums">
                                            {g.sort}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-3 font-bold text-slate-900 dark:text-white">
                                            {g.nombre}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-3 text-right tabular-nums">
                                            <span className="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-bold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                                                {g.clases_count} clase(s)
                                            </span>
                                        </td>
                                        {canEdit && (
                                            <td className="whitespace-nowrap px-4 py-3 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openGrupoModal(g)}
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/50"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        disabled={!g.can_delete}
                                                        onClick={() =>
                                                            setDeleteTarget({ kind: 'grupo', id: g.id, label: g.nombre })
                                                        }
                                                        title={
                                                            g.can_delete
                                                                ? 'Eliminar grupo'
                                                                : 'Tiene clases tarifarias asignadas'
                                                        }
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30 dark:hover:bg-rose-950/50"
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
                </Card>
            )}

            {/* ============================================================== */}
            {/* TAB 3: CLASES TARIFARIAS                                        */}
            {/* ============================================================== */}
            {activeTab === 'clases' && (
                <Card className="overflow-hidden">
                    <CardHeader
                        title="Clases Tarifarias"
                        subtitle="Letras tarifarias, familia comercial y tipos de pasajero habilitados por clase"
                        icon={<Tag className="h-4 w-4" />}
                        action={
                            <div className="flex flex-wrap items-center gap-2">
                                <select
                                    value={filterClasesGrupo}
                                    onChange={(e) => setFilterClasesGrupo(e.target.value)}
                                    className="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    <option value="">Todos los grupos</option>
                                    {gruposCatalog.map((g) => (
                                        <option key={g.id} value={String(g.id)}>
                                            {g.nombre}
                                        </option>
                                    ))}
                                </select>
                                {canEdit && (
                                    <button
                                        type="button"
                                        onClick={() => openClaseModal('new')}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-sky-700"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        Nueva Clase
                                    </button>
                                )}
                            </div>
                        }
                    />
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3">Grupo</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-center">Clase</th>
                                    <th className="whitespace-nowrap px-3 py-3">Nombre Descriptivo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Tipos Habilitados</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Tarifas</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Reg. PAX</th>
                                    {canEdit && <th className="whitespace-nowrap px-4 py-3 text-right">Acciones</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {filteredClases.map((c) => (
                                    <tr key={c.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td className="whitespace-nowrap px-4 py-2.5 font-semibold text-slate-600 dark:text-slate-300">
                                            {c.grupo_nombre}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-center">
                                            <span className="inline-flex rounded-lg bg-indigo-50 px-2.5 py-0.5 font-mono text-xs font-extrabold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                {c.letra}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-semibold text-slate-800 dark:text-slate-100">
                                            {c.nombre_militar || '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            <div className="flex flex-wrap gap-1">
                                                {c.tipos_codigos.map((cod) => (
                                                    <span
                                                        key={cod}
                                                        className="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                                    >
                                                        {cod}
                                                    </span>
                                                ))}
                                            </div>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums text-slate-700 dark:text-slate-300">
                                            {formatNumber(c.tarifas_count)}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-slate-500">
                                            {formatNumber(c.detalles_count)}
                                        </td>
                                        {canEdit && (
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openClaseModal(c)}
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/50"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        disabled={!c.can_delete}
                                                        onClick={() =>
                                                            setDeleteTarget({
                                                                kind: 'clase',
                                                                id: c.id,
                                                                label: `Clase ${c.letra} (${c.grupo_nombre})`,
                                                            })
                                                        }
                                                        title={
                                                            c.can_delete
                                                                ? 'Eliminar clase'
                                                                : 'Tiene tarifas o registros de pasajeros asociados'
                                                        }
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30 dark:hover:bg-rose-950/50"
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
                </Card>
            )}

            {/* ============================================================== */}
            {/* TAB 4: TIPOS DE PASAJERO                                        */}
            {/* ============================================================== */}
            {activeTab === 'tipos' && (
                <Card className="overflow-hidden">
                    <CardHeader
                        title="Tipos de Pasajero"
                        subtitle="Códigos comerciales habilitables por clase tarifaria (INF queda exento de DUA y asientos físicos)"
                        icon={<Users className="h-4 w-4" />}
                        action={
                            canEdit && (
                                <button
                                    type="button"
                                    onClick={() => openTipoModal('new')}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-sky-700"
                                >
                                    <Plus className="h-3.5 w-3.5" />
                                    Nuevo Tipo
                                </button>
                            )
                        }
                    />
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3">Código</th>
                                    <th className="whitespace-nowrap px-3 py-3">Descripción</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Clases</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Tarifas</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Reg. PAX</th>
                                    {canEdit && <th className="whitespace-nowrap px-4 py-3 text-right">Acciones</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {tiposCatalog.map((t) => (
                                    <tr key={t.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td className="whitespace-nowrap px-4 py-2.5">
                                            <span className="inline-flex rounded-lg bg-sky-50 px-2.5 py-0.5 font-mono font-extrabold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                                                {t.codigo}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-semibold text-slate-800 dark:text-slate-100">
                                            {t.descripcion}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-slate-600 dark:text-slate-300">
                                            {t.clases_count}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums text-slate-700 dark:text-slate-200">
                                            {formatNumber(t.tarifas_count)}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-slate-500">
                                            {formatNumber(t.detalles_count)}
                                        </td>
                                        {canEdit && (
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openTipoModal(t)}
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/50"
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        disabled={!t.can_delete}
                                                        onClick={() =>
                                                            setDeleteTarget({
                                                                kind: 'tipo',
                                                                id: t.id,
                                                                label: `${t.codigo} (${t.descripcion})`,
                                                            })
                                                        }
                                                        title={
                                                            t.can_delete
                                                                ? 'Eliminar tipo'
                                                                : 'Está vinculado a clases, tarifas o pasajeros históricos'
                                                        }
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30 dark:hover:bg-rose-950/50"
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
                </Card>
            )}

            {/* ============================================================== */}
            {/* MODAL: EDITAR CELDA DE TARIFA                                   */}
            {/* ============================================================== */}
            {cellTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-sm rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-start justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Tarifa · {cellTarget.ruta.origen} → {cellTarget.ruta.destino}
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    {cellTarget.ruta.es_directa ? 'Directo' : `Vía ${cellTarget.ruta.via}`} · Clase{' '}
                                    {cellTarget.claseLetra} ({cellTarget.grupoNombre}) · {cellTarget.tipoCodigo}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setCellTarget(null)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={(e) => submitCell(e, false)} className="space-y-4 p-5">
                            <div>
                                <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                    Precio neto sin DUA (Bs.)
                                </label>
                                <div className="relative">
                                    <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-xs font-bold text-slate-400">
                                        Bs.
                                    </span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        autoFocus
                                        value={cellPrice}
                                        onChange={(e) => setCellPrice(e.target.value)}
                                        placeholder="Vacío para quitar tarifa"
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-10 font-mono text-base font-extrabold text-slate-900 tabular-nums focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                {parsedCellNum !== null && (
                                    <p className="mt-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                        {isInfModal ? (
                                            <span className="text-sky-600 dark:text-sky-400">
                                                Tipo INF exento de DUA (+Bs. 0)
                                            </span>
                                        ) : (
                                            <>
                                                Referencia con DUA (+Bs. 15):{' '}
                                                <strong className="text-emerald-700 dark:text-emerald-400">
                                                    Bs. {formatNumber(parsedCellNum + 15)}
                                                </strong>
                                            </>
                                        )}
                                    </p>
                                )}
                                <p className="mt-2 rounded-xl bg-amber-50/70 px-3 py-2 text-[11px] text-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                                    Solo afecta registros futuros. Los vuelos históricos conservan su precio congelado.
                                </p>
                            </div>

                            <div className="flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                                {cellTarget.currentPrice !== null ? (
                                    <button
                                        type="button"
                                        disabled={savingCell}
                                        onClick={(e) => submitCell(e, true)}
                                        className="inline-flex items-center gap-1 rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                        Quitar
                                    </button>
                                ) : (
                                    <span />
                                )}

                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setCellTarget(null)}
                                        className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={savingCell}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700 disabled:opacity-50"
                                    >
                                        <Save className="h-3.5 w-3.5" />
                                        {savingCell ? 'Guardando...' : 'Guardar'}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* ============================================================== */}
            {/* MODAL: GRUPO TARIFARIO                                          */}
            {/* ============================================================== */}
            {grupoModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                {grupoModal === 'new' ? 'Nuevo Grupo Tarifario' : `Editar Grupo · ${grupoModal.nombre}`}
                            </h3>
                            <button
                                type="button"
                                onClick={() => setGrupoModal(null)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <form onSubmit={submitGrupo} className="space-y-4 p-5">
                            <div>
                                <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">Nombre *</label>
                                <input
                                    type="text"
                                    required
                                    value={grupoNombre}
                                    onChange={(e) => setGrupoNombre(e.target.value)}
                                    placeholder="Ej. Pelican Gold"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                                {errors.nombre && <p className="mt-1 text-[11px] text-rose-600">{errors.nombre}</p>}
                            </div>
                            <div>
                                <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                    Orden de Visualización
                                </label>
                                <input
                                    type="number"
                                    min={0}
                                    value={grupoSort}
                                    onChange={(e) => setGrupoSort(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <div className="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setGrupoModal(null)}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={savingCatalog}
                                    className="rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700 disabled:opacity-50"
                                >
                                    {savingCatalog ? 'Guardando...' : 'Guardar'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* ============================================================== */}
            {/* MODAL: CLASE TARIFARIA                                          */}
            {/* ============================================================== */}
            {claseModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                {claseModal === 'new' ? 'Nueva Clase Tarifaria' : `Editar Clase · ${claseModal.letra}`}
                            </h3>
                            <button
                                type="button"
                                onClick={() => setClaseModal(null)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <form onSubmit={submitClase} className="space-y-4 p-5">
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                        Grupo Tarifario *
                                    </label>
                                    <select
                                        required
                                        value={claseGrupoId}
                                        onChange={(e) => setClaseGrupoId(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        {gruposCatalog.map((g) => (
                                            <option key={g.id} value={String(g.id)}>
                                                {g.nombre}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                        Código de Clase *
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={claseLetra}
                                        onChange={(e) => setClaseLetra(e.target.value.toUpperCase())}
                                        placeholder="Ej. B, K-A, S"
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs font-bold uppercase dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                    Nombre Descriptivo *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={claseNombre}
                                    onChange={(e) => setClaseNombre(e.target.value)}
                                    placeholder="Ej. Bravo / Tarifa Flexible"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            <div>
                                <div className="mb-2 flex items-center justify-between">
                                    <label className="text-[11px] font-bold uppercase text-slate-500">
                                        Tipos de Pasajero Habilitados *
                                    </label>
                                    <div className="flex gap-2 text-[11px]">
                                        <button
                                            type="button"
                                            onClick={() => setClaseTipoIds(tiposCatalog.map((t) => t.id))}
                                            className="font-bold text-sky-600 hover:underline"
                                        >
                                            Todos
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setClaseTipoIds([])}
                                            className="font-semibold text-slate-500 hover:underline"
                                        >
                                            Limpiar
                                        </button>
                                    </div>
                                </div>
                                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    {tiposCatalog.map((t) => {
                                        const checked = claseTipoIds.includes(t.id);
                                        return (
                                            <label
                                                key={t.id}
                                                className={cn(
                                                    'flex cursor-pointer items-center gap-2 rounded-xl border px-2.5 py-2 text-xs transition-colors',
                                                    checked
                                                        ? 'border-sky-500 bg-sky-50 font-bold text-sky-900 dark:bg-sky-950/60 dark:text-sky-200'
                                                        : 'border-slate-200 bg-slate-50/50 text-slate-600 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-300',
                                                )}
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={checked}
                                                    onChange={() => toggleClaseTipo(t.id)}
                                                    className="rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                                                />
                                                <span className="truncate">
                                                    <span className="font-mono font-extrabold">{t.codigo}</span>
                                                    <span className="ml-1 text-[10px] opacity-70">{t.descripcion}</span>
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                                {errors.tipo_ids && <p className="mt-1 text-[11px] text-rose-600">{errors.tipo_ids}</p>}
                            </div>

                            <div className="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setClaseModal(null)}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={savingCatalog || claseTipoIds.length === 0}
                                    className="rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700 disabled:opacity-50"
                                >
                                    {savingCatalog ? 'Guardando...' : 'Guardar'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* ============================================================== */}
            {/* MODAL: TIPO DE PASAJERO                                         */}
            {/* ============================================================== */}
            {tipoModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                {tipoModal === 'new' ? 'Nuevo Tipo de Pasajero' : `Editar Tipo · ${tipoModal.codigo}`}
                            </h3>
                            <button
                                type="button"
                                onClick={() => setTipoModal(null)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <form onSubmit={submitTipo} className="space-y-4 p-5">
                            <div>
                                <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">Código *</label>
                                <input
                                    type="text"
                                    required
                                    value={tipoCodigo}
                                    onChange={(e) => setTipoCodigo(e.target.value.toUpperCase())}
                                    placeholder="Ej. ADT, CHD, INF, SENIOR"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs font-bold uppercase dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                                {errors.codigo && <p className="mt-1 text-[11px] text-rose-600">{errors.codigo}</p>}
                            </div>
                            <div>
                                <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                    Descripción *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={tipoDescripcion}
                                    onChange={(e) => setTipoDescripcion(e.target.value)}
                                    placeholder="Ej. Adulto"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <div className="flex justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setTipoModal(null)}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={savingCatalog}
                                    className="rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700 disabled:opacity-50"
                                >
                                    {savingCatalog ? 'Guardando...' : 'Guardar'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Confirm Modal for Catalogs */}
            {deleteTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-start gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                                <AlertTriangle className="h-5 w-5" />
                            </div>
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Eliminar «{deleteTarget.label}»
                                </h3>
                                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    Este elemento no posee referencias activas. ¿Confirmas su eliminación?
                                </p>
                            </div>
                        </div>
                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setDeleteTarget(null)}
                                className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                onClick={confirmCatalogDelete}
                                className="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700"
                            >
                                Eliminar
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
