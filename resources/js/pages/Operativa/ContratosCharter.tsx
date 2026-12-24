import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    Banknote,
    Building2,
    Calendar,
    CalendarClock,
    ClipboardList,
    Edit2,
    Plane,
    Plus,
    Search,
    Sparkles,
    Trash2,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { useTheme } from '@/hooks/useTheme';
import { cn, formatBs, formatNumber } from '@/lib/format';

interface CharterRow {
    id: number;
    numero_contrato: string;
    cliente: string;
    monto_total: number;
    fecha_contrato: string;
    fecha_fmt: string;
}

interface ChartPoint {
    name: string;
    contratos: number;
    monto: number;
}

interface ContratosCharterProps {
    canEdit: boolean;
    filters: {
        anio: string;
        q: string;
        years: number[];
    };
    kpis: {
        count: number;
        total_monto: number;
        ticket_promedio: number;
        clientes_unicos: number;
    };
    monthlyChart: ChartPoint[];
    topClientsChart: ChartPoint[];
    contratos: CharterRow[];
}

export default function OperativaContratosCharter(props: ContratosCharterProps) {
    const { canEdit, filters, kpis, monthlyChart, topClientsChart, contratos } = props;
    const { isDark } = useTheme();
    const axisStroke = isDark ? '#94a3b8' : '#64748b';
    const gridStroke = isDark ? '#1e293b' : '#e2e8f0';

    const [search, setSearch] = useState(filters.q);
    const [chartMode, setChartMode] = useState<'mensual' | 'clientes'>('mensual');

    // Create / Edit Modal
    const [modalOpen, setModalOpen] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [fNum, setFNum] = useState('');
    const [fCliente, setFCliente] = useState('');
    const [fMonto, setFMonto] = useState('');
    const [fFecha, setFFecha] = useState(() => new Date().toISOString().slice(0, 10));
    const [saving, setSaving] = useState(false);

    // Delete Modal
    const [deleteRow, setDeleteRow] = useState<CharterRow | null>(null);

    const applyFilter = (nextAnio: string, nextQ: string) => {
        const params: Record<string, string> = {};
        if (nextAnio !== 'todos') params.anio = nextAnio;
        if (nextQ.trim()) params.q = nextQ.trim();
        router.get('/app/operativa/contratos-charter', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const openCreate = () => {
        setEditId(null);
        setFNum('');
        setFCliente('');
        setFMonto('');
        setFFecha(new Date().toISOString().slice(0, 10));
        setModalOpen(true);
    };

    const openEdit = (c: CharterRow) => {
        setEditId(c.id);
        setFNum(c.numero_contrato);
        setFCliente(c.cliente);
        setFMonto(c.monto_total.toFixed(2));
        setFFecha(c.fecha_contrato);
        setModalOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (saving) return;
        setSaving(true);
        const payload = {
            numero_contrato: fNum.trim(),
            cliente: fCliente.trim(),
            monto_total: parseFloat(fMonto) || 0,
            fecha_contrato: fFecha,
        };
        if (editId) {
            router.put(`/app/operativa/contratos-charter/${editId}`, payload, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
                onFinish: () => setSaving(false),
            });
        } else {
            router.post('/app/operativa/contratos-charter', payload, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
                onFinish: () => setSaving(false),
            });
        }
    };

    const handleDelete = () => {
        if (!deleteRow) return;
        router.delete(`/app/operativa/contratos-charter/${deleteRow.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteRow(null),
        });
    };

    const activeChartData = chartMode === 'mensual' ? monthlyChart : topClientsChart;

    return (
        <AppLayout
            title="Gestión Operativa · Contratos Chárter"
            subtitle="Administración de contratos de vuelos chárter e ingresos contratados"
        >
            <Head title="Contratos Chárter" />

            {/* Sub-navigation + New CTA */}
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
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <CalendarClock className="h-3.5 w-3.5" />
                        Itinerarios y Programación
                    </Link>
                    <Link
                        href="/app/operativa/contratos-charter"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <ClipboardList className="h-3.5 w-3.5" />
                        Contratos Chárter
                    </Link>
                </div>

                {canEdit && (
                    <button
                        type="button"
                        onClick={openCreate}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-xs hover:bg-indigo-700"
                    >
                        <Plus className="h-4 w-4" />
                        Nuevo Contrato Chárter
                    </button>
                )}
            </div>

            {/* 4 KPI Cards */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Total Contratos"
                    value={formatNumber(kpis.count)}
                    subtext={filters.anio === 'todos' ? 'Histórico completo' : `Gestión ${filters.anio}`}
                    tone="indigo"
                    icon={<ClipboardList className="h-5 w-5" />}
                />
                <KpiCard
                    label="Monto Total Contratado"
                    value={formatBs(kpis.total_monto)}
                    subtext="Ingresos chárter consolidados"
                    tone="emerald"
                    icon={<Banknote className="h-5 w-5" />}
                />
                <KpiCard
                    label="Ticket Promedio"
                    value={formatBs(kpis.ticket_promedio)}
                    subtext="Promedio por contrato firmado"
                    tone="sky"
                    icon={<Sparkles className="h-5 w-5" />}
                />
                <KpiCard
                    label="Clientes Únicos"
                    value={formatNumber(kpis.clientes_unicos)}
                    subtext="Empresas e instituciones atendidas"
                    tone="amber"
                    icon={<Building2 className="h-5 w-5" />}
                />
            </section>

            {/* Recharts BarChart */}
            <Card className="mb-6">
                <CardHeader
                    title={
                        chartMode === 'mensual'
                            ? 'Ingresos Chárter por Mes'
                            : 'Top Clientes Chárter por Monto Contratado'
                    }
                    subtitle="Haz hover sobre las barras para ver contratos firmados y monto en Bolivianos"
                    icon={<ClipboardList className="h-4 w-4" />}
                    action={
                        <div className="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <button
                                type="button"
                                onClick={() => setChartMode('mensual')}
                                className={cn(
                                    'rounded-lg px-3 py-1 font-semibold',
                                    chartMode === 'mensual'
                                        ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                        : 'text-slate-500 dark:text-slate-400',
                                )}
                            >
                                Por Mes
                            </button>
                            <button
                                type="button"
                                onClick={() => setChartMode('clientes')}
                                className={cn(
                                    'rounded-lg px-3 py-1 font-semibold',
                                    chartMode === 'clientes'
                                        ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                        : 'text-slate-500 dark:text-slate-400',
                                )}
                            >
                                Top Clientes
                            </button>
                        </div>
                    }
                />
                {activeChartData.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500">Sin contratos en el período.</div>
                ) : (
                    <div className="h-[290px] w-full p-4">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={activeChartData} margin={{ top: 8, right: 16, left: 4, bottom: 0 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke={gridStroke} vertical={false} />
                                <XAxis
                                    dataKey="name"
                                    tick={{ fill: axisStroke, fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                />
                                <YAxis
                                    tick={{ fill: axisStroke, fontSize: 11 }}
                                    axisLine={false}
                                    tickLine={false}
                                    tickFormatter={(v) => formatBs(v, true).replace('Bs. ', '')}
                                    width={58}
                                />
                                <Tooltip
                                    content={({ active, payload }) => {
                                        if (!active || !payload?.length) return null;
                                        const pt = payload[0].payload as ChartPoint;
                                        return (
                                            <div className="min-w-[190px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900/95">
                                                <div className="font-extrabold text-slate-900 dark:text-white">
                                                    {pt.name}
                                                </div>
                                                <div className="mt-1.5 flex justify-between gap-4 tabular-nums">
                                                    <span className="text-indigo-600 dark:text-indigo-400">Monto</span>
                                                    <span className="font-bold">{formatBs(pt.monto)}</span>
                                                </div>
                                                <div className="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                                    {pt.contratos} contrato(s)
                                                </div>
                                            </div>
                                        );
                                    }}
                                />
                                <Bar
                                    dataKey="monto"
                                    name="Monto Contratado (Bs.)"
                                    fill="#6366f1"
                                    radius={[6, 6, 0, 0]}
                                    maxBarSize={42}
                                />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                )}
            </Card>

            {/* Table Card */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Registro de Contratos Chárter"
                    subtitle={`${contratos.length} contratos listados`}
                    icon={<ClipboardList className="h-4 w-4" />}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="inline-flex items-center gap-1.5">
                                <Calendar className="h-3.5 w-3.5 text-slate-400" />
                                <select
                                    value={filters.anio}
                                    onChange={(e) => applyFilter(e.target.value, search)}
                                    className="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    <option value="todos">Todos los años</option>
                                    {filters.years.map((y) => (
                                        <option key={y} value={String(y)}>
                                            Gestión {y}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && applyFilter(filters.anio, search)}
                                    placeholder="Contrato o cliente..."
                                    className="w-48 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>
                    }
                />

                {contratos.length === 0 ? (
                    <div className="p-10 text-center text-xs text-slate-500">
                        No se encontraron contratos chárter con los filtros actuales.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-max min-w-full border-collapse text-left text-xs">
                            <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                                <tr>
                                    <th className="whitespace-nowrap px-5 py-3">N° Contrato</th>
                                    <th className="whitespace-nowrap px-4 py-3">Cliente / Empresa</th>
                                    <th className="whitespace-nowrap px-4 py-3">Fecha Contrato</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Monto Total (Bs.)</th>
                                    <th className="whitespace-nowrap px-4 py-3 text-right">Participación</th>
                                    {canEdit && <th className="whitespace-nowrap px-5 py-3 text-right">Acciones</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 tabular-nums dark:divide-slate-800/70">
                                {contratos.map((c) => {
                                    const share = kpis.total_monto > 0 ? (c.monto_total / kpis.total_monto) * 100 : 0;
                                    return (
                                        <tr
                                            key={c.id}
                                            className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                        >
                                            <td className="whitespace-nowrap px-5 py-3 font-extrabold text-indigo-700 dark:text-indigo-400">
                                                {c.numero_contrato}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                                {c.cliente}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-300">
                                                {c.fecha_fmt}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right font-extrabold text-emerald-700 dark:text-emerald-400">
                                                {formatBs(c.monto_total)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-slate-500 dark:text-slate-400">
                                                {share.toFixed(1)}%
                                            </td>
                                            {canEdit && (
                                                <td className="whitespace-nowrap px-5 py-3 text-right">
                                                    <div className="inline-flex items-center gap-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEdit(c)}
                                                            title="Editar"
                                                            className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-sky-600 dark:hover:bg-slate-800"
                                                        >
                                                            <Edit2 className="h-3.5 w-3.5" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setDeleteRow(c)}
                                                            title="Eliminar"
                                                            className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60"
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </button>
                                                    </div>
                                                </td>
                                            )}
                                        </tr>
                                    );
                                })}
                            </tbody>
                            <tfoot className="border-t-2 border-slate-200 bg-slate-50 font-black tabular-nums text-slate-900 dark:border-slate-700 dark:bg-slate-800/80 dark:text-white">
                                <tr>
                                    <td colSpan={3} className="px-5 py-3 uppercase">
                                        Total ({contratos.length} contratos)
                                    </td>
                                    <td className="whitespace-nowrap px-4 py-3 text-right text-emerald-700 dark:text-emerald-400">
                                        {formatBs(kpis.total_monto)}
                                    </td>
                                    <td className="px-4 py-3 text-right">100.0%</td>
                                    {canEdit && <td />}
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                )}
            </Card>

            {/* Modal Crear / Editar Contrato */}
            {modalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                {editId ? 'Editar Contrato Chárter' : 'Nuevo Contrato Chárter'}
                            </h3>
                            <button
                                type="button"
                                onClick={() => setModalOpen(false)}
                                className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="space-y-3">
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Número de Contrato
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={fNum}
                                    onChange={(e) => setFNum(e.target.value)}
                                    placeholder="Ej. CONTRATO-2026-026"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Cliente / Empresa
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={fCliente}
                                    onChange={(e) => setFCliente(e.target.value)}
                                    placeholder="Ej. Minera San Cristóbal"
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Monto Total (Bs.)
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        required
                                        value={fMonto}
                                        onChange={(e) => setFMonto(e.target.value)}
                                        placeholder="0.00"
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-right text-xs font-extrabold tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Fecha Contrato
                                    </label>
                                    <input
                                        type="date"
                                        required
                                        value={fFecha}
                                        onChange={(e) => setFFecha(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                            </div>
                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setModalOpen(false)}
                                    className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={saving}
                                    className="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white hover:bg-indigo-700 disabled:opacity-50"
                                >
                                    {saving ? 'Guardando...' : editId ? 'Actualizar' : 'Guardar Contrato'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Modal Eliminar */}
            {deleteRow && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <h3 className="text-sm font-extrabold text-rose-600 dark:text-rose-400">
                            ¿Eliminar contrato {deleteRow.numero_contrato}?
                        </h3>
                        <p className="mt-2 text-xs text-slate-600 dark:text-slate-300">
                            Cliente: <strong>{deleteRow.cliente}</strong> · Monto:{' '}
                            <strong>{formatBs(deleteRow.monto_total)}</strong>. Esta acción no se puede deshacer.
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
