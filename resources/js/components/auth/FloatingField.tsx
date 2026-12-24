import type { InputHTMLAttributes, ReactNode } from 'react';
import { cn } from '@/lib/format';

interface FloatingFieldProps extends Omit<InputHTMLAttributes<HTMLInputElement>, 'className'> {
    id: string;
    label: string;
    icon: ReactNode;
    rightElement?: ReactNode;
    error?: string;
}

/**
 * Campo de entrada oscuro estilo shadcn/Aceternity con haz inferior luminoso
 * al enfocar y contraste optimizado para fondos corporativos oscuros.
 */
export function FloatingField({ id, label, icon, rightElement, error, ...inputProps }: FloatingFieldProps) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="block text-[11px] font-bold tracking-wider text-slate-300 uppercase">
                {label}
            </label>

            <div className="group/field relative">
                <span className="pointer-events-none absolute top-1/2 left-3.5 z-10 -translate-y-1/2 text-slate-400 transition-colors group-focus-within/field:text-sky-400">
                    {icon}
                </span>

                <input
                    id={id}
                    {...inputProps}
                    className={cn(
                        'w-full rounded-xl border bg-[#040a17]/85 py-2.5 pl-10 text-sm font-medium text-white placeholder-slate-500 shadow-[inset_0_1px_2px_rgba(0,0,0,0.45)] transition-all duration-200 focus:bg-[#050d1e] focus:outline-none',
                        rightElement ? 'pr-11' : 'pr-4',
                        error
                            ? 'border-rose-500/60 focus:border-rose-400 focus:ring-3 focus:ring-rose-500/20'
                            : 'border-white/[0.11] hover:border-white/20 focus:border-sky-400/70 focus:ring-3 focus:ring-sky-400/15',
                    )}
                />

                {rightElement && (
                    <div className="absolute top-1/2 right-2.5 z-10 -translate-y-1/2">{rightElement}</div>
                )}

                {/* Aceternity Bottom Focus Light Beam */}
                <span
                    aria-hidden="true"
                    className={cn(
                        'pointer-events-none absolute inset-x-3 -bottom-px h-px bg-gradient-to-r from-transparent via-sky-400 to-transparent opacity-0 transition-opacity duration-300 group-focus-within/field:opacity-100',
                        error && 'via-rose-400',
                    )}
                />
            </div>

            {error && <p className="text-xs font-medium text-rose-400">{error}</p>}
        </div>
    );
}
