import { useEffect, useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Area,
    AreaChart,
    CartesianGrid,
    ReferenceLine,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    Database,
    DollarSign,
    Edit2,
    FileSpreadsheet,
    MapPin,
    Plus,
    Save,
    Search,
    Settings,
    ShieldAlert,
    Tag,
    Trash2,
    TrendingUp,
    Wrench,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatNumber } from '@/lib/format';

interface RegionalInfo {
    id: number;
    name: string;
    active_count: number;
}

interface CategoryInfo {
    id: number;
    name: string;
    currency: 'USD' | 'BOB';
}

interface ServiceInfo {
    id: number;
    name: string;
    service_category_id: number;
    category_name: string;
    unit_value: number;
    currency: 'USD' | 'BOB';
}

interface TarifaRow {
    service_id: number;
    service_name: string;
    category_id: number;
    category_name: string;
    activo: boolean;
    unit_price: number;
    currency: 'USD' | 'BOB';
    precio_variable: boolean;
    orden: number;
}

interface FxEntry {
    id: number;
    fecha: string;
    label: string;
    tipo_cambio: number;
    observaciones: string;
}

interface ConfiguracionProps {
    canEdit: boolean;
    initialTab: 'tarifas' | 'tipo_cambio' | 'catalogos';
    selectedRegionalId: number;
    regionals: RegionalInfo[];
    categories: CategoryInfo[];
    services: ServiceInfo[];
    tarifas: TarifaRow[];
    fxList: FxEntry[];
    tcFallback: string;
}

interface EditableTarifa {
    service_id: number;
    service_name: string;
    category_id: number;
    category_name: string;
    activo: boolean;
    unit_price: string;
    currency: 'USD' | 'BOB';
    precio_variable: boolean;
    orden: string;
}

function toEditableTarifas(tarifas: TarifaRow[]): EditableTarifa[] {
    return tarifas.map((t) => ({
        service_id: t.service_id,
        service_name: t.service_name,
        category_id: t.category_id,
        category_name: t.category_name,
        activo: t.activo,
        unit_price: String(t.unit_price),
        currency: t.currency,
        precio_variable: t.precio_variable,
        orden: String(t.orden),
    }));
}

