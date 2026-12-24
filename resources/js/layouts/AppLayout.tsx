import { useState, type ReactNode } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarClock,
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
    const [collapsed, setCollapsed] = useState(false);
    const [mobileOpen, setMobileOpen] = useState(false);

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
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Factor Ocupacional',
                    href: '/app/analisis/ocupacion',
                    icon: <Users className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
                {
                    label: 'Tráfico y Tarifas',
                    href: '/app/analisis/trafico-tarifas',
                    icon: <FileSpreadsheet className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
                {
                    label: 'Vuelos Especiales',
                    href: '/app/analisis/especiales',
                    icon: <Sparkles className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
                {
                    label: 'Vuelos Chárter',
                    href: '/app/analisis/charter',
                    icon: <Plane className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Itinerarios y Programación',
                    href: '/app/operativa/itinerarios',
                    icon: <CalendarClock className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
                {
                    label: 'Contratos Chárter',
                    href: '/app/operativa/contratos-charter',
                    icon: <ClipboardList className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Reporte Pasajeros',
                    href: '/app/pasajeros/reporte',
                    icon: <BarChart3 className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Tarifas Combustible',
                    href: '/app/combustible/tarifas',
                    icon: <Settings className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
                {
                    label: 'Reporte Combustible',
                    href: '/app/combustible/reporte',
                    icon: <BarChart3 className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Reporte Carga',
                    href: '/app/carga/reporte',
                    icon: <BarChart3 className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Reporte Mensual',
                    href: '/app/sat/reporte-mensual',
                    icon: <FileSpreadsheet className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
                {
                    label: 'Arrendamientos NAABOL',
                    href: '/app/arrendamientos-naabol',
                    icon: <Building2 className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
                {
                    label: 'Configuración SAT',
                    href: '/app/sat/configuracion',
                    icon: <Settings className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Matriz Tarifaria',
                    href: '/app/configuracion/matriz-tarifaria',
                    icon: <FileSpreadsheet className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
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
                    badge: 'React',
                },
                {
                    label: 'Logs de Auditoría',
                    href: '/app/seguridad/auditoria',
                    icon: <ShieldCheck className="h-4 w-4" />,
                    inertia: true,
                    badge: 'React',
                },
            ],
        },
    ];

    const isItemActive = (href: string) => {
        const cleanUrl = url.split('?')[0];
        return cleanUrl === href;
    };

    const renderSidebarBody = (isMobile = false) => (
        <div className="flex h-full flex-col">
            {/* Brand */}
            <div className="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-4 dark:border-slate-800">
                <Link href="/app" className="flex items-center gap-2.5 overflow-hidden">
                    <img
                        src={isDark ? assets.logoDark : assets.logoLight}
                        alt="Logo TAMep"
                        className="h-8 w-auto shrink-0 object-contain"
                    />
                    {(!collapsed || isMobile) && (
                        <div className="min-w-0 leading-tight">
                            <span className="block truncate text-xs font-extrabold tracking-wide text-slate-900 dark:text-white">
                                COMERCIAL
                            </span>
                            <span className="block truncate text-[10px] font-medium text-sky-600 dark:text-sky-400">
                                Panel Ejecutivo
                            </span>
                        </div>
                    )}
                </Link>
                {isMobile ? (
                    <button
                        type="button"
                        onClick={() => setMobileOpen(false)}
                        className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                    >
                        <X className="h-5 w-5" />
                    </button>
                ) : (
                    <button
                        type="button"
                        onClick={() => setCollapsed((c) => !c)}
                        title={collapsed ? 'Expandir menú' : 'Colapsar menú'}
                        className="hidden rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 lg:inline-flex dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    >
                        {collapsed ? <ChevronRight className="h-4 w-4" /> : <ChevronLeft className="h-4 w-4" />}
                    </button>
                )}
            </div>

            {/* Navigation */}
            <nav className="flex-1 space-y-4 overflow-y-auto px-3 py-4">
                {navGroups
                    .filter((g) => g.show)
                    .map((group) => (
                        <div key={group.title}>
                            {(!collapsed || isMobile) && (
                                <div className="mb-1.5 px-2.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                    {group.title}
                                </div>
                            )}
                            <div className="space-y-0.5">
                                {group.items.map((item) => {
                                    const active = isItemActive(item.href);
                                    const classes = cn(
                                        'group flex items-center justify-between gap-2.5 rounded-xl px-2.5 py-2 text-[13px] font-medium transition-all',
                                        active
                                            ? 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'
                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white',
                                        collapsed && !isMobile && 'justify-center px-2',
                                    );

                                    const inner = (
                                        <>
                                            <span className="flex min-w-0 items-center gap-2.5">
                                                <span className="shrink-0">{item.icon}</span>
                                                {(!collapsed || isMobile) && <span className="truncate">{item.label}</span>}
                                            </span>
                                            {(!collapsed || isMobile) && item.badge && (
                                                <span
                                                    className={cn(
                                                        'rounded-md px-1.5 py-0.5 text-[10px] font-bold',
                                                        active
                                                            ? 'bg-white/20 text-white'
                                                            : 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
                                                    )}
                                                >
                                                    {item.badge}
                                                </span>
                                            )}
                                            {(!collapsed || isMobile) && !item.inertia && (
                                                <ExternalLink className="h-3 w-3 shrink-0 opacity-0 transition-opacity group-hover:opacity-60" />
                                            )}
                                        </>
                                    );

                                    if (item.inertia) {
                                        return (
                                            <Link
                                                key={item.href}
                                                href={item.href}
                                                title={collapsed && !isMobile ? item.label : undefined}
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
                                            title={collapsed && !isMobile ? item.label : undefined}
                                            className={classes}
                                        >
                                            {inner}
                                        </a>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
            </nav>

            {/* Footer actions */}
            <div className="shrink-0 space-y-2 border-t border-slate-200 p-3 dark:border-slate-800">
                <button
                    type="button"
                    onClick={() => router.post('/logout')}
                    className={cn(
                        'flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200/80 bg-rose-50/70 px-3 py-2 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-950/70',
                        collapsed && !isMobile && 'px-2',
                    )}
                    title="Cerrar sesión"
                >
                    <LogOut className="h-3.5 w-3.5 shrink-0" />
                    {(!collapsed || isMobile) && <span>Cerrar Sesión</span>}
                </button>
                <a
                    href={assets.adminUrl}
                    className={cn(
                        'flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-semibold text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200',
                        collapsed && !isMobile && 'px-2',
                    )}
                    title="Respaldo Filament (/admin)"
                >
                    <ExternalLink className="h-3 w-3 shrink-0" />
                    {(!collapsed || isMobile) && <span>Respaldo Filament</span>}
                </a>
            </div>
        </div>
    );

    return (
        <div className="flex min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            {/* Desktop Sidebar */}
            <aside
                className={cn(
                    'hidden shrink-0 border-r border-slate-200 bg-white transition-all duration-200 lg:sticky lg:top-0 lg:block lg:h-screen dark:border-slate-800 dark:bg-slate-900',
                    collapsed ? 'w-[72px]' : 'w-[258px]',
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
                            className="hidden items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 md:inline-flex dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            <Globe className="h-3.5 w-3.5" />
                            Portal Público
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
