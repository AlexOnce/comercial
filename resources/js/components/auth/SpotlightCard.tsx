import { useRef, type ReactNode } from 'react';
import { cn } from '@/lib/format';

interface SpotlightCardProps {
    children: ReactNode;
    className?: string;
}

/**
 * Tarjeta glassmorphism estilo Aceternity UI con borde luminoso superior
 * en degradado TAMep (azul-dorado) y halo interactivo reactivo al puntero.
 */
export function SpotlightCard({ children, className }: SpotlightCardProps) {
    const cardRef = useRef<HTMLDivElement>(null);

    const handlePointerMove = (e: React.PointerEvent<HTMLDivElement>) => {
        const el = cardRef.current;
        if (!el) return;
        const rect = el.getBoundingClientRect();
        el.style.setProperty('--cx', `${e.clientX - rect.left}px`);
        el.style.setProperty('--cy', `${e.clientY - rect.top}px`);
    };

    return (
        <div
            ref={cardRef}
            onPointerMove={handlePointerMove}
            style={{ ['--cx' as string]: '50%', ['--cy' as string]: '0px' }}
            className={cn(
                'group relative overflow-hidden rounded-3xl border border-white/[0.11] bg-[#091326]/78 p-6 shadow-[0_28px_80px_-16px_rgba(0,0,0,0.85),0_0_0_1px_rgba(56,189,248,0.06)] backdrop-blur-2xl transition-colors duration-300 hover:border-sky-400/25 sm:p-7',
                className,
            )}
        >
            {/* Luminous Top Accent Beam (TAMep Sky + Gold) */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-10 top-0 h-[1.5px] bg-gradient-to-r from-transparent via-sky-400/80 to-transparent"
            />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-24 top-0 h-[1.5px] bg-gradient-to-r from-transparent via-amber-300/75 to-transparent"
            />

            {/* Mouse-Reactive Subtle Inner Spotlight */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 group-hover:opacity-100"
                style={{
                    background:
                        'radial-gradient(280px circle at var(--cx) var(--cy), rgba(56, 189, 248, 0.1), transparent 70%)',
                }}
            />

            <div className="relative z-10">{children}</div>
        </div>
    );
}
