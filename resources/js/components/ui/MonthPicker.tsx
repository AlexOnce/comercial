import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/format';

const MONTHS = [
    { value: 1, label: 'Enero' },
    { value: 2, label: 'Febrero' },
    { value: 3, label: 'Marzo' },
    { value: 4, label: 'Abril' },
    { value: 5, label: 'Mayo' },
    { value: 6, label: 'Junio' },
    { value: 7, label: 'Julio' },
    { value: 8, label: 'Agosto' },
    { value: 9, label: 'Septiembre' },
    { value: 10, label: 'Octubre' },
    { value: 11, label: 'Noviembre' },
    { value: 12, label: 'Diciembre' },
] as const;

interface MonthPickerProps {
    value: string; // "YYYY-MM"
    onChange: (nextValue: string) => void;
    years?: number[];
    className?: string;
}

function parseYm(value: string): { year: number; month: number } {
    const match = /^(\d{4})-(\d{1,2})$/.exec((value || '').trim());
    if (match) {
        const y = Number(match[1]);
        const m = Math.min(12, Math.max(1, Number(match[2])));
        if (y >= 2000 && y <= 2100) {
            return { year: y, month: m };
        }
    }
    const now = new Date();
    return { year: now.getFullYear(), month: now.getMonth() + 1 };
}

function formatYm(year: number, month: number): string {
    return `${year}-${String(month).padStart(2, '0')}`;
}

export function MonthPicker({ value, onChange, years, className }: MonthPickerProps) {
    const { year, month } = parseYm(value);

    const yearSet = new Set<number>(years && years.length > 0 ? years : [year + 1, year, year - 1, year - 2]);
    yearSet.add(year);
    const sortedYears = Array.from(yearSet).sort((a, b) => b - a);

    const stepMonth = (delta: number) => {
        let nextM = month + delta;
        let nextY = year;
        if (nextM < 1) {
            nextM = 12;
            nextY -= 1;
        } else if (nextM > 12) {
            nextM = 1;
            nextY += 1;
        }
        onChange(formatYm(nextY, nextM));
    };

    return (
        <div
            className={cn(
                'inline-flex w-full items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-800',
                className,
            )}
        >
            <button
                type="button"
                onClick={() => stepMonth(-1)}
                title="Mes anterior"
                aria-label="Mes anterior"
                className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-white hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-white"
            >
                <ChevronLeft className="h-3.5 w-3.5" />
            </button>

            <select
                aria-label="Mes"
                value={month}
                onChange={(e) => onChange(formatYm(year, Number(e.target.value)))}
                className="min-w-0 flex-1 cursor-pointer rounded-lg border-0 bg-transparent px-1.5 py-1 text-xs font-bold text-slate-900 focus:ring-2 focus:ring-sky-500/30 focus:outline-none dark:bg-slate-800 dark:text-white"
            >
                {MONTHS.map((m) => (
                    <option key={m.value} value={m.value} className="bg-white text-slate-900 dark:bg-slate-900 dark:text-white">
                        {m.label}
                    </option>
                ))}
            </select>

            <span className="h-4 w-px shrink-0 bg-slate-200 dark:bg-slate-700" />

            <select
                aria-label="Año"
                value={year}
                onChange={(e) => onChange(formatYm(Number(e.target.value), month))}
                className="w-[68px] shrink-0 cursor-pointer rounded-lg border-0 bg-transparent px-1.5 py-1 text-xs font-bold text-slate-900 tabular-nums focus:ring-2 focus:ring-sky-500/30 focus:outline-none dark:bg-slate-800 dark:text-white"
            >
                {sortedYears.map((y) => (
                    <option key={y} value={y} className="bg-white text-slate-900 dark:bg-slate-900 dark:text-white">
                        {y}
                    </option>
                ))}
            </select>

            <button
                type="button"
                onClick={() => stepMonth(1)}
                title="Mes siguiente"
                aria-label="Mes siguiente"
                className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-white hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-white"
            >
                <ChevronRight className="h-3.5 w-3.5" />
            </button>
        </div>
    );
}
