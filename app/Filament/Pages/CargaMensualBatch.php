<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Ruta;
use App\Models\Carga;
use Filament\Notifications\Notification;

class CargaMensualBatch extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';
    protected string $view = 'filament.pages.carga-mensual-batch';
    protected static ?string $title = 'Editar Reporte Mensual de Carga';
    protected static ?string $navigationLabel = 'Carga Mensual (Lote)';
    protected static \UnitEnum|string|null $navigationGroup = 'Control de Carga';
    protected static ?int $navigationSort = 2;
    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isCarga() || auth()->user()?->isComercial();
    }

    public $selectedYear = '2026';
    public $selectedMonth = '8';
    public $cargoData = [];

    public function mount()
    {
        $latest = Carga::orderBy('anio', 'desc')->orderBy('mes', 'desc')->first();
        if ($latest) {
            $this->selectedYear = (string) $latest->anio;
            $this->selectedMonth = (string) $latest->mes;
        } else {
            $this->selectedYear = date('Y');
            $this->selectedMonth = date('n');
        }

        $this->loadMonthData();
    }

    public function updatedSelectedYear()
    {
        $this->loadMonthData();
    }

    public function updatedSelectedMonth()
    {
        $this->loadMonthData();
    }

    public function loadMonthData()
    {
        $year = intval($this->selectedYear);
        $month = intval($this->selectedMonth);

        $rutas = Ruta::orderBy('sort_order')->get();
        $existingCargas = Carga::where('anio', $year)->where('mes', $month)->get()->keyBy('ruta_id');

        $data = [];
        foreach ($rutas as $ruta) {
            $existing = $existingCargas->get($ruta->id);
            $data[$ruta->id] = [
                'peso_kg' => $existing ? floatval($existing->peso_kg) : 0,
                'ingresos_bs' => $existing ? floatval($existing->ingresos_bs) : 0,
                'ruta_label' => $ruta->ruta_completa,
            ];
        }

        $this->cargoData = $data;
    }

    public function save()
    {
        $year = intval($this->selectedYear);
        $month = intval($this->selectedMonth);

        $monthsNames = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        $savedCount = 0;
        foreach ($this->cargoData as $rutaId => $values) {
            $peso = floatval($values['peso_kg'] ?? 0);
            $ingresos = floatval($values['ingresos_bs'] ?? 0);

            if ($peso > 0 || $ingresos > 0) {
                Carga::updateOrCreate(
                    [
                        'ruta_id' => $rutaId,
                        'anio' => $year,
                        'mes' => $month,
                    ],
                    [
                        'peso_kg' => $peso,
                        'ingresos_bs' => $ingresos,
                    ]
                );
                $savedCount++;
            } else {
                Carga::where('ruta_id', $rutaId)->where('anio', $year)->where('mes', $month)->delete();
            }
        }

        $monthName = $monthsNames[$month] ?? $month;

        Notification::make()
            ->title('Carga Mensual Guardada')
            ->body("Se actualizaron los registros de carga de {$monthName} {$year} ({$savedCount} rutas).")
            ->success()
            ->send();
    }
}
