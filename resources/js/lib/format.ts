import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function formatBs(value: number, compact = false): string {
    const n = Number(value || 0);
    if (compact) {
        const abs = Math.abs(n);
        const sign = n < 0 ? '-' : '';
        if (abs >= 1_000_000) return `${sign}Bs. ${(abs / 1_000_000).toFixed(2)}M`;
        if (abs >= 1_000) return `${sign}Bs. ${(abs / 1_000).toFixed(1)}k`;
    }
    return (
        'Bs. ' +
        n.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
    );
}

export function formatNumber(value: number, decimals = 0): string {
    return Number(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

export function formatPct(value: number, decimals = 1): string {
    return `${Number(value || 0).toFixed(decimals)}%`;
}
