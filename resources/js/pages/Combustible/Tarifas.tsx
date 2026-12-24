import { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeftRight,
    BarChart3,
    Check,
    Flame,
    Globe,
    Plane,
    Plus,
    Search,
    Settings,
    ShieldAlert,
    Tag,
    Trash2,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, KpiCard } from '@/components/ui/Card';
import { cn, formatNumber } from '@/lib/format';

interface TarifaLeg {
    id: number;
    origen: string;
    destino: string;
    origen_city: string;
    destino_city: string;
    origen_iata: string;
    destino_iata: string;
    precio_por_litro: number;
}

interface TarifaGrupo {
    ruta: string;
    iata: string;
    es_nacional: boolean;
    ida: TarifaLeg | null;
    vuelta: TarifaLeg | null;
    has_mismatch: boolean;
    missing_return: boolean;
}

interface AirportOption {
    icao: string;
    iata: string;
    city: string;
    name: string;
    es_nacional: boolean;
    label: string;
}

interface TarifasCombustibleProps {
    canEdit: boolean;
    grupos: TarifaGrupo[];
    stats: {
        rutas_count: number;
        tramos_count: number;
        nacionales: number;
        internacionales: number;
        avg_precio: number;
    };
    airports: AirportOption[];
}

export default function CombustibleTarifas({ canEdit, grupos, stats, airports }: TarifasCombustibleProps) {
    const [search, setSearch] = useState('');
    const [scope, setScope] = useState<'all' | 'nacional' | 'internacional' | 'alertas'>('all');
    const [editedPrices, setEditedPrices] = useState<Record<number, string>>({});

    // Modal "+ Nuevo Tramo"
    const [newOpen, setNewOpen] = useState(false);
    const [newOri, setNewOri] = useState('');
    const [newDst, setNewDst] = useState('');
    const [newPrecio, setNewPrecio] = useState('10.74');
    const [newRetorno, setNewRetorno] = useState(true);

    const filteredGrupos = useMemo(() => {
        const q = search.trim().toLowerCase();
        return grupos.filter((g) => {
            if (scope === 'nacional' && !g.es_nacional) return false;
            if (scope === 'internacional' && g.es_nacional) return false;
            if (scope === 'alertas' && !g.has_mismatch && !g.missing_return) return false;
            if (q) {
                const hay = `${g.ruta} ${g.iata} ${g.ida?.origen ?? ''} ${g.ida?.destino ?? ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }, [grupos, search, scope]);

    const getLegValue = (leg: TarifaLeg): string => {
        return editedPrices[leg.id] ?? leg.precio_por_litro.toFixed(2);
    };

    const handleSaveLeg = (leg: TarifaLeg) => {
        const val = parseFloat(getLegValue(leg));
        if (!Number.isFinite(val) || val <= 0) return;
        router.put(
            `/app/combustible/tarifas/${leg.id}`,
            { precio_por_litro: val },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setEditedPrices((prev) => {
                        const copy = { ...prev };
                        delete copy[leg.id];
                        return copy;
                    });
                },
            },
        );
    };

    const handleEqualize = (legId: number) => {
        router.post(`/app/combustible/tarifas/${legId}/igualar`, {}, { preserveScroll: true });
    };

    const handleDeleteLeg = (legId: number) => {
        router.delete(`/app/combustible/tarifas/${legId}`, { preserveScroll: true });
    };

    const handleCreateSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!newOri || !newDst || newOri === newDst) return;
        router.post(
            '/app/combustible/tarifas',
            {
                origen: newOri,
                destino: newDst,
                precio_por_litro: parseFloat(newPrecio) || 10.74,
                crear_retorno: newRetorno,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setNewOri('');
                    setNewDst('');
                    setNewPrecio('10.74');
                    setNewOpen(false);
                },
            },
        );
    };

    const renderLegBox = (leg: TarifaLeg, dirLabel: string) => {
        const draftStr = getLegValue(leg);
        const isDirty = editedPrices[leg.id] !== undefined && parseFloat(draftStr) !== leg.precio_por_litro;

        return (
            <div className="flex flex-col justify-between gap-2.5 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                <div className="flex items-center justify-between gap-2">
                    <div>
                        <span className="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            {dirLabel}
                        </span>
                        <div className="font-mono text-xs font-extrabold text-slate-900 dark:text-white">
                            {leg.origen} → {leg.destino}
                        </div>
                        <div className="text-[11px] text-slate-500 dark:text-slate-400">
                            {leg.origen_city} → {leg.destino_city}
                        </div>
                    </div>
                    {canEdit && (
                        <button
                            type="button"
                            onClick={() => handleDeleteLeg(leg.id)}
                            title="Eliminar tramo"
                            className="rounded-lg p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60"
                        >
                            <Trash2 className="h-3.5 w-3.5" />
                        </button>
                    )}
                </div>

                <div className="flex items-center gap-2">
                    <div className="relative flex-1">
                        <span className="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-[11px] font-bold text-slate-400">
                            Bs.
                        </span>
                        <input
                            type="number"
                            step="0.01"
                            min="0.01"
                            disabled={!canEdit}
                            value={draftStr}
                            onChange={(e) =>
                                setEditedPrices((prev) => ({ ...prev, [leg.id]: e.target.value }))
                            }
                            onKeyDown={(e) => e.key === 'Enter' && isDirty && handleSaveLeg(leg)}
                            className="w-full rounded-lg border border-slate-200 bg-white py-1.5 pr-8 pl-9 text-right text-xs font-extrabold tabular-nums text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                        />
                        <span className="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 text-[10px] text-slate-400">
                            /lt
                        </span>
                    </div>

                    {canEdit && isDirty && (
                        <button
                            type="button"
                            onClick={() => handleSaveLeg(leg)}
                            title="Guardar nuevo precio"
                            className="inline-flex items-center gap-1 rounded-lg bg-sky-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-sky-700"
                        >
                            <Check className="h-3.5 w-3.5" />
                        </button>
                    )}
                </div>
            </div>
        );
    };

    return (
        <AppLayout
            title="Control de Combustible · Tarifario por Tramo"
            subtitle="Tarifas referenciales por litro (Bs./lt) agrupadas por ruta comercial Ida ⇄ Vuelta"
        >
            <Head title="Tarifas Combustible" />

            {/* Sub-navigation + New Leg button */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/combustible/registro"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Flame className="h-3.5 w-3.5" />
                        Registro Combustible
                    </Link>
                    <Link
                        href="/app/combustible/tarifas"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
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
                    <button
                        type="button"
                        onClick={() => setNewOpen(true)}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-extrabold text-white shadow-xs hover:bg-sky-700"
                    >
                        <Plus className="h-4 w-4" />
                        Nuevo Tramo
                    </button>
                )}
            </div>

            {/* Historical protection alert */}
            <div className="mb-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-800 dark:border-amber-900/80 dark:bg-amber-950/40 dark:text-amber-200">
                <ShieldAlert className="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <div>
                    <strong>Protección histórica:</strong> Modificar el precio por litro aquí solo afecta a{' '}
                    <strong>nuevas recargas futuras</strong>. Los registros históricos de combustible mantienen su
                    tarifa y costo original congelados.
                </div>
            </div>

            {/* 4 KPIs */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Rutas Comerciales"
                    value={String(stats.rutas_count)}
                    subtext="Pares Ida ⇄ Vuelta agrupados"
                    tone="sky"
                    icon={<ArrowLeftRight className="h-5 w-5" />}
                />
                <KpiCard
                    label="Tramos ICAO"
                    value={String(stats.tramos_count)}
                    subtext="Tramos individuales configurados"
                    tone="indigo"
                    icon={<Plane className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ámbito"
                    value={`${stats.nacionales} Nac. · ${stats.internacionales} Int.`}
                    subtext="Tarifa estándar nacional: Bs. 10.74/lt"
                    tone="emerald"
                    icon={<Globe className="h-5 w-5" />}
                />
                <KpiCard
                    label="Precio Promedio"
                    value={`Bs. ${formatNumber(stats.avg_precio, 2)} / lt`}
                    subtext="Promedio entre tramos registrados"
                    tone="amber"
                    icon={<Tag className="h-5 w-5" />}
                />
            </section>

            {/* Filter bar */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-xl border border-slate-200 bg-white p-1 text-xs dark:border-slate-800 dark:bg-slate-900">
                    {(
                        [
                            ['all', 'Todas'],
                            ['nacional', 'Nacionales'],
                            ['internacional', 'Internacionales'],
                            ['alertas', 'Con alertas'],
                        ] as const
                    ).map(([k, lbl]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => setScope(k)}
                            className={cn(
                                'rounded-lg px-3 py-1.5 font-bold transition-colors',
                                scope === k
                                    ? 'bg-sky-600 text-white'
                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                            )}
                        >
                            {lbl}
                        </button>
                    ))}
                </div>

                <div className="relative">
                    <Search className="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Buscar ciudad, IATA o ICAO..."
                        className="w-60 rounded-xl border border-slate-200 bg-white py-2 pr-3 pl-9 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-800 dark:bg-slate-900 dark:text-white"
                    />
                </div>
            </div>

            {/* Grouped Cards Grid */}
            {filteredGrupos.length === 0 ? (
                <Card className="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                    No hay tarifas que coincidan con el filtro seleccionado.
                </Card>
            ) : (
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {filteredGrupos.map((g) => (
                        <Card key={g.ruta} className="p-4">
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                            {g.ruta}
                                        </h3>
                                        <span className="rounded-md bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                                            {g.iata}
                                        </span>
                                    </div>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <span
                                        className={cn(
                                            'rounded-md px-2 py-0.5 text-[10px] font-bold',
                                            g.es_nacional
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                        )}
                                    >
                                        {g.es_nacional ? 'Nacional' : 'Internacional'}
                                    </span>
                                    {g.has_mismatch && (
                                        <span className="inline-flex items-center gap-1 rounded-md bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                            <AlertTriangle className="h-3 w-3" />
                                            Precios distintos
                                        </span>
                                    )}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {g.ida && renderLegBox(g.ida, 'Tramo Ida')}
                                {g.vuelta ? (
                                    renderLegBox(g.vuelta, 'Tramo Retorno')
                                ) : (
                                    <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 p-4 text-center dark:border-slate-700">
                                        <p className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                            Sin tarifa de retorno
                                        </p>
                                        {canEdit && g.ida && (
                                            <button
                                                type="button"
                                                onClick={() => handleEqualize(g.ida!.id)}
                                                className="mt-2 inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-3 py-1 text-[11px] font-bold text-sky-700 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                                            >
                                                <Plus className="h-3 w-3" />
                                                Crear {g.ida.destino} → {g.ida.origen}
                                            </button>
                                        )}
                                    </div>
                                )}
                            </div>

                            {canEdit && g.has_mismatch && g.ida && (
                                <div className="mt-3 flex justify-end border-t border-slate-100 pt-2.5 dark:border-slate-800">
                                    <button
                                        type="button"
                                        onClick={() => handleEqualize(g.ida!.id)}
                                        className="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1 text-[11px] font-bold text-amber-800 hover:bg-amber-100 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300"
                                    >
                                        <ArrowLeftRight className="h-3 w-3" />
                                        Igualar retorno a Bs. {g.ida.precio_por_litro.toFixed(2)}
                                    </button>
                                </div>
                            )}
                        </Card>
                    ))}
                </div>
            )}

            {/* Modal Nuevo Tramo */}
            {newOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                Nuevo Tramo de Tarifa Combustible
                            </h3>
                            <button
                                type="button"
                                onClick={() => setNewOpen(false)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleCreateSubmit} className="space-y-3">
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Aeropuerto Origen (ICAO)
                                </label>
                                <select
                                    required
                                    value={newOri}
                                    onChange={(e) => setNewOri(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    <option value="">Seleccionar origen...</option>
                                    {airports.map((a) => (
                                        <option key={a.icao} value={a.icao}>
                                            {a.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Aeropuerto Destino (ICAO)
                                </label>
                                <select
                                    required
                                    value={newDst}
                                    onChange={(e) => setNewDst(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    <option value="">Seleccionar destino...</option>
                                    {airports
                                        .filter((a) => a.icao !== newOri)
                                        .map((a) => (
                                            <option key={a.icao} value={a.icao}>
                                                {a.label}
                                            </option>
                                        ))}
                                </select>
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Precio por Litro (Bs.)
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    value={newPrecio}
                                    onChange={(e) => setNewPrecio(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-right text-xs font-extrabold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    checked={newRetorno}
                                    onChange={(e) => setNewRetorno(e.target.checked)}
                                    className="rounded border-slate-300 text-sky-600"
                                />
                                Crear también tramo de retorno con la misma tarifa
                            </label>
                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setNewOpen(false)}
                                    className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    className="rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700"
                                >
                                    Guardar Tramo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
