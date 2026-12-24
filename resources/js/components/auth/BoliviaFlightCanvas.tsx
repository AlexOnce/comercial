import { useEffect, useRef } from 'react';

interface AirportNode {
    code: string;
    city: string;
    x: number;
    y: number;
    hub?: boolean;
    labelPos: 'left' | 'right' | 'top' | 'bottom';
    delay: string;
}

interface FlightArc {
    id: string;
    d: string;
    duration: string;
    begin: string;
    gold?: boolean;
}

/**
 * Coordenadas panorámicas estilizadas (viewBox 1440 x 900) que distribuyen las 6
 * bases operativas de TAMep en Bolivia alrededor de la tarjeta central para que
 * las rutas aéreas animadas sean plenamente visibles a ambos lados en escritorio.
 */
const AIRPORTS: AirportNode[] = [
    { code: 'CIJ', city: 'Cobija', x: 245, y: 155, labelPos: 'left', delay: '0s' },
    { code: 'GYA', city: 'Guayaramerín', x: 1175, y: 165, labelPos: 'right', delay: '0.9s' },
    { code: 'TDD', city: 'Trinidad', x: 1095, y: 415, labelPos: 'right', delay: '1.6s' },
    { code: 'LPB', city: 'La Paz', x: 225, y: 495, hub: true, labelPos: 'left', delay: '0.4s' },
    { code: 'CBB', city: 'Cochabamba', x: 525, y: 690, hub: true, labelPos: 'bottom', delay: '1.2s' },
    { code: 'VVI', city: 'Santa Cruz', x: 1190, y: 695, hub: true, labelPos: 'right', delay: '2.0s' },
];

const FLIGHT_ARCS: FlightArc[] = [
    // Corredor troncal La Paz ↔ Cochabamba ↔ Santa Cruz
    { id: 'arc-lpb-cbb', d: 'M 225 495 Q 340 655 525 690', duration: '6.5s', begin: '0s', gold: true },
    { id: 'arc-cbb-vvi', d: 'M 525 690 Q 860 760 1190 695', duration: '7.2s', begin: '0.8s', gold: true },
    { id: 'arc-lpb-vvi', d: 'M 225 495 Q 715 845 1190 695', duration: '9.5s', begin: '2.1s' },
    // Corredor amazónico Norte (Cobija · Trinidad · Guayaramerín)
    { id: 'arc-lpb-cij', d: 'M 225 495 Q 145 315 245 155', duration: '6.8s', begin: '0.4s' },
    { id: 'arc-cij-gya', d: 'M 245 155 Q 710 40 1175 165', duration: '9.2s', begin: '1.3s', gold: true },
    { id: 'arc-gya-tdd', d: 'M 1175 165 Q 1215 300 1095 415', duration: '5.6s', begin: '2.4s' },
    { id: 'arc-tdd-vvi', d: 'M 1095 415 Q 1235 545 1190 695', duration: '6.0s', begin: '1.0s' },
    // Conexiones transversales
    { id: 'arc-cij-vvi', d: 'M 245 155 Q 815 220 1190 695', duration: '11.0s', begin: '3.0s' },
    { id: 'arc-cbb-tdd', d: 'M 525 690 Q 875 595 1095 415', duration: '7.8s', begin: '1.7s' },
    { id: 'arc-lpb-tdd', d: 'M 225 495 Q 645 280 1095 415', duration: '8.8s', begin: '3.6s' },
];

