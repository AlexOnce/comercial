import type { ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { cn } from '@/lib/format';

interface CardProps {
    children: ReactNode;
    className?: string;
}

export function Card({ children, className }: CardProps) {
    return (
        <div
            className={cn(
                'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900/90',
                className,
            )}
        >
            {children}
        </div>
    );
}

interface CardHeaderProps {
    title: string;
    subtitle?: string;
    action?: ReactNode;
    icon?: ReactNode;
    className?: string;
}

export function CardHeader({ title, subtitle, action, icon, className }: CardHeaderProps) {
    return (
        <div
            className={cn(
                'flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800/80',
                className,
            )}
        >
            <div className="flex items-center gap-3">
                {icon && (
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                        {icon}
                    </div>
                )}
                <div>
                    <h3 className="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100">{title}</h3>
                    {subtitle && <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{subtitle}</p>}
                </div>
            </div>
            {action && <div className="flex items-center gap-2">{action}</div>}
        </div>
    );
}

interface KpiCardProps {
    label: string;
    value: string;
    subtext?: string;
    icon?: ReactNode;
    tone?: 'sky' | 'emerald' | 'amber' | 'rose' | 'indigo' | 'slate';
    href?: string;
    badge?: string;
}

const TONE_MAP: Record<NonNullable<KpiCardProps['tone']>, { iconBg: string; val: string; ring: string }> = {
    sky: {
        iconBg: 'bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400',
        val: 'text-slate-900 dark:text-white',
        ring: 'hover:border-sky-300 dark:hover:border-sky-800',
    },
    emerald: {
        iconBg: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400',
        val: 'text-emerald-700 dark:text-emerald-400',
        ring: 'hover:border-emerald-300 dark:hover:border-emerald-800',
    },
    amber: {
        iconBg: 'bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400',
        val: 'text-slate-900 dark:text-white',
        ring: 'hover:border-amber-300 dark:hover:border-amber-800',
    },
    rose: {
        iconBg: 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400',
        val: 'text-rose-700 dark:text-rose-400',
        ring: 'hover:border-rose-300 dark:hover:border-rose-800',
    },
    indigo: {
        iconBg: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400',
        val: 'text-slate-900 dark:text-white',
        ring: 'hover:border-indigo-300 dark:hover:border-indigo-800',
    },
    slate: {
        iconBg: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
        val: 'text-slate-900 dark:text-white',
        ring: 'hover:border-slate-300 dark:hover:border-slate-700',
    },
};

export function KpiCard({ label, value, subtext, icon, tone = 'sky', href, badge }: KpiCardProps) {
    const t = TONE_MAP[tone];
    const valueLength = value.length;
    const valueSizeClass =
        valueLength >= 17
            ? 'text-[17px] leading-snug'
            : valueLength >= 13
              ? 'text-[19px] leading-tight'
              : 'text-2xl leading-tight';

    const content = (
        <div
            className={cn(
                'group relative flex h-full flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition-all duration-150 dark:border-slate-800 dark:bg-slate-900/90',
                href && `${t.ring} hover:-translate-y-0.5 hover:shadow-md`,
            )}
        >
            <div>
                <div className="flex items-start justify-between gap-2">
                    <div className="min-w-0 flex-1">
                        <div className="flex flex-wrap items-center gap-1.5">
                            <p className="text-[11px] leading-snug font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                {label}
                            </p>
                            {badge && (
                                <span className="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    {badge}
                                </span>
                            )}
                        </div>
                    </div>
                    {icon && (
                        <div className={cn('flex h-8 w-8 shrink-0 items-center justify-center rounded-xl', t.iconBg)}>
                            {icon}
                        </div>
                    )}
                </div>
                <p
                    title={value}
                    className={cn(
                        'mt-2.5 break-words font-extrabold tracking-tight tabular-nums',
                        valueSizeClass,
                        t.val,
                    )}
                >
                    {value}
                </p>
            </div>
            {subtext && (
                <p className="mt-3 border-t border-slate-100 pt-2 text-xs leading-relaxed text-slate-500 dark:border-slate-800/80 dark:text-slate-400">
                    {subtext}
                </p>
            )}
        </div>
    );

    if (href) {
        if (href.startsWith('/app')) {
            return (
                <Link href={href} className="block h-full">
                    {content}
                </Link>
            );
        }
        return (
            <a href={href} className="block h-full">
                {content}
            </a>
        );
    }

    return content;
}
