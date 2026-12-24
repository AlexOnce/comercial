import { useEffect, useState, type ReactNode } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarClock,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    ExternalLink,
    FileSpreadsheet,
    Flame,
    Globe,
    LayoutDashboard,
    LogOut,
    Menu,
    Monitor,
    Moon,
    Package,
    Plane,
    Route as RouteIcon,
    Settings,
    ShieldCheck,
    Sparkles,
    Sun,
    Users,
    Wrench,
    X,
} from 'lucide-react';
import type { SharedPageProps } from '@/types';
import { useTheme } from '@/hooks/useTheme';
import { cn } from '@/lib/format';

interface NavItem {
    label: string;
    href: string;
    icon: ReactNode;
    inertia?: boolean;
    badge?: string;
}

interface NavGroup {
    title: string;
    show: boolean;
    items: NavItem[];
}

interface AppLayoutProps {
    title: string;
    subtitle?: string;
    actions?: ReactNode;
    children: ReactNode;
}

const ROLE_LABELS: Record<string, string> = {
    admin: 'Administrador',
    operador_comercial: 'Comercial',
    operador_combustible: 'Combustible',
    operador_carga: 'Carga',
    operador_charter: 'Chárter',
    operador_sat: 'Servicios SAT',
    consulta: 'Consulta',
    revisor: 'Revisor',
};

