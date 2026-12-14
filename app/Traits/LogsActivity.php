<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    protected static function bootLogsActivity()
    {
        static::created(function ($model) {
            self::logActivity('create', $model, null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            if (empty($changes)) {
                return;
            }

            // Obtener los valores originales de las columnas cambiadas
            $old = [];
            foreach ($changes as $key => $value) {
                $old[$key] = $model->getOriginal($key);
            }

            self::logActivity('update', $model, $old, $changes);
        });

        static::deleted(function ($model) {
            self::logActivity('delete', $model, $model->getAttributes(), null);
        });
    }

    protected static function logActivity($action, $model, $old, $new)
    {
        // Ignorar cambios que solo actualicen updated_at
        if ($action === 'update') {
            unset($old['updated_at']);
            unset($new['updated_at']);
            if (empty($new)) {
                return;
            }
        }

        // Proteger contraseñas si el modelo es User
        if ($model instanceof \App\Models\User) {
            if (isset($old['password'])) $old['password'] = '[REDACTED]';
            if (isset($new['password'])) $new['password'] = '[REDACTED]';
        }

        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'auditable_type' => get_class($model),
                'auditable_id' => $model->getKey(),
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Silenciar cualquier error de auditoría para no romper el flujo principal
            \Log::error("Error al registrar log de auditoría: " . $e->getMessage());
        }
    }
}
