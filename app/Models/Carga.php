<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Carga extends Model
{
    use LogsActivity;

    protected $table = 'cargas';

    protected $fillable = [
        'ruta_id',
        'anio',
        'mes',
        'peso_kg',
        'ingresos_bs',
    ];

    protected $casts = [
        'anio' => 'integer',
        'mes' => 'integer',
        'peso_kg' => 'decimal:2',
        'ingresos_bs' => 'decimal:2',
    ];

    public function ruta()
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    /**
     * Calcula los ingresos y peso de carga prorrateados por día dentro de un rango de fechas.
     * Si no coincide ningún día, retorna 0.
     */
    public static function getCargoDataForRange($startDate, $endDate, $rutaId = null)
    {
        $start = \Carbon\Carbon::parse($startDate)->startOfDay();
        $end = \Carbon\Carbon::parse($endDate)->startOfDay();

        $totalIngresos = 0;
        $totalPeso = 0;

        $current = $start->copy()->startOfMonth()->startOfDay();
        while ($current->lte($end)) {
            $year = $current->year;
            $month = $current->month;

            $monthStart = $current->copy()->startOfMonth()->startOfDay();
            $monthEnd = $current->copy()->endOfMonth()->startOfDay();

            // Intersección entre el mes actual y el rango de fechas solicitado
            $overlapStart = $start->gt($monthStart) ? $start : $monthStart;
            $overlapEnd = $end->lt($monthEnd) ? $end : $monthEnd;

            if ($overlapStart->lte($overlapEnd)) {
                $overlapDays = $overlapStart->diffInDays($overlapEnd) + 1;
                $totalDaysInMonth = $current->daysInMonth;

                $fraction = $overlapDays / $totalDaysInMonth;

                $query = self::where('anio', $year)->where('mes', $month);
                if ($rutaId) {
                    $query->where('ruta_id', $rutaId);
                }

                $monthIngresos = floatval($query->sum('ingresos_bs'));
                $monthPeso = floatval($query->sum('peso_kg'));

                $totalIngresos += $monthIngresos * $fraction;
                $totalPeso += $monthPeso * $fraction;
            }

            $current->addMonth()->startOfDay();
        }

        return [
            'ingresos' => $totalIngresos,
            'peso' => $totalPeso
        ];
    }
}
