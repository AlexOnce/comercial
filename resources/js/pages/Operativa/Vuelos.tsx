import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Banknote,
    CalendarClock,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    Edit2,
    Flame,
    Plane,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    Users,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface VueloRow {
    id: number;
    fecha_operacion: string;
    fecha_fmt: string;
    hora_despegue: string;
    numero_vuelo: string;
    tipo_vuelo: 'comercial' | 'charter' | 'especial';
    es_conexion_virtual: boolean;
    ruta_id: number | null;
    ruta_label: string;
    total_pax: number;
    pax_infantes: number;
    pax_transito: number;
    asientos_ocupados: number;
    ocupacion_pct: number | null;
    ingreso_total: number;
    costo_combustible: number;
    litros_combustible: number;
    fuel_count: number;
}

interface DirectRouteOption {
    id: number;
    origen: string;
    destino: string;
    label: string;
}

interface VuelosProps {
    canEdit: boolean;
    filters: {
        desde: string;
        hasta: string;
        tipo: string;
        ruta: string;
        estado: string;
        virtual: string;
        q: string;
        per_page: number;
    };
    summary: {
        count: number;
        con_pax: number;
        con_fuel: number;
        sum_pax: number;
        sum_ingresos: number;
        sum_fuel: number;
        latest_fecha: string;
    };
    vuelos: {
        data: VueloRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    directRoutes: DirectRouteOption[];
}

const TIPO_STYLE: Record<string, string> = {
    comercial: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
    charter: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
    especial: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
};

export default function OperativaVuelos(props: VuelosProps) {
    const { canEdit, filters, summary, vuelos, directRoutes } = props;

    const [searchInput, setSearchInput] = useState(filters.q);

    // Create / Edit Modal
    const [modalOpen, setModalOpen] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [fNum, setFNum] = useState('');
    const [fTipo, setFTipo] = useState<'comercial' | 'charter' | 'especial'>('comercial');
    const [fFecha, setFFecha] = useState(() => new Date().toISOString().slice(0, 10));
    const [fHora, setFHora] = useState('07:00');
    const [fRutaId, setFRutaId] = useState<string>(directRoutes[0] ? String(directRoutes[0].id) : '');
    const [fPax, setFPax] = useState('0');
    const [fIngreso, setFIngreso] = useState('0');
    const [saving, setSaving] = useState(false);

    // Delete Modal
    const [deleteRow, setDeleteRow] = useState<VueloRow | null>(null);

    const applyFilter = (patch: Partial<VuelosProps['filters'] & { page: number }>) => {
        const merged = { ...filters, ...patch };
        const params: Record<string, string | number> = {};
        if (merged.desde) params.desde = merged.desde;
        if (merged.hasta) params.hasta = merged.hasta;
        if (merged.tipo && merged.tipo !== 'all') params.tipo = merged.tipo;
        if (merged.ruta) params.ruta = merged.ruta;
        if (merged.estado && merged.estado !== 'all') params.estado = merged.estado;
        if (merged.virtual && merged.virtual !== 'fisicos') params.virtual = merged.virtual;
        if (merged.q) params.q = merged.q;
        if (merged.per_page !== 25) params.per_page = merged.per_page;
        if (patch.page && patch.page > 1) params.page = patch.page;

        router.get('/app/operativa/vuelos', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const openCreate = () => {
        setEditingId(null);
        setFNum('');
        setFTipo('comercial');
        setFFecha(new Date().toISOString().slice(0, 10));
        setFHora('07:00');
        setFRutaId(directRoutes[0] ? String(directRoutes[0].id) : '');
        setFPax('0');
        setFIngreso('0');
        setModalOpen(true);
    };

    const openEdit = (v: VueloRow) => {
        setEditingId(v.id);
        setFNum(v.numero_vuelo);
        setFTipo(v.tipo_vuelo);
        setFFecha(v.fecha_operacion);
        setFHora(v.hora_despegue || '');
        setFRutaId(v.ruta_id ? String(v.ruta_id) : '');
        setFPax(String(v.total_pax));
        setFIngreso(v.ingreso_total.toFixed(2));
        setModalOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (saving) return;
        setSaving(true);
        const payload = {
            numero_vuelo: fNum.trim(),
            tipo_vuelo: fTipo,
            fecha_operacion: fFecha,
            hora_despegue: fHora || null,
            ruta_id: fRutaId ? Number(fRutaId) : null,
            total_pax: fTipo === 'especial' ? parseInt(fPax, 10) || 0 : 0,
            ingreso_total: fTipo === 'especial' ? parseFloat(fIngreso) || 0 : 0,
        };

        if (editingId) {
            router.put(`/app/operativa/vuelos/${editingId}`, payload, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
                onFinish: () => setSaving(false),
            });
        } else {
            router.post('/app/operativa/vuelos', payload, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
                onFinish: () => setSaving(false),
            });
        }
    };

    const handleDelete = () => {
        if (!deleteRow) return;
        router.delete(`/app/operativa/vuelos/${deleteRow.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteRow(null),
        });
    };

    return (
        <AppLayout
            title="Gestión Operativa · Vuelos"
            subtitle={`Registro y monitoreo operativo de vuelos · Último vuelo físico: ${summary.latest_fecha}`}
        >
            <Head title="Vuelos" />

            {/* Sub-navigation + CTAs */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/operativa/vuelos"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <Plane className="h-3.5 w-3.5" />
                        Vuelos
                    </Link>
                    <Link
                        href="/app/operativa/itinerarios"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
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

                {canEdit && (
                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href="/app/operativa/itinerarios"
                            className="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                        >
                            <CalendarClock className="h-4 w-4" />
                            Programar por Itinerario
                        </Link>
                        <button
                            type="button"
                            onClick={openCreate}
                            className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-extrabold text-white shadow-xs hover:bg-sky-700"
                        >
                            <Plus className="h-4 w-4" />
                            Nuevo Vuelo
                        </button>
                    </div>
                )}
            </div>

            {/* 4 KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Vuelos Filtrados"
                    value={formatNumber(summary.count)}
                    subtext={`Último vuelo: ${summary.latest_fecha}`}
                    tone="sky"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Con Pasajeros"
                    value={formatNumber(summary.con_pax)}
                    subtext={`${formatNumber(summary.sum_pax)} PAX propios acumulados`}
                    tone="indigo"
                    icon={<Users className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ingresos Pasajes"
                    value={formatBs(summary.sum_ingresos)}
                    subtext="Suma de vuelos filtrados"
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Con Combustible"
                    value={formatNumber(summary.con_fuel)}
                    subtext={`Costo: ${formatBs(summary.sum_fuel, true)}`}
                    tone="amber"
                    icon={<Flame className="h-5 w-5" />}
                />
            </section>

            {/* Filter Card */}
            <Card className="mb-6 p-4">
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8">
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Desde
                        </label>
                        <input
                            type="date"
                            value={filters.desde}
                            onChange={(e) => applyFilter({ desde: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Hasta
                        </label>
                        <input
                            type="date"
                            value={filters.hasta}
                            onChange={(e) => applyFilter({ hasta: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Tipo
                        </label>
                        <select
                            value={filters.tipo}
                            onChange={(e) => applyFilter({ tipo: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="all">Todos</option>
                            <option value="comercial">Comercial</option>
                            <option value="charter">Chárter</option>
                            <option value="especial">Especial</option>
                        </select>
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Tramo Directo
                        </label>
                        <select
                            value={filters.ruta}
                            onChange={(e) => applyFilter({ ruta: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="">Todos</option>
                            {directRoutes.map((r) => (
                                <option key={r.id} value={String(r.id)}>
                                    {r.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Estado Carga
                        </label>
                        <select
                            value={filters.estado}
                            onChange={(e) => applyFilter({ estado: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="all">Todos</option>
                            <option value="sin_pax">Sin pasajeros</option>
                            <option value="con_pax">Con pasajeros</option>
                            <option value="sin_combustible">Sin combustible</option>
                            <option value="con_combustible">Con combustible</option>
                        </select>
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Alcance
                        </label>
                        <select
                            value={filters.virtual}
                            onChange={(e) => applyFilter({ virtual: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="fisicos">Solo físicos</option>
                            <option value="virtuales">Solo virtuales</option>
                            <option value="todos">Todos</option>
                        </select>
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Vuelo / IATA
                        </label>
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={searchInput}
                                onChange={(e) => setSearchInput(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilter({ q: searchInput, page: 1 })}
                                placeholder="Ej. 715..."
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-2.5 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    </div>
                    <div className="flex items-end gap-1.5">
                        <button
                            type="button"
                            onClick={() => applyFilter({ q: searchInput, page: 1 })}
                            className="flex-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-700 dark:bg-sky-600 dark:hover:bg-sky-700"
                        >
                            Filtrar
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setSearchInput('');
                                router.get('/app/operativa/vuelos', {}, { replace: true });
                            }}
                            title="Limpiar filtros"
                            className="rounded-xl border border-slate-200 p-2 text-slate-500 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            <RotateCcw className="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </Card>

            {/* Flights Table */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Listado de Operaciones de Vuelo"
                    subtitle={`Mostrando ${vuelos.from}–${vuelos.to} de ${formatNumber(vuelos.total)} vuelos`}
                    icon={<Plane className="h-4 w-4" />}
                    action={
                        <select
                            value={filters.per_page}
                            onChange={(e) => applyFilter({ per_page: Number(e.target.value), page: 1 })}
                            className="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value={15}>15 / pág</option>
                            <option value={25}>25 / pág</option>
                            <option value={50}>50 / pág</option>
                            <option value={100}>100 / pág</option>
                        </select>
                    }
                />

                {vuelos.data.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                        No se encontraron vuelos con los filtros aplicados.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3">Fecha / Hora</th>
                                    <th className="whitespace-nowrap px-3 py-3">N° Vuelo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Tipo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Tramo</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-center">PAX / Ocupación</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Ingresos</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Combustible</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {vuelos.data.map((v) => {
                                    const occColor =
                                        v.ocupacion_pct === null
                                            ? 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
                                            : v.ocupacion_pct >= 80
                                              ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                              : v.ocupacion_pct >= 50
                                                ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
                                                : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';

                                    const paxSubParts: string[] = [];
                                    if (!v.es_conexion_virtual && v.tipo_vuelo === 'comercial') {
                                        if (v.total_pax > 0) paxSubParts.push(`${v.total_pax} prop.`);
                                        if (v.pax_transito > 0) paxSubParts.push(`+${v.pax_transito} tráns.`);
                                        if (v.pax_infantes > 0) paxSubParts.push(`${v.pax_infantes} INF`);
                                    }

                                    return (
                                        <tr
                                            key={v.id}
                                            className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                        >
                                            <td className="whitespace-nowrap px-4 py-2.5">
                                                <span className="font-bold text-slate-800 dark:text-slate-200">
                                                    {v.fecha_fmt}
                                                </span>
                                                <span className="ml-2 text-[11px] text-slate-400">
                                                    {v.hora_despegue || '—'}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 font-extrabold text-sky-700 dark:text-sky-400">
                                                {v.numero_vuelo}
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5">
                                                <span
                                                    className={cn(
                                                        'rounded-md px-2 py-0.5 text-[10px] font-bold capitalize',
                                                        TIPO_STYLE[v.tipo_vuelo] ?? 'bg-slate-100 text-slate-600',
                                                    )}
                                                >
                                                    {v.tipo_vuelo}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5">
                                                <span
                                                    className={cn(
                                                        'rounded-md px-2 py-0.5 text-[11px] font-bold',
                                                        v.es_conexion_virtual
                                                            ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                                                            : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                                    )}
                                                >
                                                    {v.ruta_label}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 text-center">
                                                <span
                                                    className={cn(
                                                        'inline-block rounded-lg px-2 py-0.5 text-[11px] font-bold',
                                                        occColor,
                                                    )}
                                                >
                                                    {v.ocupacion_pct !== null
                                                        ? `${v.asientos_ocupados}/70 (${v.ocupacion_pct}%)`
                                                        : v.total_pax > 0
                                                          ? `${v.total_pax} PAX`
                                                          : 'Sin cargar'}
                                                </span>
                                                {paxSubParts.length > 0 && (
                                                    <div className="mt-0.5 text-[10px] text-slate-400">
                                                        {paxSubParts.join(' · ')}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 text-right font-bold text-emerald-700 dark:text-emerald-400">
                                                {v.ingreso_total > 0 ? formatBs(v.ingreso_total) : '—'}
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 text-right">
                                                {v.es_conexion_virtual ? (
                                                    <span className="text-slate-400">—</span>
                                                ) : v.costo_combustible > 0 ? (
                                                    <div>
                                                        <span className="font-bold text-slate-800 dark:text-slate-200">
                                                            {formatBs(v.costo_combustible)}
                                                        </span>
                                                        <div className="text-[10px] text-slate-400">
                                                            {formatNumber(v.litros_combustible, 0)} Lts
                                                            {v.fuel_count > 1 ? ` (${v.fuel_count} fact.)` : ''}
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <span className="rounded-md bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                                                        Pendiente
                                                    </span>
                                                )}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    {v.tipo_vuelo === 'comercial' && !v.es_conexion_virtual && (
                                                        <Link
                                                            href={`/app/pasajeros/registro?fecha=${v.fecha_operacion}&vuelo=${v.id}`}
                                                            title="Cargar pasajeros"
                                                            className="rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[10px] font-bold text-sky-700 hover:bg-sky-100 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300"
                                                        >
                                                            PAX
                                                        </Link>
                                                    )}
                                                    {canEdit && (
                                                        <>
                                                            <button
                                                                type="button"
                                                                onClick={() => openEdit(v)}
                                                                title="Editar vuelo"
                                                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                            >
                                                                <Edit2 className="h-3.5 w-3.5" />
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => setDeleteRow(v)}
                                                                title="Eliminar vuelo"
                                                                className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60"
                                                            >
                                                                <Trash2 className="h-3.5 w-3.5" />
                                                            </button>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}

                {vuelos.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs dark:border-slate-800">
                        <span className="text-slate-500 dark:text-slate-400">
                            Página <strong>{vuelos.current_page}</strong> de <strong>{vuelos.last_page}</strong> ·{' '}
                            {vuelos.from}–{vuelos.to} de {formatNumber(vuelos.total)}
                        </span>
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                disabled={vuelos.current_page <= 1}
                                onClick={() => applyFilter({ page: vuelos.current_page - 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                                Anterior
                            </button>
                            <button
                                type="button"
                                disabled={vuelos.current_page >= vuelos.last_page}
                                onClick={() => applyFilter({ page: vuelos.current_page + 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                Siguiente
                                <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                )}
            </Card>

            {/* Modal Crear / Editar Vuelo */}
            {modalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                {editingId ? 'Editar Vuelo' : 'Registrar Nuevo Vuelo Físico'}
                            </h3>
                            <button
                                type="button"
                                onClick={() => setModalOpen(false)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="space-y-3.5">
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Número de Vuelo
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={fNum}
                                        onChange={(e) => setFNum(e.target.value)}
                                        placeholder="Ej. 715, 8716"
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Tipo de Vuelo
                                    </label>
                                    <select
                                        value={fTipo}
                                        onChange={(e) =>
                                            setFTipo(e.target.value as 'comercial' | 'charter' | 'especial')
                                        }
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="comercial">Comercial</option>
                                        <option value="charter">Chárter</option>
                                        <option value="especial">Especial</option>
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Fecha de Operación
                                    </label>
                                    <input
                                        type="date"
                                        required
                                        value={fFecha}
                                        onChange={(e) => setFFecha(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Hora Despegue {fTipo === 'charter' && '(opcional)'}
                                    </label>
                                    <input
                                        type="time"
                                        required={fTipo !== 'charter'}
                                        value={fHora}
                                        onChange={(e) => setFHora(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Tramo Físico Directo {fTipo === 'charter' && '(opcional)'}
                                </label>
                                <select
                                    required={fTipo !== 'charter'}
                                    value={fRutaId}
                                    onChange={(e) => setFRutaId(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    <option value="">Seleccionar tramo directo...</option>
                                    {directRoutes.map((r) => (
                                        <option key={r.id} value={String(r.id)}>
                                            {r.label} (Directo)
                                        </option>
                                    ))}
                                </select>
                                <p className="mt-1 text-[11px] text-slate-400">
                                    Los destinos con transbordo se registran dentro de Registro Pasajeros.
                                </p>
                            </div>

                            {fTipo === 'especial' && (
                                <div className="grid grid-cols-2 gap-3 rounded-xl border border-rose-200 bg-rose-50/40 p-3 dark:border-rose-900 dark:bg-rose-950/30">
                                    <div>
                                        <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                            Total PAX
                                        </label>
                                        <input
                                            type="number"
                                            min="0"
                                            value={fPax}
                                            onChange={(e) => setFPax(e.target.value)}
                                            className="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-right text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                    </div>
                                    <div>
                                        <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                            Ingreso Total (Bs.)
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            required
                                            value={fIngreso}
                                            onChange={(e) => setFIngreso(e.target.value)}
                                            className="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-right text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                    </div>
                                </div>
                            )}

                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setModalOpen(false)}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={saving}
                                    className="rounded-xl bg-sky-600 px-5 py-2 text-xs font-extrabold text-white hover:bg-sky-700 disabled:opacity-50"
                                >
                                    {saving ? 'Guardando...' : editingId ? 'Actualizar Vuelo' : 'Crear Vuelo'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Modal Eliminar Vuelo */}
            {deleteRow && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <h3 className="text-sm font-extrabold text-rose-600 dark:text-rose-400">
                            ¿Eliminar Vuelo {deleteRow.numero_vuelo}?
                        </h3>
                        <p className="mt-2 text-xs text-slate-600 dark:text-slate-300">
                            Se eliminará el vuelo del <strong>{deleteRow.fecha_fmt}</strong> ({deleteRow.ruta_label}).
                            Asegúrate de que no tenga datos operativos requeridos.
                        </p>
                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setDeleteRow(null)}
                                className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                onClick={handleDelete}
                                className="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700"
                            >
                                Sí, Eliminar
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