export function BoliviaFlightCanvas() {
    const containerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const el = containerRef.current;
        if (!el) return;

        const handleMove = (e: PointerEvent) => {
            const rect = el.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            el.style.setProperty('--mx', `${x.toFixed(2)}%`);
            el.style.setProperty('--my', `${y.toFixed(2)}%`);
        };

        window.addEventListener('pointermove', handleMove, { passive: true });
        return () => window.removeEventListener('pointermove', handleMove);
    }, []);

    return (
        <div
            ref={containerRef}
            aria-hidden="true"
            style={{ ['--mx' as string]: '50%', ['--my' as string]: '42%' }}
            className="pointer-events-none fixed inset-0 overflow-hidden bg-[#040917]"
        >
            {/* Base Deep Corporate Aviation Gradient */}
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_85%_70%_at_50%_0%,#0e224f_0%,#061024_52%,#030712_100%)]" />

            {/* Architectural Coordinate Dot Grid */}
            <div
                className="absolute inset-0 opacity-[0.22]"
                style={{
                    backgroundImage: 'radial-gradient(rgba(148, 163, 184, 0.55) 1px, transparent 1px)',
                    backgroundSize: '30px 30px',
                    maskImage: 'radial-gradient(ellipse 85% 80% at 50% 50%, black 45%, transparent 100%)',
                    WebkitMaskImage: 'radial-gradient(ellipse 85% 80% at 50% 50%, black 45%, transparent 100%)',
                }}
            />

            {/* Aceternity Dual Animated Ambient Spotlights */}
            <div className="animate-auth-spotlight absolute -top-40 -left-32 h-[540px] w-[620px] rounded-full bg-[radial-gradient(circle,rgba(14,165,233,0.22)_0%,rgba(29,78,216,0.08)_45%,transparent_72%)] blur-2xl" />
            <div className="animate-auth-spotlight-slow absolute -right-32 -bottom-44 h-[520px] w-[620px] rounded-full bg-[radial-gradient(circle,rgba(245,196,0,0.14)_0%,rgba(59,130,246,0.09)_45%,transparent_72%)] blur-2xl" />

            {/* Interactive Mouse-Tracking Spotlight */}
            <div
                className="absolute inset-0 transition-opacity duration-300"
                style={{
                    background:
                        'radial-gradient(520px circle at var(--mx) var(--my), rgba(56, 189, 248, 0.13), rgba(245, 196, 0, 0.03) 40%, transparent 72%)',
                }}
            />

            {/* Bolivia Airspace Network SVG (LPB · CBB · VVI · CIJ · TDD · GYA) */}
            <svg
                viewBox="0 0 1440 900"
                preserveAspectRatio="xMidYMid slice"
                className="absolute inset-0 h-full w-full opacity-90"
            >
                <defs>
                    <linearGradient id="routeSkyGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stopColor="#38bdf8" stopOpacity="0.18" />
                        <stop offset="50%" stopColor="#38bdf8" stopOpacity="0.65" />
                        <stop offset="100%" stopColor="#818cf8" stopOpacity="0.22" />
                    </linearGradient>
                    <linearGradient id="routeGoldGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stopColor="#38bdf8" stopOpacity="0.2" />
                        <stop offset="50%" stopColor="#f5c400" stopOpacity="0.65" />
                        <stop offset="100%" stopColor="#38bdf8" stopOpacity="0.2" />
                    </linearGradient>
                    <filter id="glowSoft" x="-50%" y="-50%" width="200%" height="200%">
                        <feGaussianBlur stdDeviation="3.5" result="blur" />
                        <feMerge>
                            <feMergeNode in="blur" />
                            <feMergeNode in="SourceGraphic" />
                        </feMerge>
                    </filter>
                </defs>

                {/* Faint Radar Concentric Range Rings */}
                <g stroke="rgba(56, 189, 248, 0.08)" fill="none" strokeWidth="1">
                    <circle cx="720" cy="450" r="210" strokeDasharray="4 8" />
                    <circle cx="720" cy="450" r="370" strokeDasharray="3 10" />
                    <circle cx="720" cy="450" r="540" strokeDasharray="2 12" />
                    <line x1="720" y1="60" x2="720" y2="840" stroke="rgba(56, 189, 248, 0.04)" />
                    <line x1="120" y1="450" x2="1320" y2="450" stroke="rgba(56, 189, 248, 0.04)" />
                </g>

                {/* Stylized Bolivia Airspace Corridor Silhouette */}
                <path
                    d="M 195 125 L 430 95 L 910 85 L 1225 140 L 1285 450 L 1235 745 L 870 815 L 455 775 L 170 535 L 155 290 Z"
                    fill="rgba(14, 34, 79, 0.14)"
                    stroke="rgba(56, 189, 248, 0.1)"
                    strokeWidth="1.2"
                    strokeDasharray="6 8"
                />

                {/* Animated Curved Flight Arcs & Moving Aircraft Pulses */}
                {FLIGHT_ARCS.map((arc) => (
                    <g key={arc.id}>
                        {/* Base subtle track */}
                        <path
                            id={arc.id}
                            d={arc.d}
                            fill="none"
                            stroke={arc.gold ? 'url(#routeGoldGrad)' : 'url(#routeSkyGrad)'}
                            strokeWidth="1.35"
                            strokeDasharray="5 7"
                            className="animate-auth-route"
                        />

                        {/* Gliding Luminous Aircraft Trail */}
                        <circle
                            r={arc.gold ? 3.2 : 2.6}
                            fill={arc.gold ? '#f5c400' : '#38bdf8'}
                            filter="url(#glowSoft)"
                        >
                            <animateMotion dur={arc.duration} begin={arc.begin} repeatCount="indefinite" rotate="auto">
                                <mpath href={`#${arc.id}`} />
                            </animateMotion>
                        </circle>
                        <circle
                            r={arc.gold ? 6.5 : 5.5}
                            fill={arc.gold ? 'rgba(245, 196, 0, 0.24)' : 'rgba(56, 189, 248, 0.24)'}
                        >
                            <animateMotion dur={arc.duration} begin={arc.begin} repeatCount="indefinite">
                                <mpath href={`#${arc.id}`} />
                            </animateMotion>
                        </circle>
                    </g>
                ))}

                {/* 6 Airport Beacon Nodes with IATA Tags */}
                {AIRPORTS.map((ap) => {
                    const labelOffset =
                        ap.labelPos === 'left'
                            ? { dx: -16, dy: 4, anchor: 'end' as const }
                            : ap.labelPos === 'right'
                              ? { dx: 16, dy: 4, anchor: 'start' as const }
                              : ap.labelPos === 'top'
                                ? { dx: 0, dy: -18, anchor: 'middle' as const }
                                : { dx: 0, dy: 24, anchor: 'middle' as const };

                    return (
                        <g key={ap.code}>
                            {/* Expanding Radar Pulse Ring */}
                            <circle
                                cx={ap.x}
                                cy={ap.y}
                                r={ap.hub ? 8 : 6}
                                fill="none"
                                stroke={ap.hub ? '#f5c400' : '#38bdf8'}
                                strokeWidth="1.4"
                                className="animate-auth-beacon"
                                style={{ animationDelay: ap.delay }}
                            />

                            {/* Outer halo */}
                            <circle
                                cx={ap.x}
                                cy={ap.y}
                                r={ap.hub ? 7 : 5.5}
                                fill={ap.hub ? 'rgba(245, 196, 0, 0.16)' : 'rgba(56, 189, 248, 0.16)'}
                                stroke={ap.hub ? 'rgba(245, 196, 0, 0.55)' : 'rgba(56, 189, 248, 0.55)'}
                                strokeWidth="1"
                            />

                            {/* Core beacon dot */}
                            <circle
                                cx={ap.x}
                                cy={ap.y}
                                r={ap.hub ? 3.2 : 2.5}
                                fill={ap.hub ? '#f5c400' : '#38bdf8'}
                                filter="url(#glowSoft)"
                            />

                            {/* IATA Code + City */}
                            <text
                                x={ap.x + labelOffset.dx}
                                y={ap.y + labelOffset.dy}
                                textAnchor={labelOffset.anchor}
                                className="select-none font-mono text-[13px] font-bold tracking-wider"
                                fill={ap.hub ? '#fef08a' : '#bae6fd'}
                            >
                                {ap.code}
                            </text>
                            <text
                                x={ap.x + labelOffset.dx}
                                y={ap.y + labelOffset.dy + 14}
                                textAnchor={labelOffset.anchor}
                                className="select-none font-sans text-[10px] font-medium tracking-wide"
                                fill="rgba(148, 163, 184, 0.72)"
                            >
                                {ap.city}
                            </text>
                        </g>
                    );
                })}
            </svg>

            {/* Subtle Radial Vignette for Crisp Center Card Contrast */}
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_55%_55%_at_50%_50%,rgba(4,9,23,0.45)_0%,rgba(4,9,23,0.12)_55%,rgba(2,6,18,0.68)_100%)]" />
        </div>
    );
}
