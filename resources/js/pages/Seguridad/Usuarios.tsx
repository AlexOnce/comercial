import { useMemo, useState, type FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    Eye,
    EyeOff,
    KeyRound,
    Pencil,
    Plus,
    Save,
    Search,
    Shield,
    ShieldCheck,
    Trash2,
    UserCheck,
    Users,
    X,
} from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { Card, CardHeader, KpiCard } from '@/components/ui/Card';
import { cn, formatNumber } from '@/lib/format';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    last_login_fmt: string | null;
    created_at_fmt: string;
    audit_count: number;
    sat_count: number;
    fx_count: number;
    is_self: boolean;
    is_last_admin: boolean;
    can_delete: boolean;
}

interface RoleDef {
    key: string;
    label: string;
    scope: string;
    tone: string;
}

interface UsuariosPageProps {
    usuarios: UserRow[];
    roles: RoleDef[];
    kpis: {
        total: number;
        admins: number;
        operadores: number;
        consulta_revisor: number;
        activos_30d: number;
    };
    currentUserId: number;
    errors?: Record<string, string>;
}

const ROLE_BADGE_MAP: Record<string, string> = {
    admin: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-900',
    operador_comercial: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-900',
    operador_combustible:
        'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-900',
    operador_carga:
        'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-900',
    operador_charter:
        'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-900',
    operador_sat:
        'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950/60 dark:text-violet-300 dark:border-violet-900',
    consulta:
        'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    revisor:
        'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
};

