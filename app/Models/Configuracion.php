<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuraciones';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /**
     * Obtener el valor de una configuración por clave.
     */
    public static function getVal(string $key, $default = null)
    {
        $setting = static::find($key);
        return $setting ? $setting->value : $default;
    }

    /**
     * Registrar o actualizar una configuración.
     */
    public static function setVal(string $key, $value)
    {
        return static::updateOrCreate(['key' => $key], ['value' => (string)$value]);
    }
}
