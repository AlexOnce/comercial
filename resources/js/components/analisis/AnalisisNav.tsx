import type { ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { BarChart3, Calendar, FileSpreadsheet, Gauge, Plane, RotateCcw, Sparkles } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { cn } from '@/lib/format';

export type PeriodMode = 'day' | 'week' | 'month' | 'year' | 'range';

export interface BasePeriodFilters {
    modo: PeriodMode;
    dia: string;
    semana: string;
    mes: string;
    anio: number;
    desde: string;
    hasta: string;
    years: number[];
}

const NAV_TABS = [
    { key: 'kpis', label: 'KPIs', href: '/app/analisis/kpis', icon: BarChart3 },
    { key: 'ocupacion', label: 'Factor Ocupacional', href: '/app/analisis/ocupacion', icon: Gauge },
    { key: 'trafico', label: 'Tráfico y Tarifas', href: '/app/analisis/trafico-tarifas', icon: FileSpreadsheet },
    { key: 'especiales', label: 'Vuelos Especiales', href: '/app/analisis/especiales', icon: Sparkles },
    { key: 'charter', label: 'Vuelos Chárter', href: '/app/analisis/charter', icon: Plane },
] as const;

export function AnalisisNav({
    active,
    rangeLabel,
}: {
    active: (typeof NAV_TABS)[number]['key'];
    rangeLabel: { start: string; end: string };
}) {
    return (
        <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div className="inline-flex flex-wrap rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                {NAV_TABS.map((t) => {
                    const Icon = t.icon;
                    const isActive = t.key === active;
                    return (
                        <Link
                            key={t.key}
                            href={t.href}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs transition-colors',
                                isActive
                                    ? 'bg-sky-600 font-bold text-white shadow-xs'
                                    : 'font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            )}
                        >
                            <Icon className="h-3.5 w-3.5" />
                            {t.label}
                        </Link>
                    );
                })}
            </div>

            <div className="inline-flex items-center gap-2 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <Calendar className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                <span>
                    {rangeLabel.start} — {rangeLabel.end}
                </span>
            </div>
        </div>
    );
}

const MODE_OPTS: { key: PeriodMode; label: string }[] = [
    { key: 'month', label: 'Por Mes' },
    { key: 'year', label: 'Año Completo' },
    { key: 'week', label: 'Por Semana' },
    { key: 'day', label: 'Por Día' },
    { key: 'range', label: 'Rango' },
];

export function PeriodFilterBar({
    filters,
    onChange,
    onReset,
    extraFields,
}: {
    filters: BasePeriodFilters;
    onChange: (patch: Partial<BasePeriodFilters>) => void;
    onReset: () => void;
    extraFields?: ReactNode;
}) {
    return (
        <Card className="mb-6 p-4">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                <div className="flex flex-wrap items-center gap-1.5">
                    {MODE_OPTS.map((m) => (
                        <button
                            key={m.key}
                            type="button"
                            onClick={() => onChange({ modo: m.key })}
                            className={cn(
                                'rounded-xl border px-3 py-1.5 text-xs font-bold transition-all',
                                filters.modo === m.key
                                    ? 'border-sky-600 bg-sky-600 text-white shadow-xs'
                                    : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            )}
                        >
                            {m.label}
                        </button>
                    ))}
                </div>
                <button
                    type="button"
                    onClick={onReset}
                    className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    <RotateCcw className="h-3 w-3" />
                    Restablecer
                </button>
            </div>

            <div className="mt-3 flex flex-wrap items-end gap-3">
                <div className="min-w-[170px]">
                    <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                        {filters.modo === 'month' && 'Mes'}
                        {filters.modo === 'year' && 'Gestión / Año'}
                        {filters.modo === 'day' && 'Día'}
                        {filters.modo === 'week' && 'Semana (inicio)'}
                        {filters.modo === 'range' && 'Desde'}
                    </label>
                    {filters.modo === 'month' && (
                        <input
                            type="month"
                            value={filters.mes}
                            onChange={(e) => onChange({ mes: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    )}
                    {filters.modo === 'year' && (
                        <select
                            value={filters.anio}
                            onChange={(e) => onChange({ anio: Number(e.target.value) })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            {filters.years.map((y) => (
                                <option key={y} value={y}>
                                    Gestión {y}
                                </option>
                            ))}
                        </select>
                    )}
                    {filters.modo === 'day' && (
                        <input
                            type="date"
                            value={filters.dia}
                            onChange={(e) => onChange({ dia: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    )}
                    {filters.modo === 'week' && (
                        <input
                            type="date"
                            value={filters.semana}
                            onChange={(e) => onChange({ semana: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    )}
                    {filters.modo === 'range' && (
                        <input
                            type="date"
                            value={filters.desde}
                            onChange={(e) => onChange({ desde: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    )}
                </div>

                {filters.modo === 'range' && (
                    <div className="min-w-[170px]">
                        <label className="mb-1 block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                            Hasta
                        </label>
                        <input
                            type="date"
                            value={filters.hasta}
                            onChange={(e) => onChange({ hasta: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        />
                    </div>
                )}

                {extraFields}
            </div>
        </Card>
    );
}
