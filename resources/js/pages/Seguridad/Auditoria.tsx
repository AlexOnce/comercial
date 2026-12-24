import { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Code2,
    Columns2,
    Eye,
    FilePlus2,
    FilePenLine,
    FileX2,
    RotateCcw,
    Search,
    ShieldCheck,
    Users,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { cn, formatNumber } from '@/lib/format';

interface AuditRow {
    id: number;
    created_at_fmt: string;
    user_name: string;
    user_email: string | null;
    is_system: boolean;
    action: string;
    modulo: string;
    auditable_type: string;
    auditable_id: string | number | null;
    ip_address: string;
    user_agent: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    fields_count: number;
}

interface AuditoriaPageProps {
    filters: {
        action: 'all' | 'create' | 'update' | 'delete';
        modulo: string;
        user_id: string;
        desde: string;
        hasta: string;
        q: string;
    };
    kpis: {
        total: number;
        creates: number;
        updates: number;
        deletes: number;
    };
    logs: {
        data: AuditRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    modulosOptions: string[];
    usuariosOptions: { id: number; name: string; email: string }[];
}

const ACTION_META: Record<string, { label: string; cls: string }> = {
    create: {
        label: 'Creación',
        cls: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-900',
    },
    update: {
        label: 'Modificación',
        cls: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-900',
    },
    delete: {
        label: 'Eliminación',
        cls: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-900',
    },
};

function formatFieldValue(val: unknown): string {
    if (val === null || val === undefined) return '—';
    if (typeof val === 'boolean') return val ? 'true' : 'false';
    if (typeof val === 'object') return JSON.stringify(val);
    return String(val);
}

export default function SeguridadAuditoria({
    filters,
    kpis,
    logs,
    modulosOptions,
    usuariosOptions,
}: AuditoriaPageProps) {
    const [qInput, setQInput] = useState(filters.q);
    const [selectedLog, setSelectedLog] = useState<AuditRow | null>(null);
    const [modalView, setModalView] = useState<'diff' | 'json'>('diff');

    const applyFilter = (patch: Partial<AuditoriaPageProps['filters']> & { page?: number }) => {
        const merged = { ...filters, ...patch };
        const params: Record<string, string | number> = {};
        if (merged.action && merged.action !== 'all') params.action = merged.action;
        if (merged.modulo) params.modulo = merged.modulo;
        if (merged.user_id) params.user_id = merged.user_id;
        if (merged.desde) params.desde = merged.desde;
        if (merged.hasta) params.hasta = merged.hasta;
        if (merged.q) params.q = merged.q;
        if (patch.page && patch.page > 1) params.page = patch.page;

        router.get('/app/seguridad/auditoria', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const diffRows = useMemo(() => {
        if (!selectedLog) return [];
        const oldObj = selectedLog.old_values ?? {};
        const newObj = selectedLog.new_values ?? {};
        const keys = Array.from(new Set([...Object.keys(oldObj), ...Object.keys(newObj)]));
        return keys.map((key) => {
            const hasOld = Object.prototype.hasOwnProperty.call(oldObj, key);
            const hasNew = Object.prototype.hasOwnProperty.call(newObj, key);
            const oldStr = hasOld ? formatFieldValue(oldObj[key]) : '—';
            const newStr = hasNew ? formatFieldValue(newObj[key]) : '—';
            const changed = hasOld && hasNew && oldStr !== newStr;
            return { key, hasOld, hasNew, oldStr, newStr, changed };
        });
    }, [selectedLog]);

    return (
        <AppLayout
            title="Seguridad · Logs de Auditoría"
            subtitle="Bitácora inmutable de creaciones, modificaciones y eliminaciones del sistema"
        >
            <Head title="Logs de Auditoría" />

            {/* Sub-Nav Seguridad */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/seguridad/usuarios"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <Users className="h-3.5 w-3.5" />
                        Usuarios
                    </Link>
                    <Link
                        href="/app/seguridad/auditoria"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <ShieldCheck className="h-3.5 w-3.5" />
                        Logs de Auditoría
                    </Link>
                </div>

                <span className="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <ShieldCheck className="h-3.5 w-3.5 text-emerald-600 dark:text-emerald-400" />
                    Registro inmutable (solo lectura)
                </span>
            </div>

            {/* KPIs */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Eventos Auditados"
                    value={formatNumber(kpis.total)}
                    subtext="Total acorde al filtro activo"
                    tone="sky"
                    icon={<ShieldCheck className="h-4 w-4" />}
                />
                <KpiCard
                    label="Creaciones"
                    value={formatNumber(kpis.creates)}
                    subtext="Altas registradas"
                    tone="emerald"
                    icon={<FilePlus2 className="h-4 w-4" />}
                />
                <KpiCard
                    label="Modificaciones"
                    value={formatNumber(kpis.updates)}
                    subtext="Cambios con respaldo anterior/nuevo"
                    tone="amber"
                    icon={<FilePenLine className="h-4 w-4" />}
                />
                <KpiCard
                    label="Eliminaciones"
                    value={formatNumber(kpis.deletes)}
                    subtext="Bajas con instantánea previa"
                    tone="rose"
                    icon={<FileX2 className="h-4 w-4" />}
                />
            </section>

            {/* Filters Card */}
            <Card className="mb-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <div className="flex flex-wrap items-center gap-1.5">
                        {(
                            [
                                { key: 'all', label: 'Todas las acciones' },
                                { key: 'create', label: 'Creación' },
                                { key: 'update', label: 'Modificación' },
                                { key: 'delete', label: 'Eliminación' },
                            ] as const
                        ).map((a) => (
                            <button
                                key={a.key}
                                type="button"
                                onClick={() => applyFilter({ action: a.key, page: 1 })}
                                className={cn(
                                    'rounded-xl border px-3 py-1.5 text-xs font-bold transition-all',
                                    filters.action === a.key
                                        ? 'border-sky-600 bg-sky-600 text-white shadow-xs'
                                        : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                )}
                            >
                                {a.label}
                            </button>
                        ))}
                    </div>

                    <button
                        type="button"
                        onClick={() => {
                            setQInput('');
                            router.get('/app/seguridad/auditoria', {}, { replace: true });
                        }}
                        className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <RotateCcw className="h-3 w-3" />
                        Restablecer
                    </button>
                </div>

                <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500">Módulo</label>
                        <select
                            value={filters.modulo}
                            onChange={(e) => applyFilter({ modulo: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="">Todos los módulos</option>
                            {modulosOptions.map((m) => (
                                <option key={m} value={m}>
                                    {m}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500">Usuario</label>
                        <select
                            value={filters.user_id}
                            onChange={(e) => applyFilter({ user_id: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="">Todos</option>
                            <option value="system">Sistema / Seeder</option>
                            {usuariosOptions.map((u) => (
                                <option key={u.id} value={String(u.id)}>
                                    {u.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500">Desde</label>
                        <input
                            type="date"
                            value={filters.desde}
                            onChange={(e) => applyFilter({ desde: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500">Hasta</label>
                        <input
                            type="date"
                            value={filters.hasta}
                            onChange={(e) => applyFilter({ hasta: e.target.value, page: 1 })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500">Buscar</label>
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                value={qInput}
                                onChange={(e) => setQInput(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilter({ q: qInput, page: 1 })}
                                onBlur={() => qInput !== filters.q && applyFilter({ q: qInput, page: 1 })}
                                placeholder="ID, IP, usuario..."
                                className="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>
            </Card>

            {/* Audit Table */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Historial de Actividad"
                    subtitle={`Mostrando ${logs.from}–${logs.to} de ${formatNumber(logs.total)} eventos · Clic en cualquier fila para inspeccionar cambios`}
                    icon={<ShieldCheck className="h-4 w-4" />}
                />
                <div className="overflow-x-auto">
                    <table className="w-max min-w-full border-collapse text-left text-xs">
                        <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th className="whitespace-nowrap px-4 py-3">Fecha / Hora</th>
                                <th className="whitespace-nowrap px-3 py-3">Usuario</th>
                                <th className="whitespace-nowrap px-3 py-3">Acción</th>
                                <th className="whitespace-nowrap px-3 py-3">Módulo</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">ID Reg.</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Campos</th>
                                <th className="whitespace-nowrap px-3 py-3">IP</th>
                                <th className="whitespace-nowrap px-4 py-3 text-right">Detalle</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800/80">
                            {logs.data.length === 0 ? (
                                <tr>
                                    <td colSpan={8} className="px-4 py-10 text-center text-slate-500">
                                        No existen registros de auditoría para los filtros seleccionados.
                                    </td>
                                </tr>
                            ) : (
                                logs.data.map((row) => {
                                    const act = ACTION_META[row.action] ?? {
                                        label: row.action,
                                        cls: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300',
                                    };
                                    return (
                                        <tr
                                            key={row.id}
                                            onClick={() => {
                                                setSelectedLog(row);
                                                setModalView('diff');
                                            }}
                                            className="cursor-pointer transition-colors hover:bg-sky-50/50 dark:hover:bg-slate-800/50"
                                        >
                                            <td className="whitespace-nowrap px-4 py-2.5 font-mono text-[11px] font-semibold text-slate-700 tabular-nums dark:text-slate-300">
                                                {row.created_at_fmt}
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5">
                                                <span
                                                    className={cn(
                                                        'font-bold',
                                                        row.is_system
                                                            ? 'text-slate-400 italic'
                                                            : 'text-slate-900 dark:text-white',
                                                    )}
                                                >
                                                    {row.user_name}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5">
                                                <span
                                                    className={cn(
                                                        'inline-flex rounded-lg border px-2 py-0.5 text-[10px] font-bold',
                                                        act.cls,
                                                    )}
                                                >
                                                    {act.label}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 font-mono text-xs font-bold text-indigo-700 dark:text-indigo-300">
                                                {row.modulo}
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 text-right font-mono font-bold text-slate-700 tabular-nums dark:text-slate-200">
                                                #{row.auditable_id ?? '—'}
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 text-right text-[11px] text-slate-500 tabular-nums">
                                                {row.fields_count}
                                            </td>
                                            <td className="whitespace-nowrap px-3 py-2.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                                {row.ip_address}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-2.5 text-right">
                                                <button
                                                    type="button"
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        setSelectedLog(row);
                                                        setModalView('diff');
                                                    }}
                                                    className="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-bold text-slate-600 hover:border-sky-400 hover:text-sky-600 dark:border-slate-700 dark:text-slate-300"
                                                >
                                                    <Eye className="h-3 w-3" />
                                                    Ver
                                                </button>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Pagination */}
                {logs.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-xs dark:border-slate-800">
                        <span className="text-slate-500 dark:text-slate-400">
                            Página <strong className="text-slate-800 dark:text-white">{logs.current_page}</strong> de{' '}
                            <strong className="text-slate-800 dark:text-white">{logs.last_page}</strong> ·{' '}
                            {formatNumber(logs.total)} registros
                        </span>
                        <div className="inline-flex items-center gap-1.5">
                            <button
                                type="button"
                                disabled={logs.current_page <= 1}
                                onClick={() => applyFilter({ page: logs.current_page - 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <ChevronLeft className="h-3.5 w-3.5" />
                                Anterior
                            </button>
                            <button
                                type="button"
                                disabled={logs.current_page >= logs.last_page}
                                onClick={() => applyFilter({ page: logs.current_page + 1 })}
                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-40 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                Siguiente
                                <ChevronRight className="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                )}
            </Card>

            {/* Diff Inspection Modal */}
            {selectedLog && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        {/* Header */}
                        <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                        Auditoría #{selectedLog.id} · {selectedLog.modulo} #{selectedLog.auditable_id ?? '—'}
                                    </h3>
                                    <span
                                        className={cn(
                                            'rounded-lg border px-2 py-0.5 text-[10px] font-bold',
                                            (ACTION_META[selectedLog.action] ?? { cls: 'bg-slate-100 text-slate-700' }).cls,
                                        )}
                                    >
                                        {(ACTION_META[selectedLog.action] ?? { label: selectedLog.action }).label}
                                    </span>
                                </div>
                                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    {selectedLog.created_at_fmt} · {selectedLog.user_name}
                                    {selectedLog.user_email ? ` (${selectedLog.user_email})` : ''} · IP:{' '}
                                    <span className="font-mono">{selectedLog.ip_address}</span>
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <div className="inline-flex rounded-xl bg-slate-100 p-0.5 text-[11px] dark:bg-slate-800">
                                    <button
                                        type="button"
                                        onClick={() => setModalView('diff')}
                                        className={cn(
                                            'inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-bold',
                                            modalView === 'diff'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500',
                                        )}
                                    >
                                        <Columns2 className="h-3 w-3" />
                                        Comparativa
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setModalView('json')}
                                        className={cn(
                                            'inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-bold',
                                            modalView === 'json'
                                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                                : 'text-slate-500',
                                        )}
                                    >
                                        <Code2 className="h-3 w-3" />
                                        JSON
                                    </button>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setSelectedLog(null)}
                                    className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                                >
                                    <X className="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        {/* Body */}
                        <div className="flex-1 overflow-y-auto p-5">
                            {selectedLog.user_agent && (
                                <div className="mb-4 rounded-xl bg-slate-50 px-3 py-2 text-[11px] text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                                    <strong className="text-slate-700 dark:text-slate-200">Agente:</strong>{' '}
                                    {selectedLog.user_agent}
                                </div>
                            )}

                            {modalView === 'diff' ? (
                                <div className="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/70">
                                            <tr>
                                                <th className="px-3 py-2.5">Campo</th>
                                                <th className="px-3 py-2.5">Valor Anterior</th>
                                                <th className="px-3 py-2.5">Valor Nuevo</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                            {diffRows.length === 0 ? (
                                                <tr>
                                                    <td colSpan={3} className="px-3 py-6 text-center text-slate-400">
                                                        Sin detalles de campos registrados.
                                                    </td>
                                                </tr>
                                            ) : (
                                                diffRows.map((d) => (
                                                    <tr key={d.key} className="align-top">
                                                        <td className="whitespace-nowrap px-3 py-2 font-mono text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                                            {d.key}
                                                        </td>
                                                        <td
                                                            className={cn(
                                                                'px-3 py-2 font-mono text-[11px] break-all',
                                                                d.hasOld && (d.changed || !d.hasNew)
                                                                    ? 'bg-rose-50/70 text-rose-700 dark:bg-rose-950/30 dark:text-rose-300'
                                                                    : 'text-slate-500 dark:text-slate-400',
                                                            )}
                                                        >
                                                            {d.oldStr}
                                                        </td>
                                                        <td
                                                            className={cn(
                                                                'px-3 py-2 font-mono text-[11px] break-all',
                                                                d.hasNew && (d.changed || !d.hasOld)
                                                                    ? 'bg-emerald-50/70 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-300'
                                                                    : 'text-slate-500 dark:text-slate-400',
                                                            )}
                                                        >
                                                            {d.newStr}
                                                        </td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            ) : (
                                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <div>
                                        <div className="mb-1.5 text-[11px] font-bold uppercase text-rose-600 dark:text-rose-400">
                                            Valores Anteriores (old_values)
                                        </div>
                                        <pre className="max-h-96 overflow-auto rounded-xl border border-slate-200 bg-slate-50 p-3 font-mono text-[11px] text-slate-800 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200">
                                            {selectedLog.old_values
                                                ? JSON.stringify(selectedLog.old_values, null, 2)
                                                : 'null'}
                                        </pre>
                                    </div>
                                    <div>
                                        <div className="mb-1.5 text-[11px] font-bold uppercase text-emerald-600 dark:text-emerald-400">
                                            Valores Nuevos (new_values)
                                        </div>
                                        <pre className="max-h-96 overflow-auto rounded-xl border border-slate-200 bg-slate-50 p-3 font-mono text-[11px] text-slate-800 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200">
                                            {selectedLog.new_values
                                                ? JSON.stringify(selectedLog.new_values, null, 2)
                                                : 'null'}
                                        </pre>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
