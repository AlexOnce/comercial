import { formatBs, formatNumber, formatPct } from '@/lib/format';

interface TooltipPayloadItem {
    name?: string;
    value?: number | string;
    color?: string;
    dataKey?: string;
}

interface CustomTooltipProps {
    active?: boolean;
    payload?: TooltipPayloadItem[];
    label?: string | number;
    valueType?: 'bs' | 'pct' | 'number';
    extraLines?: (payload: TooltipPayloadItem[]) => string[];
}

export function ChartTooltip({
    active,
    payload,
    label,
    valueType = 'bs',
    extraLines,
}: CustomTooltipProps) {
    if (!active || !payload || payload.length === 0) {
        return null;
    }

    const fmt = (v: number | string | undefined) => {
        const num = Number(v ?? 0);
        if (valueType === 'pct') return formatPct(num);
        if (valueType === 'number') return formatNumber(num);
        return formatBs(num);
    };

    const extras = extraLines ? extraLines(payload) : [];

    return (
        <div className="min-w-[190px] rounded-xl border border-slate-200 bg-white/95 p-3 text-xs shadow-xl backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/95">
            {label !== undefined && (
                <div className="mb-2 border-b border-slate-100 pb-1.5 font-bold text-slate-900 dark:border-slate-800 dark:text-slate-100">
                    {label}
                </div>
            )}
            <div className="space-y-1.5">
                {payload.map((entry, idx) => (
                    <div key={`${entry.dataKey ?? idx}`} className="flex items-center justify-between gap-4">
                        <span className="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <span
                                className="h-2.5 w-2.5 shrink-0 rounded-full"
                                style={{ backgroundColor: entry.color || '#0284c7' }}
                            />
                            <span>{entry.name}</span>
                        </span>
                        <span className="font-bold tabular-nums text-slate-900 dark:text-white">
                            {fmt(entry.value)}
                        </span>
                    </div>
                ))}
            </div>
            {extras.length > 0 && (
                <div className="mt-2 space-y-0.5 border-t border-slate-100 pt-1.5 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    {extras.map((line, idx) => (
                        <div key={idx}>{line}</div>
                    ))}
                </div>
            )}
        </div>
    );
}