export function AppLayout({ title, subtitle, actions, children }: AppLayoutProps) {
    const { props, url } = usePage<SharedPageProps>();
    const { auth, assets, flash } = props;
    const { mode, setMode, isDark } = useTheme();
    const [collapsed, setCollapsed] = useState<boolean>(() => {
        if (typeof window === 'undefined') return false;
        return window.localStorage.getItem('tamep_sidebar_collapsed') === '1';
    });
    const [mobileOpen, setMobileOpen] = useState(false);

    const toggleCollapsed = () => {
        setCollapsed((prev) => {
            const next = !prev;
            try {
                window.localStorage.setItem('tamep_sidebar_collapsed', next ? '1' : '0');
            } catch {
                // ignore storage errors
            }
            return next;
        });
    };

    const perms = auth.user?.permissions;

    const navGroups: NavGroup[] = [
        {
            title: 'Principal',
            show: true,
            items: [
                {
                    label: 'Inicio',
                    href: '/app',
                    icon: <LayoutDashboard className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Análisis y KPIs',
            show: Boolean(perms?.comercial || perms?.operaciones),
            items: [
                {
                    label: 'KPIs',
                    href: '/app/analisis/kpis',
                    icon: <BarChart3 className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Factor Ocupacional',
                    href: '/app/analisis/ocupacion',
                    icon: <Users className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Tráfico y Tarifas',
                    href: '/app/analisis/trafico-tarifas',
                    icon: <FileSpreadsheet className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Vuelos Especiales',
                    href: '/app/analisis/especiales',
                    icon: <Sparkles className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Vuelos Chárter',
                    href: '/app/analisis/charter',
                    icon: <Plane className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Gestión Operativa',
            show: Boolean(perms?.operaciones),
            items: [
                {
                    label: 'Vuelos',
                    href: '/app/operativa/vuelos',
                    icon: <Plane className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Itinerarios y Programación',
                    href: '/app/operativa/itinerarios',
                    icon: <CalendarClock className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Contratos Chárter',
                    href: '/app/operativa/contratos-charter',
                    icon: <ClipboardList className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Control de Pasajeros',
            show: Boolean(perms?.comercial),
            items: [
                {
                    label: 'Registro Pasajeros',
                    href: '/app/pasajeros/registro',
                    icon: <Users className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Reporte Pasajeros',
                    href: '/app/pasajeros/reporte',
                    icon: <BarChart3 className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Control de Combustible',
            show: Boolean(perms?.combustible),
            items: [
                {
                    label: 'Registro Combustible',
                    href: '/app/combustible/registro',
                    icon: <Flame className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Tarifas Combustible',
                    href: '/app/combustible/tarifas',
                    icon: <Settings className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Reporte Combustible',
                    href: '/app/combustible/reporte',
                    icon: <BarChart3 className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Control de Carga',
            show: Boolean(perms?.carga),
            items: [
                {
                    label: 'Registro de Carga',
                    href: '/app/carga/registro',
                    icon: <Package className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Reporte Carga',
                    href: '/app/carga/reporte',
                    icon: <BarChart3 className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Servicios SAT',
            show: Boolean(perms?.sat),
            items: [
                {
                    label: 'Registro Diario',
                    href: '/app/sat/registro-diario',
                    icon: <Wrench className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Reporte Mensual',
                    href: '/app/sat/reporte-mensual',
                    icon: <FileSpreadsheet className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Arrendamientos NAABOL',
                    href: '/app/arrendamientos-naabol',
                    icon: <Building2 className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Configuración SAT',
                    href: '/app/sat/configuracion',
                    icon: <Settings className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Configuración Comercial',
            show: Boolean(perms?.configuracion),
            items: [
                {
                    label: 'Rutas',
                    href: '/app/configuracion/rutas',
                    icon: <RouteIcon className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Matriz Tarifaria',
                    href: '/app/configuracion/matriz-tarifaria',
                    icon: <FileSpreadsheet className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
        {
            title: 'Seguridad',
            show: Boolean(perms?.seguridad),
            items: [
                {
                    label: 'Usuarios',
                    href: '/app/seguridad/usuarios',
                    icon: <Users className="h-4 w-4" />,
                    inertia: true,
                },
                {
                    label: 'Logs de Auditoría',
                    href: '/app/seguridad/auditoria',
                    icon: <ShieldCheck className="h-4 w-4" />,
                    inertia: true,
                },
            ],
        },
    ];

    const isItemActive = (href: string) => {
        const cleanUrl = url.split('?')[0];
        return cleanUrl === href;
    };

    const activeGroupTitle =
        navGroups.find((g) => g.items.some((i) => isItemActive(i.href)))?.title ?? 'Principal';

    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>(() => {
        const initial: Record<string, boolean> = {};
        try {
            const saved = typeof window !== 'undefined' ? window.localStorage.getItem('tamep_sidebar_groups') : null;
            if (saved) {
                Object.assign(initial, JSON.parse(saved));
            }
        } catch {
            // ignore
        }
        for (const g of navGroups) {
            if (initial[g.title] === undefined) {
                initial[g.title] = true;
            }
        }
        initial[activeGroupTitle] = true;
        return initial;
    });

    useEffect(() => {
        setOpenGroups((prev) => (prev[activeGroupTitle] ? prev : { ...prev, [activeGroupTitle]: true }));
    }, [activeGroupTitle]);

    const toggleGroup = (titleKey: string) => {
        setOpenGroups((prev) => {
            const next = { ...prev, [titleKey]: !(prev[titleKey] ?? true) };
            try {
                window.localStorage.setItem('tamep_sidebar_groups', JSON.stringify(next));
            } catch {
                // ignore
            }
            return next;
        });
    };

    const renderSidebarBody = (isMobile = false) => {
        const isCompact = collapsed && !isMobile;

        return (
            <div className="flex h-full flex-col overflow-x-hidden">
                {/* Brand */}
                <div className="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-3.5 dark:border-slate-800">
                    <Link
                        href="/app"
                        className={cn(
                            'flex min-w-0 items-center gap-2.5 overflow-hidden transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]',
                            isCompact ? 'pointer-events-none w-0 opacity-0' : 'w-auto opacity-100',
                        )}
                    >
                        <img
                            src={isDark ? assets.logoDark : assets.logoLight}
                            alt="Logo TAMep"
                            className="h-8 w-auto shrink-0 object-contain"
                        />
                        <div className="min-w-0 leading-tight">
                            <span className="block truncate text-xs font-extrabold tracking-wide text-slate-900 dark:text-white">
                                COMERCIAL
                            </span>
                        </div>
                    </Link>

                    {isMobile ? (
                        <button
                            type="button"
                            onClick={() => setMobileOpen(false)}
                            className="shrink-0 rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                        >
                            <X className="h-5 w-5" />
                        </button>
                    ) : (
                        <button
                            type="button"
                            onClick={toggleCollapsed}
                            title={collapsed ? 'Expandir menú' : 'Colapsar menú'}
                            aria-label={collapsed ? 'Expandir menú' : 'Colapsar menú'}
                            className={cn(
                                'hidden shrink-0 cursor-pointer items-center justify-center rounded-xl transition-all duration-200 lg:inline-flex',
                                isCompact
                                    ? 'mx-auto h-10 w-10 bg-sky-50 text-sky-600 hover:bg-sky-100 dark:bg-sky-950/60 dark:text-sky-400 dark:hover:bg-sky-900/60'
                                    : 'h-8 w-8 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200',
                            )}
                        >
                            {collapsed ? <ChevronRight className="h-4 w-4" /> : <ChevronLeft className="h-4 w-4" />}
                        </button>
                    )}
                </div>

                {/* Navigation */}
                <nav
                    className={cn(
                        'sidebar-scroll flex-1 overscroll-contain scroll-smooth overflow-x-hidden overflow-y-auto py-3',
                        isCompact ? 'space-y-1 px-3' : 'space-y-2.5 px-3',
                    )}
                >
                    {navGroups
                        .filter((g) => g.show)
                        .map((group, gIdx) => {
                            const isOpen = isCompact ? true : (openGroups[group.title] ?? true);
                            const isSinglePrincipal = group.title === 'Principal';

                            return (
                                <div key={group.title}>
                                    {!isCompact && !isSinglePrincipal && (
                                        <button
                                            type="button"
                                            onClick={() => toggleGroup(group.title)}
                                            className="group/hdr mb-1 flex w-full cursor-pointer items-center justify-between rounded-lg px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 transition-colors hover:bg-slate-100/70 hover:text-slate-600 dark:text-slate-500 dark:hover:bg-slate-800/50 dark:hover:text-slate-300"
                                        >
                                            <span className="truncate">{group.title}</span>
                                            <ChevronDown
                                                className={cn(
                                                    'h-3 w-3 shrink-0 transition-transform duration-200',
                                                    isOpen ? 'rotate-0' : '-rotate-90',
                                                )}
                                            />
                                        </button>
                                    )}

                                    {isCompact && gIdx > 0 && (
                                        <div className="mx-auto my-2 h-px w-6 bg-slate-200/90 dark:bg-slate-800" />
                                    )}

                                    <div
                                        className={cn(
                                            'grid transition-[grid-template-rows,opacity] duration-200 ease-out',
                                            isOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0',
                                        )}
                                    >
                                        <div className="overflow-hidden">
                                            <div className={isCompact ? 'space-y-1' : 'space-y-0.5 pb-1'}>
                                                {group.items.map((item) => {
                                                    const active = isItemActive(item.href);
                                                    const classes = cn(
                                                        'group flex h-9 items-center rounded-xl text-[13px] font-medium transition-colors duration-150',
                                                        active
                                                            ? 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'
                                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white',
                                                        isCompact ? 'w-11 justify-center px-0' : 'w-full gap-2.5 px-2.5',
                                                    );

                                                    const inner = (
                                                        <>
                                                            <span className="flex h-4 w-4 shrink-0 items-center justify-center">
                                                                {item.icon}
                                                            </span>
                                                            {!isCompact && (
                                                                <span className="min-w-0 flex-1 truncate">{item.label}</span>
                                                            )}
                                                            {!isCompact && item.badge && (
                                                                <span
                                                                    className={cn(
                                                                        'shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-bold',
                                                                        active
                                                                            ? 'bg-white/20 text-white'
                                                                            : 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
                                                                    )}
                                                                >
                                                                    {item.badge}
                                                                </span>
                                                            )}
                                                            {!isCompact && !item.inertia && (
                                                                <ExternalLink className="h-3 w-3 shrink-0 opacity-0 transition-opacity group-hover:opacity-60" />
                                                            )}
                                                        </>
                                                    );

                                                    if (item.inertia) {
                                                        return (
                                                            <Link
                                                                key={item.href}
                                                                href={item.href}
                                                                title={isCompact ? item.label : undefined}
                                                                onClick={() => setMobileOpen(false)}
                                                                className={classes}
                                                            >
                                                                {inner}
                                                            </Link>
                                                        );
                                                    }

                                                    return (
                                                        <a
                                                            key={item.href}
                                                            href={item.href}
                                                            title={isCompact ? item.label : undefined}
                                                            className={classes}
                                                        >
                                                            {inner}
                                                        </a>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                </nav>

                {/* Footer actions */}
                <div className="shrink-0 space-y-2 border-t border-slate-200 p-3 dark:border-slate-800">
                    {isMobile && (
                        <Link
                            href="/"
                            onClick={() => setMobileOpen(false)}
                            className="flex h-10 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <Globe className="h-4 w-4 shrink-0" />
                            <span>Portal Público</span>
                        </Link>
                    )}
                    <button
                        type="button"
                        onClick={() => router.post('/logout')}
                        className={cn(
                            'flex h-10 cursor-pointer items-center justify-center rounded-xl border border-rose-200/80 bg-rose-50/70 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-950/70',
                            isCompact ? 'mx-auto w-11 p-0' : 'w-full gap-2 px-3',
                        )}
                        title="Cerrar sesión"
                    >
                        <LogOut className="h-4 w-4 shrink-0" />
                        {!isCompact && <span>Cerrar Sesión</span>}
                    </button>
                </div>
            </div>
        );
    };

    return (
        <div className="flex min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            {/* Desktop Sidebar */}
            <aside
                className={cn(
                    'hidden shrink-0 overflow-x-hidden border-r border-slate-200 bg-white transition-[width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-[width] lg:sticky lg:top-0 lg:block lg:h-screen dark:border-slate-800 dark:bg-slate-900',
                    collapsed ? 'w-[70px]' : 'w-[258px]',
                )}
            >
                {renderSidebarBody(false)}
            </aside>

            {/* Mobile Drawer */}
            {mobileOpen && (
                <div className="fixed inset-0 z-50 flex lg:hidden">
                    <div
                        className="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"
                        onClick={() => setMobileOpen(false)}
                    />
                    <aside className="relative z-10 h-full w-72 bg-white shadow-2xl dark:bg-slate-900">
                        {renderSidebarBody(true)}
                    </aside>
                </div>
            )}

            {/* Main area */}
            <div className="flex min-w-0 flex-1 flex-col">
                {/* Topbar */}
                <header className="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200/80 bg-white/85 px-4 backdrop-blur-md sm:px-6 dark:border-slate-800/80 dark:bg-slate-900/85">
                    <div className="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            onClick={() => setMobileOpen(true)}
                            className="inline-flex rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            <Menu className="h-5 w-5" />
                        </button>
                        <div className="min-w-0">
                            <h1 className="truncate text-base font-extrabold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                                {title}
                            </h1>
                            {subtitle && (
                                <p className="hidden truncate text-xs text-slate-500 sm:block dark:text-slate-400">
                                    {subtitle}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                        <Link
                            href="/"
                            title="Ir al Portal Público"
                            className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 sm:px-3 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            <Globe className="h-3.5 w-3.5 shrink-0" />
                            <span className="hidden sm:inline">Portal Público</span>
                        </Link>

                        {/* Theme Switcher */}
                        <div className="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 dark:border-slate-700 dark:bg-slate-800/80">
                            <button
                                type="button"
                                onClick={() => setMode('light')}
                                title="Modo claro"
                                className={cn(
                                    'rounded-lg p-1.5 transition-colors',
                                    mode === 'light'
                                        ? 'bg-white text-amber-500 shadow-xs dark:bg-slate-700'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                )}
                            >
                                <Sun className="h-3.5 w-3.5" />
                            </button>
                            <button
                                type="button"
                                onClick={() => setMode('dark')}
                                title="Modo oscuro"
                                className={cn(
                                    'rounded-lg p-1.5 transition-colors',
                                    mode === 'dark'
                                        ? 'bg-slate-900 text-sky-400 shadow-xs'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                )}
                            >
                                <Moon className="h-3.5 w-3.5" />
                            </button>
                            <button
                                type="button"
                                onClick={() => setMode('system')}
                                title="Tema del sistema"
                                className={cn(
                                    'rounded-lg p-1.5 transition-colors',
                                    mode === 'system'
                                        ? 'bg-white text-sky-600 shadow-xs dark:bg-slate-700 dark:text-sky-400'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400',
                                )}
                            >
                                <Monitor className="h-3.5 w-3.5" />
                            </button>
                        </div>

                        {/* User Chip + Logout */}
                        {auth.user && (
                            <div className="hidden items-center gap-2.5 border-l border-slate-200 pl-3 sm:flex dark:border-slate-700">
                                <div className="flex h-8 w-8 items-center justify-center rounded-full bg-sky-600 text-xs font-extrabold text-white">
                                    {auth.user.name.slice(0, 2).toUpperCase()}
                                </div>
                                <div className="leading-tight">
                                    <div className="max-w-[130px] truncate text-xs font-bold text-slate-800 dark:text-slate-100">
                                        {auth.user.name}
                                    </div>
                                    <div className="text-[10px] font-medium text-slate-500 dark:text-slate-400">
                                        {ROLE_LABELS[auth.user.role] ?? auth.user.role}
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => router.post('/logout')}
                                    title="Cerrar sesión"
                                    aria-label="Cerrar sesión"
                                    className="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/50 dark:hover:text-rose-400"
                                >
                                    <LogOut className="h-4 w-4" />
                                </button>
                            </div>
                        )}
                    </div>
                </header>

                {/* Page Content */}
                <main className="mx-auto w-full max-w-[1600px] flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    {flash?.success && (
                        <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300">
                            {flash.success}
                        </div>
                    )}
                    {flash?.error && (
                        <div className="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300">
                            {flash.error}
                        </div>
                    )}
                    {actions && <div className="mb-5 flex flex-wrap items-center justify-end gap-2">{actions}</div>}
                    {children}
                </main>
            </div>
        </div>
    );
}
