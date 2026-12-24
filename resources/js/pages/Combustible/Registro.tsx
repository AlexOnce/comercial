import { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertCircle,
    Banknote,
    BarChart3,
    ChevronLeft,
    ChevronRight,
    Edit2,
    Flame,
    Fuel,
    Plane,
    Plus,
    RotateCcw,
    Save,
    Search,
    Settings,
    Trash2,
    X,
    Zap,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface RegistroRow {
    id: number;
    vuelo_id: number;
    numero_vuelo: string;
    fecha_operacion: string;
    fecha_fmt: string;
    hora_despegue: string;
    tipo_vuelo: string;
    total_pax: number;
    ruta_id: number | null;
    ruta_label: string;
    combustible_origen: string;
    combustible_destino: string;
    litros: number;
    precio_por_litro: number;
    total_combustible: number;
}

interface RutaOption {
    id: number;
    origen: string;
    destino: string;
    via: string;
    label: string;
}

interface AirportOption {
    icao: string;
    iata: string;
    city: string;
    name: string;
    es_nacional: boolean;
    label: string;
}

interface PendingFlightItem {
    vuelo_id: number;
    numero_vuelo: string;
    fecha_operacion: string;
    fecha_fmt: string;
    hora_despegue: string;
    tipo_vuelo: string;
    total_pax: number;
    ruta_label: string;
    has_fuel: boolean;
    combustible_origen: string;
    combustible_destino: string;
    precio_por_litro: number;
}

interface BatchDraftRow extends PendingFlightItem {
    litros: string;
    precio: string;
}

interface RegistroCombustibleProps {
    canEdit: boolean;
    filters: {
        desde: string;
        hasta: string;
        ruta: string;
        vuelo: string;
        tipo: string;
        per_page: number;
    };
    summary: {
        count: number;
        total_litros: number;
        total_costo: number;
        avg_litros: number;
        avg_precio: number;
    };
    pendingInfo: {
        count: number;
        latest_pending_date: string;
        latest_loaded_date: string;
    };
    registros: {
        data: RegistroRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    rutas: RutaOption[];
    airports: AirportOption[];
    tarifasLookup: Record<string, number>;
}

const TIPO_BADGE: Record<string, string> = {
    comercial: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
    charter: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
    especial: 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
};

function toNum(v: string): number {
    const n = parseFloat(v);
    return Number.isFinite(n) && n >= 0 ? n : 0;
}

export default function CombustibleRegistro(props: RegistroCombustibleProps) {
    const { canEdit, filters, summary, pendingInfo, registros, rutas, airports, tarifasLookup } = props;

    // Filter state
    const [desde, setDesde] = useState(filters.desde);
    const [hasta, setHasta] = useState(filters.hasta);
    const [ruta, setRuta] = useState(filters.ruta);
    const [vuelo, setVuelo] = useState(filters.vuelo);
    const [tipo, setTipo] = useState(filters.tipo);
    const [perPage, setPerPage] = useState(filters.per_page);

    // Batch Modal (Carga Rápida por Fecha)
    const [batchOpen, setBatchOpen] = useState(false);
    const [batchDate, setBatchDate] = useState(pendingInfo.latest_pending_date);
    const [batchLoading, setBatchLoading] = useState(false);
    const [batchSaving, setBatchSaving] = useState(false);
    const [batchRows, setBatchRows] = useState<BatchDraftRow[]>([]);

    // Individual Create Modal
    const [createOpen, setCreateOpen] = useState(false);
    const [flightFilterDate, setFlightFilterDate] = useState(pendingInfo.latest_pending_date);
    const [flightSearch, setFlightSearch] = useState('');
    const [flightOptions, setFlightOptions] = useState<PendingFlightItem[]>([]);
    const [flightsLoading, setFlightsLoading] = useState(false);
    const [selVueloId, setSelVueloId] = useState<string>('');
    const [indOri, setIndOri] = useState('');
    const [indDst, setIndDst] = useState('');
    const [indLitros, setIndLitros] = useState('');
    const [indPrecio, setIndPrecio] = useState('10.74');
    const [indSaving, setIndSaving] = useState(false);

    // Edit Modal
    const [editRow, setEditRow] = useState<RegistroRow | null>(null);
    const [editOri, setEditOri] = useState('');
    const [editDst, setEditDst] = useState('');
    const [editLitros, setEditLitros] = useState('');
    const [editPrecio, setEditPrecio] = useState('');
    const [editSaving, setEditSaving] = useState(false);

    // Delete Modal
    const [deleteRow, setDeleteRow] = useState<RegistroRow | null>(null);

    const resolveTarifa = (ori: string, dst: string): number => {
        if (!ori || !dst) return 10.74;
        const a = ori.toUpperCase();
        const b = dst.toUpperCase();
        return tarifasLookup[`${a}|${b}`] ?? tarifasLookup[`${b}|${a}`] ?? 10.74;
    };

    const applyFilters = (overrides?: Partial<typeof filters & { page: number }>) => {
        const params: Record<string, string | number> = {
            desde: overrides?.desde ?? desde,
            hasta: overrides?.hasta ?? hasta,
            ruta: overrides?.ruta ?? ruta,
            vuelo: overrides?.vuelo ?? vuelo,
            tipo: overrides?.tipo ?? tipo,
            per_page: overrides?.per_page ?? perPage,
        };
        if (overrides?.page && overrides.page > 1) {
            params.page = overrides.page;
        }
        // Strip empty
        const clean: Record<string, string | number> = {};
        for (const [k, v] of Object.entries(params)) {
            if (v !== '' && v !== 'all') clean[k] = v;
        }
        router.get('/app/combustible/registro', clean, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setDesde('');
        setHasta('');
        setRuta('');
        setVuelo('');
        setTipo('all');
        setPerPage(25);
        router.get('/app/combustible/registro', {}, { preserveState: true, preserveScroll: true });
    };

    // Load pending flights for Carga Rápida
    const fetchBatchDate = async (dateStr: string) => {
        setBatchLoading(true);
        try {
            const res = await fetch(
                `/app/combustible/vuelos-fecha?fecha=${encodeURIComponent(dateStr)}&only_pending=true`,
                { headers: { Accept: 'application/json' } },
            );
            const json = await res.json();
            const list: PendingFlightItem[] = json.vuelos ?? [];
            setBatchRows(
                list.map((v) => ({
                    ...v,
                    litros: '',
                    precio: v.precio_por_litro.toFixed(2),
                })),
            );
        } catch {
            setBatchRows([]);
        } finally {
            setBatchLoading(false);
        }
    };

    const openBatchModal = () => {
        setBatchDate(pendingInfo.latest_pending_date);
        setBatchOpen(true);
        void fetchBatchDate(pendingInfo.latest_pending_date);
    };

    const batchTotals = useMemo(() => {
        let count = 0;
        let ltsCents = 0;
        let bsCents = 0;
        for (const r of batchRows) {
            const l = toNum(r.litros);
            const p = toNum(r.precio);
            if (l > 0) {
                count++;
                ltsCents += Math.round(l * 100);
                bsCents += Math.round(Math.round(l * p * 100));
            }
        }
        return { count, lts: ltsCents / 100, bs: bsCents / 100 };
    }, [batchRows]);

    const handleSaveBatch = () => {
        if (!canEdit || batchSaving) return;
        const items = batchRows
            .filter((r) => toNum(r.litros) > 0)
            .map((r) => ({
                vuelo_id: r.vuelo_id,
                combustible_origen: r.combustible_origen,
                combustible_destino: r.combustible_destino,
                cantidad_suministrada_gls: toNum(r.litros),
                precio_por_litro: toNum(r.precio) || 10.74,
            }));
        if (items.length === 0) return;

        setBatchSaving(true);
        router.post(
            '/app/combustible/carga-rapida',
            { items },
            {
                preserveScroll: true,
                onSuccess: () => setBatchOpen(false),
                onFinish: () => setBatchSaving(false),
            },
        );
    };

    // Individual flight lookup
    const fetchIndividualFlights = async (dateStr: string, q: string) => {
        setFlightsLoading(true);
        try {
            const qs = new URLSearchParams({ only_pending: 'false' });
            if (dateStr) qs.set('fecha', dateStr);
            if (q.trim()) qs.set('q', q.trim());
            const res = await fetch(`/app/combustible/vuelos-fecha?${qs.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const json = await res.json();
            setFlightOptions(json.vuelos ?? []);
        } catch {
            setFlightOptions([]);
        } finally {
            setFlightsLoading(false);
        }
    };

    const openCreateModal = () => {
        setSelVueloId('');
        setIndOri('');
        setIndDst('');
        setIndLitros('');
        setIndPrecio('10.74');
        setFlightSearch('');
        setCreateOpen(true);
        void fetchIndividualFlights(flightFilterDate, '');
    };

    const handleSelectFlight = (vId: string) => {
        setSelVueloId(vId);
        const found = flightOptions.find((f) => String(f.vuelo_id) === vId);
        if (found) {
            setIndOri(found.combustible_origen);
            setIndDst(found.combustible_destino);
            setIndPrecio(found.precio_por_litro.toFixed(2));
        }
    };

    const handleCreateSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selVueloId || indSaving) return;
        setIndSaving(true);
        router.post(
            '/app/combustible/registro',
            {
                vuelo_id: Number(selVueloId),
                combustible_origen: indOri,
                combustible_destino: indDst,
                cantidad_suministrada_gls: toNum(indLitros),
                precio_por_litro: toNum(indPrecio),
            },
            {
                preserveScroll: true,
                onSuccess: () => setCreateOpen(false),
                onFinish: () => setIndSaving(false),
            },
        );
    };

    const openEditModal = (row: RegistroRow) => {
        setEditRow(row);
        setEditOri(row.combustible_origen);
        setEditDst(row.combustible_destino);
        setEditLitros(row.litros.toFixed(2));
        setEditPrecio(row.precio_por_litro.toFixed(2));
    };

    const handleEditSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editRow || editSaving) return;
        setEditSaving(true);
        router.put(
            `/app/combustible/registro/${editRow.id}`,
            {
                combustible_origen: editOri,
                combustible_destino: editDst,
                cantidad_suministrada_gls: toNum(editLitros),
                precio_por_litro: toNum(editPrecio),
            },
            {
                preserveScroll: true,
                onSuccess: () => setEditRow(null),
                onFinish: () => setEditSaving(false),
            },
        );
    };

    const handleConfirmDelete = () => {
        if (!deleteRow) return;
        router.delete(`/app/combustible/registro/${deleteRow.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteRow(null),
        });
    };

    return (
        <AppLayout
            title="Control de Combustible · Registros"
            subtitle={`Carga rápida por fecha y control de recargas por vuelo · Datos hasta ${pendingInfo.latest_loaded_date}`}
        >
            <Head title="Registro Combustible" />

            {/* Sub-navigation + Action buttons */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/combustible/registro"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <Flame className="h-3.5 w-3.5" />
                        Registro Combustible
                    </Link>
                    <Link
                        href="/app/combustible/tarifas"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Settings className="h-3.5 w-3.5" />
                        Tarifas Combustible
                    </Link>
                    <Link
                        href="/app/combustible/reporte"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <BarChart3 className="h-3.5 w-3.5" />
                        Reporte Combustible
                    </Link>
                </div>

                {canEdit && (
                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onClick={openBatchModal}
                            className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-extrabold text-white shadow-xs shadow-emerald-600/20 transition-colors hover:bg-emerald-700"
                        >
                            <Zap className="h-4 w-4" />
                            Carga Rápida por Fecha
                            {pendingInfo.count > 0 && (
                                <span className="rounded-md bg-white/20 px-1.5 py-0.5 text-[10px]">
                                    {pendingInfo.count} pend.
                                </span>
                            )}
                        </button>
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-sky-700"
                        >
                            <Plus className="h-4 w-4" />
                            Registro Individual
                        </button>
                    </div>
                )}
            </div>

            {/* 4 KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Litros Filtrados"
                    value={`${formatNumber(summary.total_litros, 2)} Lts`}
                    subtext={`Promedio: ${formatNumber(summary.avg_litros, 1)} Lts / vuelo`}
                    tone="amber"
                    icon={<Fuel className="h-5 w-5" />}
                />
                <KpiCard
                    label="Costo Total Filtrado"
                    value={formatBs(summary.total_costo)}
                    subtext={`Tarifa media: Bs. ${formatNumber(summary.avg_precio, 2)} / Lt`}
                    tone="rose"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Registros Encontrados"
                    value={formatNumber(summary.count)}
                    subtext={`Mostrando ${registros.from}–${registros.to} de ${formatNumber(registros.total)}`}
                    tone="sky"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Vuelos sin Combustible"
                    value={formatNumber(pendingInfo.count)}
                    subtext={
                        pendingInfo.count > 0
                            ? `Último día pendiente: ${pendingInfo.latest_pending_date}`
                            : 'Todos los vuelos físicos cubiertos'
                    }
                    tone={pendingInfo.count > 0 ? 'amber' : 'emerald'}
                    icon={<AlertCircle className="h-5 w-5" />}
                />
            </section>

            {/* Filter Card */}
            <Card className="mb-6 p-4">
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Desde
                        </label>
                        <input
                            type="date"
                            value={desde}
                            onChange={(e) => {
                                setDesde(e.target.value);
                                applyFilters({ desde: e.target.value, page: 1 });
                            }}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Hasta
                        </label>
                        <input
                            type="date"
                            value={hasta}
                            onChange={(e) => {
                                setHasta(e.target.value);
                                applyFilters({ hasta: e.target.value, page: 1 });
                            }}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Ruta
                        </label>
                        <select
                            value={ruta}
                            onChange={(e) => {
                                setRuta(e.target.value);
                                applyFilters({ ruta: e.target.value, page: 1 });
                            }}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="">Todas las rutas</option>
                            {rutas.map((r) => (
                                <option key={r.id} value={String(r.id)}>
                                    {r.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Tipo de Vuelo
                        </label>
                        <select
                            value={tipo}
                            onChange={(e) => {
                                setTipo(e.target.value);
                                applyFilters({ tipo: e.target.value, page: 1 });
                            }}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="all">Todos</option>
                            <option value="comercial">Comercial</option>
                            <option value="charter">Chárter</option>
                            <option value="especial">Especial</option>
                        </select>
                    </div>
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Vuelo / ICAO
                        </label>
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={vuelo}
                                onChange={(e) => setVuelo(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters({ page: 1 })}
                                placeholder="Ej. 101, SLLP..."
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    </div>
                    <div className="flex items-end gap-2">
                        <button
                            type="button"
                            onClick={() => applyFilters({ page: 1 })}
                            className="flex-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-700 dark:bg-sky-600 dark:hover:bg-sky-700"
                        >
                            Buscar
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            title="Limpiar filtros"
                            className="rounded-xl border border-slate-200 p-2 text-slate-500 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            <RotateCcw className="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </Card>

            {/* Paginated Records Table */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Historial de Suministro de Combustible"
                    subtitle={`Ordenado por fecha de operación descendente · ${formatNumber(registros.total)} registros`}
                    icon={<Flame className="h-4 w-4" />}
                    action={
                        <select
                            value={perPage}
                            onChange={(e) => {
                                const v = Number(e.target.value);
                                setPerPage(v);
                                applyFilters({ per_page: v, page: 1 });
                            }}
                            className="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value={15}>15 / pág</option>
                            <option value={25}>25 / pág</option>
                            <option value={50}>50 / pág</option>
                            <option value={100}>100 / pág</option>
                        </select>
                    }
                />

                {registros.data.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                        No se encontraron registros de combustible con los filtros aplicados.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-4 py-3">N° Vuelo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Fecha / Hora</th>
                                    <th className="whitespace-nowrap px-3 py-3">Tipo</th>
                                    <th className="whitespace-nowrap px-3 py-3">Ruta</th>
                                    <th className="whitespace-nowrap px-3 py-3">Recarga (ICAO)</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Litros</th>
                                    <th className="whitespace-nowrap px-3 py-3 text-right">Bs. / Lt</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Total (Bs.)</th>
                                    {canEdit && <th className="whitespace-nowrap px-4 py-3 text-right">Acciones</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {registros.data.map((r) => (
                                    <tr
                                        key={r.id}
                                        className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                    >
                                        <td className="whitespace-nowrap px-4 py-2.5 font-extrabold text-slate-900 dark:text-white">
                                            {r.numero_vuelo}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-slate-700 dark:text-slate-300">
                                            <span className="font-semibold">{r.fecha_fmt}</span>
                                            {r.hora_despegue && (
                                                <span className="ml-1.5 text-[10px] text-slate-400">
                                                    {r.hora_despegue}
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            <span
                                                className={cn(
                                                    'rounded-md px-2 py-0.5 text-[10px] font-bold capitalize',
                                                    TIPO_BADGE[r.tipo_vuelo] ??
                                                        'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                                )}
                                            >
                                                {r.tipo_vuelo}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 font-bold text-slate-800 dark:text-slate-200">
                                            {r.ruta_label}
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5">
                                            <span className="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                {r.combustible_origen} → {r.combustible_destino}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-200">
                                            {formatNumber(r.litros, 2)} Lts
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-2.5 text-right text-slate-500 dark:text-slate-400">
                                            Bs. {formatNumber(r.precio_por_litro, 2)}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-2.5 text-right font-extrabold text-amber-700 dark:text-amber-400">
                                            {formatBs(r.total_combustible)}
                                        </td>
                                        {canEdit && (
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditModal(r)}
                                                        title="Editar registro"
                                                        className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                    >
                                                        <Edit2 className="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setDeleteRow(r)}
                                                        title="Eliminar registro"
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

                {/* Pagination */}
                {registros.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs dark:border-slate-800">
                        <span className="text-slate-500 dark:text-slate-400">
                            Página <strong>{registros.current_page}</strong> de <strong>{registros.last_page}</strong> ·{' '}
                            {registros.from}–{registros.to} de {formatNumber(registros.total)}
                        </span>
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                disabled={registros.current_page <= 1}
                                onClick={() => applyFilters({ page: registros.current_page - 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                                Anterior
                            </button>
                            <button
                                type="button"
                                disabled={registros.current_page >= registros.last_page}
                                onClick={() => applyFilters({ page: registros.current_page + 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                Siguiente
                                <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                )}
            </Card>

            {/* =============================================================== */}
            {/* MODAL: CARGA RÁPIDA POR FECHA                                   */}
            {/* =============================================================== */}
            {batchOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Carga Rápida de Combustible por Fecha
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    Solo escribe los litros en los vuelos que deseas cargar; los vacíos se omiten.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setBatchOpen(false)}
                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <div className="flex items-center gap-2.5">
                                <label className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    Fecha Operación:
                                </label>
                                <input
                                    type="date"
                                    value={batchDate}
                                    onChange={(e) => {
                                        setBatchDate(e.target.value);
                                        if (e.target.value) void fetchBatchDate(e.target.value);
                                    }}
                                    className="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                />
                                <span className="text-xs text-slate-500 dark:text-slate-400">
                                    {batchRows.length} vuelos pendientes
                                </span>
                            </div>

                            <div className="flex items-center gap-3 text-xs tabular-nums">
                                <span>
                                    Por guardar: <strong>{batchTotals.count}</strong>
                                </span>
                                <span>
                                    <strong>{formatNumber(batchTotals.lts, 2)} Lts</strong>
                                </span>
                                <span className="font-extrabold text-amber-700 dark:text-amber-400">
                                    {formatBs(batchTotals.bs)}
                                </span>
                            </div>
                        </div>

                        <div className="flex-1 overflow-auto px-5 py-3">
                            {batchLoading ? (
                                <div className="py-12 text-center text-xs font-semibold text-slate-500">
                                    Consultando vuelos pendientes...
                                </div>
                            ) : batchRows.length === 0 ? (
                                <div className="py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Todos los vuelos físicos del <strong>{batchDate}</strong> ya tienen combustible
                                    registrado (o no existen vuelos en esta fecha).
                                </div>
                            ) : (
                                <table className="w-full text-left text-xs">
                                    <thead className="sticky top-0 border-b border-slate-200 bg-white text-[10px] font-bold uppercase text-slate-400 dark:border-slate-800 dark:bg-slate-900">
                                        <tr>
                                            <th className="py-2">Vuelo y Ruta</th>
                                            <th className="w-36 px-2 py-2">Origen ICAO</th>
                                            <th className="w-36 px-2 py-2">Destino ICAO</th>
                                            <th className="w-28 px-2 py-2 text-right">Litros</th>
                                            <th className="w-24 px-2 py-2 text-right">Bs./Lt</th>
                                            <th className="w-28 py-2 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                        {batchRows.map((row, idx) => {
                                            const sub =
                                                Math.round(toNum(row.litros) * toNum(row.precio) * 100) / 100;
                                            return (
                                                <tr
                                                    key={row.vuelo_id}
                                                    className={cn(
                                                        toNum(row.litros) > 0 &&
                                                            'bg-emerald-50/40 dark:bg-emerald-950/20',
                                                    )}
                                                >
                                                    <td className="py-2 pr-2">
                                                        <div className="font-bold text-slate-900 dark:text-white">
                                                            Vuelo {row.numero_vuelo} · {row.ruta_label}
                                                        </div>
                                                        <div className="text-[10px] text-slate-500 dark:text-slate-400">
                                                            {row.hora_despegue && `${row.hora_despegue} · `}
                                                            {row.tipo_vuelo} ({row.total_pax} PAX)
                                                        </div>
                                                    </td>
                                                    <td className="px-2 py-1.5">
                                                        <select
                                                            value={row.combustible_origen}
                                                            onChange={(e) => {
                                                                const nextOri = e.target.value;
                                                                const nextPrecio = resolveTarifa(
                                                                    nextOri,
                                                                    row.combustible_destino,
                                                                ).toFixed(2);
                                                                setBatchRows((prev) =>
                                                                    prev.map((item, i) =>
                                                                        i === idx
                                                                            ? {
                                                                                  ...item,
                                                                                  combustible_origen: nextOri,
                                                                                  precio: nextPrecio,
                                                                              }
                                                                            : item,
                                                                    ),
                                                                );
                                                            }}
                                                            className="w-full rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                        >
                                                            <option value="">Origen...</option>
                                                            {airports.map((a) => (
                                                                <option key={a.icao} value={a.icao}>
                                                                    {a.icao} ({a.iata})
                                                                </option>
                                                            ))}
                                                        </select>
                                                    </td>
                                                    <td className="px-2 py-1.5">
                                                        <select
                                                            value={row.combustible_destino}
                                                            onChange={(e) => {
                                                                const nextDst = e.target.value;
                                                                const nextPrecio = resolveTarifa(
                                                                    row.combustible_origen,
                                                                    nextDst,
                                                                ).toFixed(2);
                                                                setBatchRows((prev) =>
                                                                    prev.map((item, i) =>
                                                                        i === idx
                                                                            ? {
                                                                                  ...item,
                                                                                  combustible_destino: nextDst,
                                                                                  precio: nextPrecio,
                                                                              }
                                                                            : item,
                                                                    ),
                                                                );
                                                            }}
                                                            className="w-full rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                        >
                                                            <option value="">Destino...</option>
                                                            {airports.map((a) => (
                                                                <option key={a.icao} value={a.icao}>
                                                                    {a.icao} ({a.iata})
                                                                </option>
                                                            ))}
                                                        </select>
                                                    </td>
                                                    <td className="px-2 py-1.5 text-right">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="Omitir"
                                                            value={row.litros}
                                                            onChange={(e) =>
                                                                setBatchRows((prev) =>
                                                                    prev.map((item, i) =>
                                                                        i === idx
                                                                            ? { ...item, litros: e.target.value }
                                                                            : item,
                                                                    ),
                                                                )
                                                            }
                                                            className="w-24 rounded-lg border border-slate-200 bg-white px-2 py-1 text-right text-xs font-bold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                        />
                                                    </td>
                                                    <td className="px-2 py-1.5 text-right">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0.01"
                                                            value={row.precio}
                                                            onChange={(e) =>
                                                                setBatchRows((prev) =>
                                                                    prev.map((item, i) =>
                                                                        i === idx
                                                                            ? { ...item, precio: e.target.value }
                                                                            : item,
                                                                    ),
                                                                )
                                                            }
                                                            className="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-right text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                        />
                                                    </td>
                                                    <td className="py-1.5 text-right font-extrabold text-amber-700 dark:text-amber-400">
                                                        {sub > 0 ? formatBs(sub) : '—'}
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
                                onClick={() => setBatchOpen(false)}
                                className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                disabled={batchSaving || batchTotals.count === 0}
                                onClick={handleSaveBatch}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-2 text-xs font-extrabold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-50"
                            >
                                <Save className="h-4 w-4" />
                                {batchSaving ? 'Guardando...' : `Guardar ${batchTotals.count} Registros`}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* =============================================================== */}
            {/* MODAL: REGISTRO INDIVIDUAL                                      */}
            {/* =============================================================== */}
            {createOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                Nuevo Registro Individual de Combustible
                            </h3>
                            <button
                                type="button"
                                onClick={() => setCreateOpen(false)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleCreateSubmit} className="space-y-3.5">
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Filtrar por Fecha
                                    </label>
                                    <input
                                        type="date"
                                        value={flightFilterDate}
                                        onChange={(e) => {
                                            setFlightFilterDate(e.target.value);
                                            void fetchIndividualFlights(e.target.value, flightSearch);
                                        }}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Buscar N° Vuelo
                                    </label>
                                    <input
                                        type="text"
                                        value={flightSearch}
                                        onChange={(e) => {
                                            setFlightSearch(e.target.value);
                                            void fetchIndividualFlights(flightFilterDate, e.target.value);
                                        }}
                                        placeholder="Ej. 101..."
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Vuelo Físico {flightsLoading && '(buscando...)'}
                                </label>
                                <select
                                    required
                                    value={selVueloId}
                                    onChange={(e) => handleSelectFlight(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    <option value="">Seleccionar vuelo...</option>
                                    {flightOptions.map((f) => (
                                        <option key={f.vuelo_id} value={f.vuelo_id}>
                                            Vuelo {f.numero_vuelo} · {f.ruta_label} ({f.fecha_fmt}
                                            {f.hora_despegue ? ` ${f.hora_despegue}` : ''})
                                            {f.has_fuel ? ' [ya tiene recarga]' : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Origen Recarga (ICAO)
                                    </label>
                                    <select
                                        required
                                        value={indOri}
                                        onChange={(e) => {
                                            setIndOri(e.target.value);
                                            if (e.target.value && indDst) {
                                                setIndPrecio(resolveTarifa(e.target.value, indDst).toFixed(2));
                                            }
                                        }}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="">Seleccionar...</option>
                                        {airports.map((a) => (
                                            <option key={a.icao} value={a.icao}>
                                                {a.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Destino Recarga (ICAO)
                                    </label>
                                    <select
                                        required
                                        value={indDst}
                                        onChange={(e) => {
                                            setIndDst(e.target.value);
                                            if (indOri && e.target.value) {
                                                setIndPrecio(resolveTarifa(indOri, e.target.value).toFixed(2));
                                            }
                                        }}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="">Seleccionar...</option>
                                        {airports.map((a) => (
                                            <option key={a.icao} value={a.icao}>
                                                {a.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-3 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Litros
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        required
                                        value={indLitros}
                                        onChange={(e) => setIndLitros(e.target.value)}
                                        placeholder="0.00"
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-right text-xs font-bold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Precio / Lt (Bs.)
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        required
                                        value={indPrecio}
                                        onChange={(e) => setIndPrecio(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-right text-xs font-bold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Total (Bs.)
                                    </label>
                                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-right text-xs font-black tabular-nums text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300">
                                        {formatBs(Math.round(toNum(indLitros) * toNum(indPrecio) * 100) / 100)}
                                    </div>
                                </div>
                            </div>

                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setCreateOpen(false)}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={indSaving}
                                    className="rounded-xl bg-sky-600 px-5 py-2 text-xs font-extrabold text-white hover:bg-sky-700 disabled:opacity-50"
                                >
                                    {indSaving ? 'Guardando...' : 'Guardar Registro'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* =============================================================== */}
            {/* MODAL: EDITAR REGISTRO                                          */}
            {/* =============================================================== */}
            {editRow && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-3 flex items-center justify-between">
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Editar Combustible · Vuelo {editRow.numero_vuelo}
                                </h3>
                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    {editRow.fecha_fmt} · {editRow.ruta_label}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditRow(null)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleEditSubmit} className="space-y-3">
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Origen ICAO
                                    </label>
                                    <select
                                        required
                                        value={editOri}
                                        onChange={(e) => setEditOri(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        {airports.map((a) => (
                                            <option key={a.icao} value={a.icao}>
                                                {a.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Destino ICAO
                                    </label>
                                    <select
                                        required
                                        value={editDst}
                                        onChange={(e) => setEditDst(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        {airports.map((a) => (
                                            <option key={a.icao} value={a.icao}>
                                                {a.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Litros
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        required
                                        value={editLitros}
                                        onChange={(e) => setEditLitros(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-right text-xs font-bold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Precio / Lt (Bs.)
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        required
                                        value={editPrecio}
                                        onChange={(e) => setEditPrecio(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-right text-xs font-bold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div className="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-right text-xs font-black tabular-nums text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300">
                                Nuevo Total: {formatBs(Math.round(toNum(editLitros) * toNum(editPrecio) * 100) / 100)}
                            </div>

                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setEditRow(null)}
                                    className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={editSaving}
                                    className="rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700 disabled:opacity-50"
                                >
                                    {editSaving ? 'Actualizando...' : 'Guardar Cambios'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* =============================================================== */}
            {/* MODAL: ELIMINAR REGISTRO                                        */}
            {/* =============================================================== */}
            {deleteRow && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <h3 className="text-sm font-extrabold text-rose-600 dark:text-rose-400">
                            ¿Eliminar registro de combustible?
                        </h3>
                        <p className="mt-2 text-xs text-slate-600 dark:text-slate-300">
                            Se eliminará la recarga del <strong>Vuelo {deleteRow.numero_vuelo}</strong> (
                            {deleteRow.fecha_fmt} · {formatNumber(deleteRow.litros, 2)} Lts ·{' '}
                            {formatBs(deleteRow.total_combustible)}) y se actualizará el vuelo automáticamente.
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
                                onClick={handleConfirmDelete}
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