export default function SeguridadUsuarios({ usuarios, roles, kpis, errors = {} }: UsuariosPageProps) {
    const [search, setSearch] = useState('');
    const [filterRole, setFilterRole] = useState('');

    // Create / Edit modal
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<UserRow | null>(null);
    const [name, setName] = useState('');
    const [email, setEmail] = useState('');
    const [role, setRole] = useState('operador_comercial');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [showPass, setShowPass] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    // Delete modal
    const [deleting, setDeleting] = useState<UserRow | null>(null);

    const filteredUsers = useMemo(() => {
        const q = search.trim().toLowerCase();
        return usuarios.filter((u) => {
            if (filterRole && u.role !== filterRole) return false;
            if (q && !`${u.name} ${u.email} ${u.role_label}`.toLowerCase().includes(q)) return false;
            return true;
        });
    }, [usuarios, search, filterRole]);

    const selectedRoleDef = useMemo(() => roles.find((r) => r.key === role), [roles, role]);

    const openCreate = () => {
        setEditing(null);
        setName('');
        setEmail('');
        setRole('operador_comercial');
        setPassword('');
        setPasswordConfirmation('');
        setShowPass(false);
        setModalOpen(true);
    };

    const openEdit = (u: UserRow) => {
        setEditing(u);
        setName(u.name);
        setEmail(u.email);
        setRole(u.role);
        setPassword('');
        setPasswordConfirmation('');
        setShowPass(false);
        setModalOpen(true);
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        const payload: Record<string, string> = {
            name: name.trim(),
            email: email.trim(),
            role,
        };
        if (password !== '') {
            payload.password = password;
            payload.password_confirmation = passwordConfirmation;
        }

        const opts = {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                setEditing(null);
            },
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(`/app/seguridad/usuarios/${editing.id}`, payload, opts);
        } else {
            router.post('/app/seguridad/usuarios', payload, opts);
        }
    };

    const confirmDelete = () => {
        if (!deleting) return;
        router.delete(`/app/seguridad/usuarios/${deleting.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleting(null),
        });
    };

    const roleLocked = Boolean(editing && (editing.is_self || editing.is_last_admin));

    return (
        <AppLayout
            title="Seguridad · Gestión de Usuarios"
            subtitle="Administración de cuentas, roles por módulo y protección contra auto-bloqueo"
        >
            <Head title="Usuarios y Roles" />

            {/* Sub-Nav Seguridad */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <Link
                        href="/app/seguridad/usuarios"
                        className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs"
                    >
                        <Users className="h-3.5 w-3.5" />
                        Usuarios ({kpis.total})
                    </Link>
                    <Link
                        href="/app/seguridad/auditoria"
                        className="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <ShieldCheck className="h-3.5 w-3.5" />
                        Logs de Auditoría
                    </Link>
                </div>

                <button
                    type="button"
                    onClick={openCreate}
                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-sky-700"
                >
                    <Plus className="h-3.5 w-3.5" />
                    Nuevo Usuario
                </button>
            </div>

            {/* KPIs */}
            <section className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Total Usuarios"
                    value={formatNumber(kpis.total)}
                    subtext="Cuentas registradas en el sistema"
                    tone="sky"
                    icon={<Users className="h-4 w-4" />}
                />
                <KpiCard
                    label="Administradores"
                    value={formatNumber(kpis.admins)}
                    subtext="Control total y auditoría"
                    tone="rose"
                    icon={<Shield className="h-4 w-4" />}
                />
                <KpiCard
                    label="Operadores de Área"
                    value={formatNumber(kpis.operadores)}
                    subtext={`${kpis.consulta_revisor} cuenta(s) de consulta / revisor`}
                    tone="indigo"
                    icon={<UserCheck className="h-4 w-4" />}
                />
                <KpiCard
                    label="Activos (30 días)"
                    value={formatNumber(kpis.activos_30d)}
                    subtext="Con inicio de sesión reciente"
                    tone="emerald"
                    icon={<Activity className="h-4 w-4" />}
                />
            </section>

            {/* Users Table */}
            <Card className="mb-6 overflow-hidden">
                <CardHeader
                    title="Cuentas de Acceso"
                    subtitle="Todas las altas, cambios de rol y restablecimientos quedan registrados en auditoría (contraseñas protegidas)"
                    icon={<Users className="h-4 w-4" />}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <select
                                value={filterRole}
                                onChange={(e) => setFilterRole(e.target.value)}
                                className="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            >
                                <option value="">Todos los roles</option>
                                {roles.map((r) => (
                                    <option key={r.key} value={r.key}>
                                        {r.label}
                                    </option>
                                ))}
                            </select>
                            <div className="relative w-52">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Buscar nombre o correo..."
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs font-semibold focus:border-sky-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>
                    }
                />

                <div className="overflow-x-auto">
                    <table className="w-max min-w-full border-collapse text-left text-xs">
                        <thead className="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th className="whitespace-nowrap px-4 py-3">Usuario</th>
                                <th className="whitespace-nowrap px-3 py-3">Correo Electrónico</th>
                                <th className="whitespace-nowrap px-3 py-3">Rol Asignado</th>
                                <th className="whitespace-nowrap px-3 py-3">Último Acceso</th>
                                <th className="whitespace-nowrap px-3 py-3 text-right">Actividad Auditada</th>
                                <th className="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800/80">
                            {filteredUsers.map((u) => (
                                <tr key={u.id} className="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-800/40">
                                    <td className="whitespace-nowrap px-4 py-3">
                                        <div className="flex items-center gap-2.5">
                                            <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-600/15 text-[11px] font-extrabold text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">
                                                {u.name.slice(0, 2).toUpperCase()}
                                            </div>
                                            <div>
                                                <div className="flex items-center gap-1.5 font-bold text-slate-900 dark:text-white">
                                                    <span>{u.name}</span>
                                                    {u.is_self && (
                                                        <span className="rounded-md bg-sky-100 px-1.5 py-0.5 text-[10px] font-extrabold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                                            Tu sesión
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="text-[10px] text-slate-400">Alta: {u.created_at_fmt}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-3 font-mono text-xs text-slate-600 dark:text-slate-300">
                                        {u.email}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-3">
                                        <span
                                            className={cn(
                                                'inline-flex rounded-lg border px-2 py-0.5 text-[11px] font-bold',
                                                ROLE_BADGE_MAP[u.role] ?? ROLE_BADGE_MAP.consulta,
                                            )}
                                        >
                                            {u.role_label}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-3 font-mono text-[11px] text-slate-600 tabular-nums dark:text-slate-300">
                                        {u.last_login_fmt ?? (
                                            <span className="font-sans text-slate-400 italic">Sin accesos</span>
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap px-3 py-3 text-right tabular-nums">
                                        <Link
                                            href={`/app/seguridad/auditoria?user_id=${u.id}`}
                                            className="font-bold text-sky-600 hover:underline dark:text-sky-400"
                                        >
                                            {formatNumber(u.audit_count)} evento(s)
                                        </Link>
                                        {(u.sat_count > 0 || u.fx_count > 0) && (
                                            <div className="text-[10px] text-slate-400">
                                                {u.sat_count} SAT · {u.fx_count} TC
                                            </div>
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap px-4 py-3 text-right">
                                        <div className="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={() => openEdit(u)}
                                                title="Editar usuario o restablecer contraseña"
                                                className="rounded-lg p-1.5 text-slate-500 hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/50 dark:hover:text-sky-400"
                                            >
                                                <Pencil className="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                disabled={!u.can_delete}
                                                onClick={() => setDeleting(u)}
                                                title={
                                                    u.is_self
                                                        ? 'No puedes eliminar tu propia sesión'
                                                        : u.is_last_admin
                                                          ? 'No se puede eliminar al único Administrador'
                                                          : !u.can_delete
                                                            ? 'Tiene registros históricos SAT/TC vinculados'
                                                            : 'Eliminar usuario'
                                                }
                                                className="rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30 dark:hover:bg-rose-950/50 dark:hover:text-rose-400"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            {/* Roles Reference Matrix */}
            <Card className="overflow-hidden">
                <CardHeader
                    title="Matriz de Alcance por Rol"
                    subtitle="Referencia rápida de permisos asignados a cada perfil del sistema"
                    icon={<KeyRound className="h-4 w-4" />}
                />
                <div className="grid grid-cols-1 gap-3 p-4 md:grid-cols-2 xl:grid-cols-4">
                    {roles.map((r) => (
                        <div
                            key={r.key}
                            className="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-800/40"
                        >
                            <span
                                className={cn(
                                    'inline-flex rounded-lg border px-2 py-0.5 text-[11px] font-bold',
                                    ROLE_BADGE_MAP[r.key] ?? ROLE_BADGE_MAP.consulta,
                                )}
                            >
                                {r.label}
                            </span>
                            <p className="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">{r.scope}</p>
                        </div>
                    ))}
                </div>
            </Card>

            {/* Create / Edit Modal */}
            {modalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    {editing ? `Editar Usuario · ${editing.name}` : 'Nuevo Usuario del Sistema'}
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    {editing
                                        ? 'Deja la contraseña vacía para mantener la actual.'
                                        : 'Asigna credenciales y perfil de acceso.'}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setModalOpen(false)}
                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="space-y-4 p-5">
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                        Nombre Completo *
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={name}
                                        onChange={(e) => setName(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                    {errors.name && <p className="mt-1 text-[11px] text-rose-600">{errors.name}</p>}
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                        Correo Electrónico *
                                    </label>
                                    <input
                                        type="email"
                                        required
                                        value={email}
                                        onChange={(e) => setEmail(e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                    {errors.email && <p className="mt-1 text-[11px] text-rose-600">{errors.email}</p>}
                                </div>
                            </div>

                            <div>
                                <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                    Rol del Sistema *
                                </label>
                                <select
                                    required
                                    disabled={roleLocked}
                                    value={role}
                                    onChange={(e) => setRole(e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    {roles.map((r) => (
                                        <option key={r.key} value={r.key}>
                                            {r.label}
                                        </option>
                                    ))}
                                </select>
                                {selectedRoleDef && (
                                    <p className="mt-1.5 rounded-xl bg-slate-50 px-3 py-2 text-[11px] text-slate-600 dark:bg-slate-800/70 dark:text-slate-300">
                                        {selectedRoleDef.scope}
                                    </p>
                                )}
                                {roleLocked && (
                                    <p className="mt-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                        El rol está bloqueado para evitar auto-degradación o dejar el sistema sin Administrador.
                                    </p>
                                )}
                                {errors.role && <p className="mt-1 text-[11px] text-rose-600">{errors.role}</p>}
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                        {editing ? 'Nueva Contraseña (opcional)' : 'Contraseña *'}
                                    </label>
                                    <div className="relative">
                                        <input
                                            type={showPass ? 'text' : 'password'}
                                            required={!editing}
                                            minLength={6}
                                            value={password}
                                            onChange={(e) => setPassword(e.target.value)}
                                            placeholder={editing ? 'Sin cambios' : 'Mín. 6 caracteres'}
                                            className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-9 pl-3 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setShowPass((v) => !v)}
                                            className="absolute top-1/2 right-2.5 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                        >
                                            {showPass ? <EyeOff className="h-3.5 w-3.5" /> : <Eye className="h-3.5 w-3.5" />}
                                        </button>
                                    </div>
                                    {errors.password && <p className="mt-1 text-[11px] text-rose-600">{errors.password}</p>}
                                </div>

                                <div>
                                    <label className="mb-1 block text-[11px] font-bold uppercase text-slate-500">
                                        Confirmar Contraseña {editing && !password ? '' : '*'}
                                    </label>
                                    <input
                                        type={showPass ? 'text' : 'password'}
                                        required={!editing || password !== ''}
                                        value={passwordConfirmation}
                                        onChange={(e) => setPasswordConfirmation(e.target.value)}
                                        placeholder="Repite la contraseña"
                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div className="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setModalOpen(false)}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={submitting}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-xs font-bold text-white hover:bg-sky-700 disabled:opacity-50"
                                >
                                    <Save className="h-3.5 w-3.5" />
                                    {submitting ? 'Guardando...' : editing ? 'Guardar Cambios' : 'Crear Usuario'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Modal */}
            {deleting && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-start gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                                <AlertTriangle className="h-5 w-5" />
                            </div>
                            <div>
                                <h3 className="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Eliminar usuario «{deleting.name}»
                                </h3>
                                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    Se revocará inmediatamente el acceso de <span className="font-mono">{deleting.email}</span>. La eliminación quedará registrada en auditoría.
                                </p>
                            </div>
                        </div>
                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setDeleting(null)}
                                className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                onClick={confirmDelete}
                                className="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700"
                            >
                                Eliminar Usuario
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