export default function SatConfiguracion(props: ConfiguracionProps) {
    const {
        canEdit,
        initialTab,
        selectedRegionalId,
        regionals,
        categories,
        services,
        tarifas,
        fxList,
        tcFallback,
    } = props;

    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [activeTab, setActiveTab] = useState<'tarifas' | 'tipo_cambio' | 'catalogos'>(initialTab);

    // Tab 1: Tarifario
    const [tarifaRows, setTarifaRows] = useState<EditableTarifa[]>(() => toEditableTarifas(tarifas));
    const [tarifaSearch, setTarifaSearch] = useState<string>('');
    const [onlyActiveTarifas, setOnlyActiveTarifas] = useState<boolean>(true);
    const [tarifaDirty, setTarifaDirty] = useState<boolean>(false);
    const [savingTarifas, setSavingTarifas] = useState<boolean>(false);

    // Quick New Service modal
    const [quickOpen, setQuickOpen] = useState<boolean>(false);
    const [qName, setQName] = useState<string>('');
    const [qCatId, setQCatId] = useState<number>(categories[0]?.id ?? 1);
    const [qPrice, setQPrice] = useState<string>('0');
    const [qCurrency, setQCurrency] = useState<'USD' | 'BOB'>('USD');
    const [qVariable, setQVariable] = useState<boolean>(false);

    // Tab 2: FX
    const [fxFecha, setFxFecha] = useState<string>(() => new Date().toISOString().slice(0, 10));
    const [fxValor, setFxValor] = useState<string>(fxList[0] ? fxList[0].tipo_cambio.toFixed(4) : tcFallback);
    const [fxObs, setFxObs] = useState<string>('');
    const [fallbackInput, setFallbackInput] = useState<string>(tcFallback);
    const [fxSearch, setFxSearch] = useState<string>('');

    // Tab 3: Catalogos
    const [catSubTab, setCatSubTab] = useState<'servicios' | 'categorias' | 'regionales'>('servicios');
    const [srvId, setSrvId] = useState<number | null>(null);
    const [srvName, setSrvName] = useState<string>('');
    const [srvCatId, setSrvCatId] = useState<number>(categories[0]?.id ?? 1);
    const [srvUnit, setSrvUnit] = useState<string>('0');
    const [srvCurr, setSrvCurr] = useState<'USD' | 'BOB'>('USD');

    const [catId, setCatId] = useState<number | null>(null);
    const [catName, setCatName] = useState<string>('');
    const [catCurr, setCatCurr] = useState<'USD' | 'BOB'>('USD');

    const [regId, setRegId] = useState<number | null>(null);
    const [regName, setRegName] = useState<string>('');

    useEffect(() => {
        setTarifaRows(toEditableTarifas(tarifas));
        setTarifaDirty(false);
    }, [selectedRegionalId, tarifas]);

    useEffect(() => {
        setActiveTab(initialTab);
    }, [initialTab]);

    useEffect(() => {
        setFallbackInput(tcFallback);
    }, [tcFallback]);

    const currentRegional = useMemo(
        () => regionals.find((r) => r.id === selectedRegionalId),
        [regionals, selectedRegionalId],
    );

    const visibleTarifas = useMemo(() => {
        const q = tarifaSearch.trim().toLowerCase();
        return tarifaRows.filter((row) => {
            if (onlyActiveTarifas && !row.activo) return false;
            if (q && !row.service_name.toLowerCase().includes(q) && !row.category_name.toLowerCase().includes(q)) {
                return false;
            }
            return true;
        });
    }, [tarifaRows, tarifaSearch, onlyActiveTarifas]);

    const fxChartData = useMemo(() => [...fxList].reverse(), [fxList]);

    const filteredFx = useMemo(() => {
        const q = fxSearch.trim().toLowerCase();
        if (!q) return fxList;
        return fxList.filter(
            (fx) => fx.fecha.includes(q) || fx.observaciones.toLowerCase().includes(q) || String(fx.tipo_cambio).includes(q),
        );
    }, [fxList, fxSearch]);

    const selectRegional = (id: number) => {
        router.get(
            '/app/sat/configuracion',
            { regional: id, tab: 'tarifas' },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const updateTarifa = (serviceId: number, patch: Partial<EditableTarifa>) => {
        setTarifaRows((prev) => prev.map((r) => (r.service_id === serviceId ? { ...r, ...patch } : r)));
        setTarifaDirty(true);
    };

    const handleSaveTarifas = () => {
        if (!canEdit || savingTarifas) return;
        setSavingTarifas(true);
        router.post(
            '/app/sat/configuracion/tarifas',
            {
                regional_id: selectedRegionalId,
                rows: tarifaRows.map((r) => ({
                    service_id: r.service_id,
                    activo: r.activo,
                    unit_price: parseFloat(r.unit_price) || 0,
                    currency: r.currency,
                    precio_variable: r.precio_variable,
                    orden: parseInt(r.orden, 10) || r.service_id * 10,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingTarifas(false),
            },
        );
    };

    const handleQuickService = (e: React.FormEvent) => {
        e.preventDefault();
        if (!qName.trim()) return;
        router.post(
            '/app/sat/configuracion/servicio-rapido',
            {
                regional_id: selectedRegionalId,
                name: qName.trim(),
                service_category_id: qCatId,
                unit_price: parseFloat(qPrice) || 0,
                currency: qCurrency,
                precio_variable: qVariable,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setQName('');
                    setQPrice('0');
                    setQVariable(false);
                    setQuickOpen(false);
                },
            },
        );
    };

    const handleSaveFx = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(
            '/app/sat/configuracion/tipo-cambio',
            {
                fecha: fxFecha,
                tipo_cambio: parseFloat(fxValor) || 0,
                observaciones: fxObs.trim() || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => setFxObs(''),
            },
        );
    };

    const handleDeleteFx = (id: number) => {
        router.delete(`/app/sat/configuracion/tipo-cambio/${id}`, { preserveScroll: true });
    };

    const handleSaveFallback = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(
            '/app/sat/configuracion/tc-respaldo',
            { tc_fallback: parseFloat(fallbackInput) || 0 },
            { preserveScroll: true },
        );
    };

    const handleSaveService = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(
            '/app/sat/configuracion/servicio',
            {
                id: srvId,
                name: srvName.trim(),
                service_category_id: srvCatId,
                unit_value: parseFloat(srvUnit) || 0,
                currency: srvCurr,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSrvId(null);
                    setSrvName('');
                    setSrvUnit('0');
                },
            },
        );
    };

    const handleSaveCategory = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(
            '/app/sat/configuracion/categoria',
            { id: catId, name: catName.trim(), currency: catCurr },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setCatId(null);
                    setCatName('');
                },
            },
        );
    };

    const handleSaveRegional = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(
            '/app/sat/configuracion/regional',
            { id: regId, name: regName.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setRegId(null);
                    setRegName('');
                },
            },
        );
    };

    return (
        <AppLayout
            title="Servicios SAT · Configuración"
            subtitle="Tarifarios independientes por regional, evolución del tipo de cambio diario y catálogos maestros"
        >
            <Head title="Configuración SAT" />

            {/* Sub-navigation pills */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href={`/app/sat/registro-diario?regional=${selectedRegionalId}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Wrench className="h-3.5 w-3.5" />
                        Registro Diario
                    </Link>
                    <Link
                        href={`/app/sat/reporte-mensual?regional=${selectedRegionalId}`}
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <FileSpreadsheet className="h-3.5 w-3.5" />
                        Reporte Mensual
                    </Link>
                    <Link
                        href={`/app/sat/configuracion?regional=${selectedRegionalId}`}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <Settings className="h-3.5 w-3.5" />
                        Configuración SAT
                    </Link>
                </div>

                {/* Config internal tabs */}
                <div className="inline-flex rounded-2xl border border-slate-200 bg-slate-100/80 p-1 dark:border-slate-700 dark:bg-slate-800/80">
                    <button
                        type="button"
                        onClick={() => setActiveTab('tarifas')}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all',
                            activeTab === 'tarifas'
                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                        )}
                    >
                        <Tag className="h-3.5 w-3.5" />
                        Tarifario por Regional
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('tipo_cambio')}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all',
                            activeTab === 'tipo_cambio'
                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                        )}
                    >
                        <DollarSign className="h-3.5 w-3.5" />
                        Tipo de Cambio ({fxList.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('catalogos')}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all',
                            activeTab === 'catalogos'
                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                        )}
                    >
                        <Database className="h-3.5 w-3.5" />
                        Catálogos Maestros
                    </button>
                </div>
            </div>

            {/* =============================================================== */}
            {/* TAB 1: TARIFARIO POR REGIONAL                                   */}
            {/* =============================================================== */}
            {activeTab === 'tarifas' && (
                <div className="space-y-4">
                    {/* Historical protection notice */}
                    <div className="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-800 dark:border-amber-900/80 dark:bg-amber-950/40 dark:text-amber-200">
                        <ShieldAlert className="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <div>
                            <strong>Protección histórica activa:</strong> Cambiar precios o monedas en este tarifario{' '}
                            <strong>solo aplica a registros diarios nuevos</strong>. Los días históricos ya cargados
                            mantienen congelados sus precios, tipo de cambio e importes originales.
                        </div>
                    </div>

                    {/* Regional pills */}
                    <Card className="p-4">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <MapPin className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                                    Regional:
                                </span>
                                {regionals.map((r) => {
                                    const active = r.id === selectedRegionalId;
                                    return (
                                        <button
                                            key={r.id}
                                            type="button"
                                            onClick={() => selectRegional(r.id)}
                                            className={cn(
                                                'inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-bold transition-all',
                                                active
                                                    ? 'border-sky-600 bg-sky-600 text-white shadow-xs'
                                                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-sky-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                            )}
                                        >
                                            <span>{r.name}</span>
                                            <span
                                                className={cn(
                                                    'rounded-md px-1.5 py-0.5 text-[10px]',
                                                    active
                                                        ? 'bg-white/20 text-white'
                                                        : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                                )}
                                            >
                                                {r.active_count}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>

                            {canEdit && (
                                <div className="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setQuickOpen(true)}
                                        className="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 transition-colors hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                        Nuevo Servicio Rápido
                                    </button>
                                    <button
                                        type="button"
                                        disabled={savingTarifas}
                                        onClick={handleSaveTarifas}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-1.5 text-xs font-extrabold text-white shadow-xs transition-colors hover:bg-sky-700 disabled:opacity-60"
                                    >
                                        <Save className="h-3.5 w-3.5" />
                                        {savingTarifas ? 'Guardando...' : 'Guardar Tarifario'}
                                        {tarifaDirty && <span className="h-2 w-2 rounded-full bg-amber-300" />}
                                    </button>
                                </div>
                            )}
                        </div>
                    </Card>

                    {/* Tarifa Table */}
                    <Card className="overflow-hidden">
                        <CardHeader
                            title={`Servicios Configurados · ${currentRegional?.name ?? ''}`}
                            subtitle={`${tarifaRows.filter((r) => r.activo).length} servicios activos de ${tarifaRows.length} en catálogo`}
                            icon={<Tag className="h-4 w-4" />}
                            action={
                                <div className="flex flex-wrap items-center gap-2">
                                    <div className="relative">
                                        <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                        <input
                                            type="text"
                                            value={tarifaSearch}
                                            onChange={(e) => setTarifaSearch(e.target.value)}
                                            placeholder="Buscar servicio..."
                                            className="w-44 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                        />
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setOnlyActiveTarifas((v) => !v)}
                                        className={cn(
                                            'rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors',
                                            onlyActiveTarifas
                                                ? 'border-sky-600 bg-sky-600 text-white'
                                                : 'border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                        )}
                                    >
                                        {onlyActiveTarifas ? 'Solo Activos' : 'Mostrando Todos'}
                                    </button>
                                </div>
                            }
                        />
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                    <tr>
                                        <th className="w-16 px-4 py-2.5 text-center">Activo</th>
                                        <th className="px-3 py-2.5">Servicio / Categoría</th>
                                        <th className="w-36 px-3 py-2.5 text-right">Precio Unitario</th>
                                        <th className="w-28 px-3 py-2.5">Moneda</th>
                                        <th className="w-24 px-3 py-2.5 text-center">Variable</th>
                                        <th className="w-24 px-4 py-2.5 text-right">Orden</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 dark:divide-slate-800/70">
                                    {visibleTarifas.map((row) => (
                                        <tr
                                            key={row.service_id}
                                            className={cn(
                                                'transition-colors',
                                                row.activo
                                                    ? 'bg-white dark:bg-slate-900/80'
                                                    : 'bg-slate-50/50 opacity-65 dark:bg-slate-900/30',
                                            )}
                                        >
                                            <td className="px-4 py-2 text-center">
                                                <input
                                                    type="checkbox"
                                                    disabled={!canEdit}
                                                    checked={row.activo}
                                                    onChange={(e) =>
                                                        updateTarifa(row.service_id, { activo: e.target.checked })
                                                    }
                                                    className="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                                                />
                                            </td>
                                            <td className="px-3 py-2">
                                                <div className="font-semibold text-slate-900 dark:text-slate-100">
                                                    {row.service_name}
                                                </div>
                                                <div className="text-[10px] font-medium text-slate-500 dark:text-slate-400">
                                                    {row.category_name}
                                                </div>
                                            </td>
                                            <td className="px-3 py-2 text-right">
                                                <input
                                                    type="number"
                                                    step="0.0001"
                                                    min="0"
                                                    disabled={!canEdit}
                                                    value={row.unit_price}
                                                    onChange={(e) =>
                                                        updateTarifa(row.service_id, { unit_price: e.target.value })
                                                    }
                                                    className="w-28 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-right text-xs font-bold tabular-nums text-slate-900 focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                />
                                            </td>
                                            <td className="px-3 py-2">
                                                <select
                                                    disabled={!canEdit}
                                                    value={row.currency}
                                                    onChange={(e) =>
                                                        updateTarifa(row.service_id, {
                                                            currency: e.target.value as 'USD' | 'BOB',
                                                        })
                                                    }
                                                    className="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                >
                                                    <option value="USD">USD</option>
                                                    <option value="BOB">BOB</option>
                                                </select>
                                            </td>
                                            <td className="px-3 py-2 text-center">
                                                <input
                                                    type="checkbox"
                                                    disabled={!canEdit}
                                                    checked={row.precio_variable}
                                                    onChange={(e) =>
                                                        updateTarifa(row.service_id, {
                                                            precio_variable: e.target.checked,
                                                        })
                                                    }
                                                    className="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                                                />
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <input
                                                    type="number"
                                                    disabled={!canEdit}
                                                    value={row.orden}
                                                    onChange={(e) =>
                                                        updateTarifa(row.service_id, { orden: e.target.value })
                                                    }
                                                    className="w-16 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-right text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                </div>
            )}

            {/* =============================================================== */}
            {/* TAB 2: TIPO DE CAMBIO DIARIO + GRÁFICO EVOLUTIVO                */}
            {/* =============================================================== */}
            {activeTab === 'tipo_cambio' && (
                <div className="space-y-6">
                    <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                        {/* FX Evolution AreaChart */}
                        <Card className="xl:col-span-8">
                            <CardHeader
                                title="Evolución Histórica del Tipo de Cambio Diario (Bs./USD)"
                                subtitle={`Últimos ${fxChartData.length} registros · Referencia histórica oficial: Bs. 6.9600`}
                                icon={<TrendingUp className="h-4 w-4" />}
                            />
                            <div className="h-[320px] w-full p-4">
                                <ResponsiveContainer width="100%" height="100%">
                                    <AreaChart data={fxChartData} margin={{ top: 10, right: 16, left: 0, bottom: 0 }}>
                                        <defs>
                                            <linearGradient id="fxGrad" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="5%" stopColor="#8b5cf6" stopOpacity={0.35} />
                                                <stop offset="95%" stopColor="#8b5cf6" stopOpacity={0.02} />
                                            </linearGradient>
                                        </defs>
                                        <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                        <XAxis
                                            dataKey="label"
                                            tick={{ fill: axisStroke, fontSize: 11 }}
                                            axisLine={false}
                                            tickLine={false}
                                        />
                                        <YAxis
                                            domain={['dataMin - 0.4', 'dataMax + 0.4']}
                                            tick={{ fill: axisStroke, fontSize: 11 }}
                                            axisLine={false}
                                            tickLine={false}
                                            tickFormatter={(v) => Number(v).toFixed(2)}
                                            width={46}
                                        />
                                        <Tooltip
                                            content={({ active, payload }) => {
                                                if (!active || !payload?.length) return null;
                                                const pt = payload[0].payload as FxEntry;
                                                return (
                                                    <div className="rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                        <div className="font-bold text-slate-900 dark:text-white">
                                                            Fecha: {pt.fecha}
                                                        </div>
                                                        <div className="mt-1 text-sm font-black tabular-nums text-violet-600 dark:text-violet-400">
                                                            Bs. {pt.tipo_cambio.toFixed(4)} / USD
                                                        </div>
                                                        {pt.observaciones && (
                                                            <div className="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                                                {pt.observaciones}
                                                            </div>
                                                        )}
                                                    </div>
                                                );
                                            }}
                                        />
                                        <ReferenceLine
                                            y={6.96}
                                            stroke="#10b981"
                                            strokeDasharray="4 4"
                                            label={{
                                                value: '6.96',
                                                position: 'insideBottomRight',
                                                fill: '#10b981',
                                                fontSize: 10,
                                                fontWeight: 700,
                                            }}
                                        />
                                        <Area
                                            type="monotone"
                                            dataKey="tipo_cambio"
                                            name="TC Diario"
                                            stroke="#8b5cf6"
                                            strokeWidth={2.5}
                                            fill="url(#fxGrad)"
                                            dot={{ r: 2.5, fill: '#8b5cf6' }}
                                            activeDot={{ r: 5 }}
                                        />
                                    </AreaChart>
                                </ResponsiveContainer>
                            </div>
                        </Card>

                        {/* FX Forms */}
                        <div className="space-y-4 xl:col-span-4">
                            <Card className="p-4">
                                <h3 className="mb-3 text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                                    Registrar / Actualizar TC Diario
                                </h3>
                                <form onSubmit={handleSaveFx} className="space-y-3">
                                    <div>
                                        <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            Fecha
                                        </label>
                                        <input
                                            type="date"
                                            required
                                            disabled={!canEdit}
                                            value={fxFecha}
                                            onChange={(e) => setFxFecha(e.target.value)}
                                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                    </div>
                                    <div>
                                        <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            Tipo de Cambio (Bs. por 1 USD)
                                        </label>
                                        <input
                                            type="number"
                                            step="0.0001"
                                            min="0.0001"
                                            required
                                            disabled={!canEdit}
                                            value={fxValor}
                                            onChange={(e) => setFxValor(e.target.value)}
                                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-extrabold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                    </div>
                                    <div>
                                        <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            Observaciones
                                        </label>
                                        <input
                                            type="text"
                                            maxLength={255}
                                            disabled={!canEdit}
                                            value={fxObs}
                                            onChange={(e) => setFxObs(e.target.value)}
                                            placeholder="Ej. Tipo de cambio BCB / NAABOL"
                                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                    </div>
                                    {canEdit && (
                                        <button
                                            type="submit"
                                            className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-violet-600 px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-violet-700"
                                        >
                                            <Save className="h-3.5 w-3.5" />
                                            Guardar Tipo de Cambio
                                        </button>
                                    )}
                                </form>
                            </Card>

                            <Card className="p-4">
                                <h3 className="mb-2 text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                                    TC de Respaldo (Fallback)
                                </h3>
                                <p className="mb-3 text-[11px] text-slate-500 dark:text-slate-400">
                                    Se usa únicamente si no existe un TC diario previo en el historial.
                                </p>
                                <form onSubmit={handleSaveFallback} className="flex items-center gap-2">
                                    <input
                                        type="number"
                                        step="0.0001"
                                        min="0.0001"
                                        disabled={!canEdit}
                                        value={fallbackInput}
                                        onChange={(e) => setFallbackInput(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-extrabold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                    {canEdit && (
                                        <button
                                            type="submit"
                                            className="shrink-0 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-slate-700 dark:bg-sky-600 dark:hover:bg-sky-700"
                                        >
                                            Actualizar
                                        </button>
                                    )}
                                </form>
                            </Card>
                        </div>
                    </div>

                    {/* FX Table */}
                    <Card className="overflow-hidden">
                        <CardHeader
                            title="Historial de Tipos de Cambio Diarios"
                            subtitle={`${filteredFx.length} registros visibles`}
                            icon={<DollarSign className="h-4 w-4" />}
                            action={
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="text"
                                        value={fxSearch}
                                        onChange={(e) => setFxSearch(e.target.value)}
                                        placeholder="Buscar fecha o nota..."
                                        className="w-48 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                    />
                                </div>
                            }
                        />
                        <div className="max-h-[420px] overflow-auto">
                            <table className="w-full text-left text-xs">
                                <thead className="sticky top-0 border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400">
                                    <tr>
                                        <th className="px-4 py-2.5">Fecha</th>
                                        <th className="px-4 py-2.5 text-right">Tipo de Cambio</th>
                                        <th className="px-4 py-2.5">Observaciones</th>
                                        {canEdit && <th className="w-28 px-4 py-2.5 text-right">Acciones</th>}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                    {filteredFx.map((fx) => (
                                        <tr key={fx.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                            <td className="px-4 py-2 font-bold text-slate-900 dark:text-white">
                                                {fx.fecha}
                                            </td>
                                            <td className="px-4 py-2 text-right font-extrabold text-violet-700 dark:text-violet-400">
                                                Bs. {fx.tipo_cambio.toFixed(4)}
                                            </td>
                                            <td className="px-4 py-2 text-slate-500 dark:text-slate-400">
                                                {fx.observaciones || '—'}
                                            </td>
                                            {canEdit && (
                                                <td className="px-4 py-2 text-right">
                                                    <div className="inline-flex items-center gap-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setFxFecha(fx.fecha);
                                                                setFxValor(fx.tipo_cambio.toFixed(4));
                                                                setFxObs(fx.observaciones);
                                                            }}
                                                            title="Cargar para editar"
                                                            className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                        >
                                                            <Edit2 className="h-3.5 w-3.5" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDeleteFx(fx.id)}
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
                    </Card>
                </div>
            )}

            {/* =============================================================== */}
            {/* TAB 3: CATÁLOGOS MAESTROS                                       */}
            {/* =============================================================== */}
            {activeTab === 'catalogos' && (
                <div className="space-y-4">
                    <div className="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                        <button
                            type="button"
                            onClick={() => setCatSubTab('servicios')}
                            className={cn(
                                'rounded-lg px-3 py-1.5 text-xs font-bold',
                                catSubTab === 'servicios'
                                    ? 'bg-sky-600 text-white'
                                    : 'text-slate-600 dark:text-slate-300',
                            )}
                        >
                            Servicios ({services.length})
                        </button>
                        <button
                            type="button"
                            onClick={() => setCatSubTab('categorias')}
                            className={cn(
                                'rounded-lg px-3 py-1.5 text-xs font-bold',
                                catSubTab === 'categorias'
                                    ? 'bg-sky-600 text-white'
                                    : 'text-slate-600 dark:text-slate-300',
                            )}
                        >
                            Categorías ({categories.length})
                        </button>
                        <button
                            type="button"
                            onClick={() => setCatSubTab('regionales')}
                            className={cn(
                                'rounded-lg px-3 py-1.5 text-xs font-bold',
                                catSubTab === 'regionales'
                                    ? 'bg-sky-600 text-white'
                                    : 'text-slate-600 dark:text-slate-300',
                            )}
                        >
                            Regionales ({regionals.length})
                        </button>
                    </div>

                    {catSubTab === 'servicios' && (
                        <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                            {canEdit && (
                                <Card className="p-4 xl:col-span-4">
                                    <div className="mb-3 flex items-center justify-between">
                                        <h3 className="text-xs font-extrabold uppercase text-slate-800 dark:text-white">
                                            {srvId ? `Editar Servicio #${srvId}` : 'Nuevo Servicio en Catálogo'}
                                        </h3>
                                        {srvId && (
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setSrvId(null);
                                                    setSrvName('');
                                                    setSrvUnit('0');
                                                }}
                                                className="text-[11px] font-semibold text-slate-500 hover:underline"
                                            >
                                                Limpiar
                                            </button>
                                        )}
                                    </div>
                                    <form onSubmit={handleSaveService} className="space-y-3">
                                        <div>
                                            <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                Nombre
                                            </label>
                                            <input
                                                type="text"
                                                required
                                                value={srvName}
                                                onChange={(e) => setSrvName(e.target.value)}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                Categoría
                                            </label>
                                            <select
                                                value={srvCatId}
                                                onChange={(e) => setSrvCatId(Number(e.target.value))}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            >
                                                {categories.map((c) => (
                                                    <option key={c.id} value={c.id}>
                                                        {c.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="grid grid-cols-2 gap-2">
                                            <div>
                                                <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                    Valor Base
                                                </label>
                                                <input
                                                    type="number"
                                                    step="0.0001"
                                                    min="0"
                                                    value={srvUnit}
                                                    onChange={(e) => setSrvUnit(e.target.value)}
                                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                />
                                            </div>
                                            <div>
                                                <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                    Moneda
                                                </label>
                                                <select
                                                    value={srvCurr}
                                                    onChange={(e) => setSrvCurr(e.target.value as 'USD' | 'BOB')}
                                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                >
                                                    <option value="USD">USD</option>
                                                    <option value="BOB">BOB</option>
                                                </select>
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            className="w-full rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700"
                                        >
                                            {srvId ? 'Actualizar Servicio' : 'Crear Servicio'}
                                        </button>
                                    </form>
                                </Card>
                            )}
                            <Card className={cn('overflow-hidden', canEdit ? 'xl:col-span-8' : 'xl:col-span-12')}>
                                <div className="max-h-[520px] overflow-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="sticky top-0 border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400">
                                            <tr>
                                                <th className="px-4 py-2.5">Servicio</th>
                                                <th className="px-3 py-2.5">Categoría</th>
                                                <th className="px-3 py-2.5 text-right">Base</th>
                                                {canEdit && <th className="w-16 px-4 py-2.5 text-right">Edit</th>}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                            {services.map((s) => (
                                                <tr key={s.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                    <td className="px-4 py-2 font-semibold text-slate-900 dark:text-slate-100">
                                                        {s.name}
                                                    </td>
                                                    <td className="px-3 py-2 text-slate-500 dark:text-slate-400">
                                                        {s.category_name}
                                                    </td>
                                                    <td className="px-3 py-2 text-right font-bold">
                                                        {formatNumber(s.unit_value, 2)} {s.currency}
                                                    </td>
                                                    {canEdit && (
                                                        <td className="px-4 py-2 text-right">
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    setSrvId(s.id);
                                                                    setSrvName(s.name);
                                                                    setSrvCatId(s.service_category_id);
                                                                    setSrvUnit(String(s.unit_value));
                                                                    setSrvCurr(s.currency);
                                                                }}
                                                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                            >
                                                                <Edit2 className="h-3.5 w-3.5" />
                                                            </button>
                                                        </td>
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </Card>
                        </div>
                    )}

                    {catSubTab === 'categorias' && (
                        <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                            {canEdit && (
                                <Card className="p-4 xl:col-span-4">
                                    <h3 className="mb-3 text-xs font-extrabold uppercase text-slate-800 dark:text-white">
                                        {catId ? `Editar Categoría #${catId}` : 'Nueva Categoría'}
                                    </h3>
                                    <form onSubmit={handleSaveCategory} className="space-y-3">
                                        <div>
                                            <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                Nombre
                                            </label>
                                            <input
                                                type="text"
                                                required
                                                value={catName}
                                                onChange={(e) => setCatName(e.target.value)}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                Moneda Predeterminada
                                            </label>
                                            <select
                                                value={catCurr}
                                                onChange={(e) => setCatCurr(e.target.value as 'USD' | 'BOB')}
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            >
                                                <option value="USD">USD</option>
                                                <option value="BOB">BOB</option>
                                            </select>
                                        </div>
                                        <div className="flex gap-2">
                                            <button
                                                type="submit"
                                                className="flex-1 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700"
                                            >
                                                {catId ? 'Actualizar' : 'Crear Categoría'}
                                            </button>
                                            {catId && (
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        setCatId(null);
                                                        setCatName('');
                                                    }}
                                                    className="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold dark:border-slate-700"
                                                >
                                                    Cancelar
                                                </button>
                                            )}
                                        </div>
                                    </form>
                                </Card>
                            )}
                            <Card className={cn('overflow-hidden', canEdit ? 'xl:col-span-8' : 'xl:col-span-12')}>
                                <table className="w-full text-left text-xs">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400">
                                        <tr>
                                            <th className="px-4 py-2.5">ID</th>
                                            <th className="px-4 py-2.5">Categoría</th>
                                            <th className="px-4 py-2.5">Moneda</th>
                                            {canEdit && <th className="w-16 px-4 py-2.5 text-right">Edit</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/70">
                                        {categories.map((c) => (
                                            <tr key={c.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                <td className="px-4 py-2.5 text-slate-400">#{c.id}</td>
                                                <td className="px-4 py-2.5 font-bold text-slate-900 dark:text-white">
                                                    {c.name}
                                                </td>
                                                <td className="px-4 py-2.5 font-semibold">{c.currency}</td>
                                                {canEdit && (
                                                    <td className="px-4 py-2.5 text-right">
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setCatId(c.id);
                                                                setCatName(c.name);
                                                                setCatCurr(c.currency);
                                                            }}
                                                            className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                        >
                                                            <Edit2 className="h-3.5 w-3.5" />
                                                        </button>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </Card>
                        </div>
                    )}

                    {catSubTab === 'regionales' && (
                        <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                            {canEdit && (
                                <Card className="p-4 xl:col-span-4">
                                    <h3 className="mb-3 text-xs font-extrabold uppercase text-slate-800 dark:text-white">
                                        {regId ? `Editar Regional #${regId}` : 'Nueva Regional'}
                                    </h3>
                                    <form onSubmit={handleSaveRegional} className="space-y-3">
                                        <div>
                                            <label className="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                Nombre de Regional
                                            </label>
                                            <input
                                                type="text"
                                                required
                                                value={regName}
                                                onChange={(e) => setRegName(e.target.value)}
                                                placeholder="Ej. SUCRE"
                                                className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs uppercase dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            />
                                        </div>
                                        <div className="flex gap-2">
                                            <button
                                                type="submit"
                                                className="flex-1 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700"
                                            >
                                                {regId ? 'Actualizar' : 'Crear Regional'}
                                            </button>
                                            {regId && (
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        setRegId(null);
                                                        setRegName('');
                                                    }}
                                                    className="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold dark:border-slate-700"
                                                >
                                                    Cancelar
                                                </button>
                                            )}
                                        </div>
                                    </form>
                                </Card>
                            )}
                            <Card className={cn('overflow-hidden', canEdit ? 'xl:col-span-8' : 'xl:col-span-12')}>
                                <table className="w-full text-left text-xs">
                                    <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800 dark:text-slate-400">
                                        <tr>
                                            <th className="px-4 py-2.5">ID</th>
                                            <th className="px-4 py-2.5">Regional</th>
                                            <th className="px-4 py-2.5 text-right">Servicios Activos</th>
                                            {canEdit && <th className="w-16 px-4 py-2.5 text-right">Edit</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800/70">
                                        {regionals.map((r) => (
                                            <tr key={r.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                <td className="px-4 py-2.5 text-slate-400">#{r.id}</td>
                                                <td className="px-4 py-2.5 font-bold text-slate-900 dark:text-white">
                                                    {r.name}
                                                </td>
                                                <td className="px-4 py-2.5 text-right font-semibold">
                                                    {r.active_count}
                                                </td>
                                                {canEdit && (
                                                    <td className="px-4 py-2.5 text-right">
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setRegId(r.id);
                                                                setRegName(r.name);
                                                            }}
                                                            className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                        >
                                                            <Edit2 className="h-3.5 w-3.5" />
                                                        </button>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </Card>
                        </div>
                    )}
                </div>
            )}

            {/* Modal Nuevo Servicio Rápido */}
            {quickOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                Nuevo Servicio Rápido para {currentRegional?.name}
                            </h3>
                            <button
                                type="button"
                                onClick={() => setQuickOpen(false)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                        <form onSubmit={handleQuickService} className="space-y-3">
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Nombre del Servicio
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={qName}
                                    onChange={(e) => setQName(e.target.value)}
                                    placeholder="Ej. ESCALERA DE PASAJEROS..."
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Categoría
                                </label>
                                <select
                                    value={qCatId}
                                    onChange={(e) => setQCatId(Number(e.target.value))}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Precio Unitario
                                    </label>
                                    <input
                                        type="number"
                                        step="0.0001"
                                        min="0"
                                        required
                                        value={qPrice}
                                        onChange={(e) => setQPrice(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Moneda
                                    </label>
                                    <select
                                        value={qCurrency}
                                        onChange={(e) => setQCurrency(e.target.value as 'USD' | 'BOB')}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="USD">USD</option>
                                        <option value="BOB">BOB</option>
                                    </select>
                                </div>
                            </div>
                            <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    checked={qVariable}
                                    onChange={(e) => setQVariable(e.target.checked)}
                                    className="rounded border-slate-300 text-amber-600"
                                />
                                Precio variable (se ingresa manualmente cada día)
                            </label>
                            <div className="mt-4 flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setQuickOpen(false)}
                                    className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    className="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700"
                                >
                                    Crear y Activar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
