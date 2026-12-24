<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RegistroServicioSat;
use App\Models\TipoCambioSat;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SeguridadController extends Controller
{
    public const ROLE_CATALOG = [
        User::ROLE_ADMIN => [
            'label' => 'Administrador',
            'scope' => 'Acceso total al sistema, configuración comercial y seguridad.',
            'tone' => 'rose',
        ],
        User::ROLE_COMERCIAL => [
            'label' => 'Operador Comercial',
            'scope' => 'KPIs, Gestión Operativa, Pasajeros y Configuración Comercial.',
            'tone' => 'sky',
        ],
        User::ROLE_COMBUSTIBLE => [
            'label' => 'Operador Combustible',
            'scope' => 'Registro, tarifas y reportes de Control de Combustible.',
            'tone' => 'amber',
        ],
        User::ROLE_CARGA => [
            'label' => 'Operador Carga',
            'scope' => 'Registro mensual y reportes de Control de Carga.',
            'tone' => 'emerald',
        ],
        User::ROLE_CHARTER => [
            'label' => 'Operador Chárter',
            'scope' => 'Gestión Operativa y Contratos Chárter.',
            'tone' => 'indigo',
        ],
        User::ROLE_SAT => [
            'label' => 'Operador SAT',
            'scope' => 'Servicios SAT (registro diario, reportes, configuración) y Arrendamientos NAABOL.',
            'tone' => 'violet',
        ],
        User::ROLE_CONSULTA => [
            'label' => 'Consulta / Auditor',
            'scope' => 'Solo lectura global en módulos operativos y comerciales.',
            'tone' => 'slate',
        ],
        User::ROLE_REVISOR => [
            'label' => 'Revisor (Solo KPIs)',
            'scope' => 'Consulta de indicadores ejecutivos y reportes de Análisis y KPIs.',
            'tone' => 'slate',
        ],
    ];

    private function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403, 'Acceso restringido únicamente a Administradores.');
    }

    private function logUserAudit(string $action, User $target, ?array $old, ?array $new): void
    {
        if (is_array($old) && array_key_exists('password', $old)) {
            $old['password'] = '[REDACTED]';
        }
        if (is_array($new) && array_key_exists('password', $new)) {
            $new['password'] = '[REDACTED]';
        }

        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'auditable_type' => User::class,
                'auditable_id' => $target->getKey(),
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Error registrando auditoría de usuario: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // 1. USUARIOS (/app/seguridad/usuarios)
    // =========================================================================

    public function usuarios(): Response
    {
        $this->authorizeAdmin();

        $auditCounts = AuditLog::whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as cnt')
            ->groupBy('user_id')
            ->pluck('cnt', 'user_id');

        $satCounts = RegistroServicioSat::whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as cnt')
            ->groupBy('user_id')
            ->pluck('cnt', 'user_id');

        $fxCounts = TipoCambioSat::whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as cnt')
            ->groupBy('user_id')
            ->pluck('cnt', 'user_id');

        $currentId = (int) Auth::id();
        $allUsers = User::orderBy('id')->get();
        $adminCount = $allUsers->where('role', User::ROLE_ADMIN)->count();
        $thirtyDaysAgo = Carbon::now()->subDays(30);

        $usuarios = $allUsers->map(function (User $u) use ($auditCounts, $satCounts, $fxCounts, $currentId, $adminCount) {
            $auditCnt = (int) ($auditCounts[$u->id] ?? 0);
            $satCnt = (int) ($satCounts[$u->id] ?? 0);
            $fxCnt = (int) ($fxCounts[$u->id] ?? 0);
            $isSelf = (int) $u->id === $currentId;
            $isLastAdmin = $u->isAdmin() && $adminCount <= 1;

            return [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'email' => (string) $u->email,
                'role' => (string) $u->role,
                'role_label' => self::ROLE_CATALOG[$u->role]['label'] ?? $u->role,
                'last_login_fmt' => $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i') : null,
                'created_at_fmt' => $u->created_at ? $u->created_at->format('d/m/Y') : '—',
                'audit_count' => $auditCnt,
                'sat_count' => $satCnt,
                'fx_count' => $fxCnt,
                'is_self' => $isSelf,
                'is_last_admin' => $isLastAdmin,
                'can_delete' => !$isSelf && !$isLastAdmin && ($satCnt + $fxCnt) === 0,
            ];
        })->values();

        return Inertia::render('Seguridad/Usuarios', [
            'usuarios' => $usuarios,
            'roles' => collect(self::ROLE_CATALOG)->map(fn ($meta, $key) => [
                'key' => $key,
                'label' => $meta['label'],
                'scope' => $meta['scope'],
                'tone' => $meta['tone'],
            ])->values()->all(),
            'kpis' => [
                'total' => $allUsers->count(),
                'admins' => $adminCount,
                'operadores' => $allUsers->filter(fn (User $u) => str_starts_with((string) $u->role, 'operador_'))->count(),
                'consulta_revisor' => $allUsers->filter(fn (User $u) => in_array($u->role, [User::ROLE_CONSULTA, User::ROLE_REVISOR], true))->count(),
                'activos_30d' => $allUsers->filter(fn (User $u) => $u->last_login_at && $u->last_login_at->gte($thirtyDaysAgo))->count(),
            ],
            'currentUserId' => $currentId,
        ]);
    }

    public function storeUsuario(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(self::ROLE_CATALOG))],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'email.unique' => 'Ya existe un usuario registrado con ese correo electrónico.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'password' => $validated['password'], // hashed via User model cast
        ]);

        $this->logUserAudit('create', $user, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'password' => '[REDACTED]',
        ]);

        return back()->with('success', "Usuario «{$user->name}» creado correctamente.");
    }

    public function updateUsuario(Request $request, User $usuario): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
            'role' => ['required', Rule::in(array_keys(self::ROLE_CATALOG))],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'email.unique' => 'Ya existe otro usuario registrado con ese correo electrónico.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
        ]);

        // Protección anti auto-degradación
        if ((int) $usuario->id === (int) Auth::id() && $validated['role'] !== User::ROLE_ADMIN) {
            return back()->withErrors([
                'role' => 'No puedes cambiar tu propio rol fuera de Administrador.',
            ]);
        }

        // Protección de último administrador activo
        if ($usuario->isAdmin() && $validated['role'] !== User::ROLE_ADMIN) {
            if (User::where('role', User::ROLE_ADMIN)->count() <= 1) {
                return back()->withErrors([
                    'role' => 'Debe permanecer al menos un Administrador activo en el sistema.',
                ]);
            }
        }

        $old = [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'role' => $usuario->role,
        ];

        $payload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
        ];

        $passwordChanged = filled($validated['password'] ?? null);
        if ($passwordChanged) {
            $payload['password'] = $validated['password'];
        }

        $usuario->update($payload);

        $new = [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'role' => $usuario->role,
        ];

        if ($passwordChanged) {
            $old['password'] = '[REDACTED]';
            $new['password'] = '[REDACTED]';
        }

        if ($old !== $new) {
            $this->logUserAudit('update', $usuario, $old, $new);
        }

        return back()->with('success', "Usuario «{$usuario->name}» actualizado correctamente.");
    }

    public function destroyUsuario(User $usuario): RedirectResponse
    {
        $this->authorizeAdmin();

        if ((int) $usuario->id === (int) Auth::id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta activa.');
        }

        if ($usuario->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return back()->with('error', 'No se puede eliminar al único Administrador del sistema.');
        }

        $satCnt = RegistroServicioSat::where('user_id', $usuario->id)->count();
        $fxCnt = TipoCambioSat::where('user_id', $usuario->id)->count();
        if ($satCnt > 0 || $fxCnt > 0) {
            return back()->with(
                'error',
                "No se puede eliminar a «{$usuario->name}» porque tiene registros históricos vinculados ({$satCnt} SAT, {$fxCnt} tipos de cambio)."
            );
        }

        $old = [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'role' => $usuario->role,
        ];
        $name = $usuario->name;

        try {
            $usuario->delete();
        } catch (QueryException $e) {
            return back()->with('error', "No se puede eliminar a «{$name}» porque existen registros referenciándolo en la base de datos.");
        }

        $this->logUserAudit('delete', $usuario, $old, null);

        return back()->with('success', "Usuario «{$name}» eliminado correctamente.");
    }

    // =========================================================================
    // 2. LOGS DE AUDITORÍA (/app/seguridad/auditoria) — SOLO LECTURA INMUTABLE
    // =========================================================================

    public function auditoria(Request $request): Response
    {
        $this->authorizeAdmin();

        $action = (string) $request->query('action', 'all');
        if (!in_array($action, ['all', 'create', 'update', 'delete'], true)) {
            $action = 'all';
        }

        $modulo = trim((string) $request->query('modulo', ''));
        $userId = trim((string) $request->query('user_id', ''));
        $desde = trim((string) $request->query('desde', ''));
        $hasta = trim((string) $request->query('hasta', ''));
        $q = trim((string) $request->query('q', ''));

        $query = AuditLog::query();

        if ($action !== 'all') {
            $query->where('action', $action);
        }

        if ($modulo !== '') {
            $query->where(function ($sub) use ($modulo) {
                $sub->where('auditable_type', 'like', "%\\{$modulo}")
                    ->orWhere('auditable_type', $modulo);
            });
        }

        if ($userId === 'system') {
            $query->whereNull('user_id');
        } elseif ($userId !== '' && ctype_digit($userId)) {
            $query->where('user_id', (int) $userId);
        }

        if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $query->whereDate('created_at', '>=', $desde);
        }

        if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $query->whereDate('created_at', '<=', $hasta);
        }

        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('auditable_id', 'like', $like)
                    ->orWhere('auditable_type', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $like)->orWhere('email', 'like', $like));
            });
        }

        // Agregados antes de adjuntar with('user') (evita ONLY_FULL_GROUP_BY)
        $agg = (clone $query)->toBase()->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN action = 'create' THEN 1 ELSE 0 END) as creates,
            SUM(CASE WHEN action = 'update' THEN 1 ELSE 0 END) as updates,
            SUM(CASE WHEN action = 'delete' THEN 1 ELSE 0 END) as deletes
        ")->first();

        $paginated = (clone $query)
            ->with('user:id,name,email')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $rows = $paginated->getCollection()->map(function (AuditLog $log) {
            $old = is_array($log->old_values) ? $log->old_values : null;
            $new = is_array($log->new_values) ? $log->new_values : null;
            $keys = array_unique(array_merge(
                $old ? array_keys($old) : [],
                $new ? array_keys($new) : []
            ));

            return [
                'id' => (int) $log->id,
                'created_at_fmt' => $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '—',
                'user_name' => $log->user?->name ?? 'Sistema / Seeder',
                'user_email' => $log->user?->email,
                'is_system' => $log->user_id === null,
                'action' => (string) $log->action,
                'modulo' => class_basename((string) $log->auditable_type),
                'auditable_type' => (string) $log->auditable_type,
                'auditable_id' => $log->auditable_id,
                'ip_address' => $log->ip_address ?? '—',
                'user_agent' => $log->user_agent ?? '',
                'old_values' => $old,
                'new_values' => $new,
                'fields_count' => count($keys),
            ];
        })->values();

        // Catálogo dinámico de módulos existentes en auditoría
        $modulosOptions = AuditLog::query()
            ->select('auditable_type')
            ->distinct()
            ->pluck('auditable_type')
            ->map(fn ($t) => class_basename((string) $t))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $usuariosOptions = User::orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $u) => [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'email' => (string) $u->email,
            ])
            ->values()
            ->all();

        return Inertia::render('Seguridad/Auditoria', [
            'filters' => [
                'action' => $action,
                'modulo' => $modulo,
                'user_id' => $userId,
                'desde' => $desde,
                'hasta' => $hasta,
                'q' => $q,
            ],
            'kpis' => [
                'total' => (int) ($agg->total ?? 0),
                'creates' => (int) ($agg->creates ?? 0),
                'updates' => (int) ($agg->updates ?? 0),
                'deletes' => (int) ($agg->deletes ?? 0),
            ],
            'logs' => [
                'data' => $rows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem() ?? 0,
                'to' => $paginated->lastItem() ?? 0,
            ],
            'modulosOptions' => $modulosOptions,
            'usuariosOptions' => $usuariosOptions,
        ]);
    }
}
