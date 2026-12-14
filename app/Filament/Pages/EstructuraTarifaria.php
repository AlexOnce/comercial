<?php

namespace App\Filament\Pages;

use App\Models\ClaseTarifaria;
use App\Models\GrupoTarifario;
use App\Models\Ruta;
use App\Models\Tarifa;
use App\Models\TarifaCombustible;
use App\Models\TipoPasajero;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class EstructuraTarifaria extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';
    protected static ?string $navigationLabel = 'Matriz Tarifaria';
    protected static ?string $title = 'Estructura Tarifaria EPTAM 2026';
    protected static string|\UnitEnum|null $navigationGroup = 'Configuración Comercial';
    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.estructura-tarifaria';

    public string $filterTipoRuta = 'all'; // all | directo | escala
    public string $filterOrigen = '';
    public string $filterDestino = '';
    public string $filterGrupo = '';

    /**
     * Orden preferido de bases / orígenes para agrupar las rutas de forma intuitiva.
     */
    protected const ORIGEN_ORDER = [
        'CBB' => 1,
        'LPB' => 2,
        'VVI' => 3,
        'CIJ' => 4,
        'TDD' => 5,
        'GYA' => 6,
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isComercial() || auth()->user()?->isConsulta();
    }

    public function canEditTarifas(): bool
    {
        return (bool) (auth()->user()?->isAdmin() || auth()->user()?->isComercial());
    }

    public function setTipoRuta(string $tipo): void
    {
        if (in_array($tipo, ['all', 'directo', 'escala'], true)) {
            $this->filterTipoRuta = $tipo;
        }
    }

    public function resetFilters(): void
    {
        $this->filterTipoRuta = 'all';
        $this->filterOrigen = '';
        $this->filterDestino = '';
        $this->filterGrupo = '';
    }

    public function hasActiveFilters(): bool
    {
        return $this->filterTipoRuta !== 'all'
            || $this->filterOrigen !== ''
            || $this->filterDestino !== ''
            || $this->filterGrupo !== '';
    }

    public function getViewData(): array
    {
        $todasLasRutas = Ruta::all();

        $totalRutas = $todasLasRutas->count();
        $totalDirectas = $todasLasRutas->filter(fn (Ruta $r) => $r->es_directa)->count();
        $totalConEscala = $totalRutas - $totalDirectas;

        // Mapa IATA => Ciudad desde el catálogo centralizado
        $cityByIata = [];
        foreach (TarifaCombustible::$airportCatalog as $info) {
            $cityByIata[strtoupper($info['iata'])] = $info['city'];
        }

        $sortIata = fn (string $iata) => [self::ORIGEN_ORDER[$iata] ?? 99, $iata];

        $origenOptions = $todasLasRutas->pluck('origen')
            ->filter()
            ->unique()
            ->sortBy($sortIata)
            ->mapWithKeys(fn (string $iata) => [$iata => isset($cityByIata[$iata]) ? "{$iata} · {$cityByIata[$iata]}" : $iata])
            ->toArray();

        $destinoOptions = $todasLasRutas->pluck('destino')
            ->filter()
            ->unique()
            ->sortBy($sortIata)
            ->mapWithKeys(fn (string $iata) => [$iata => isset($cityByIata[$iata]) ? "{$iata} · {$cityByIata[$iata]}" : $iata])
            ->toArray();

        // Aplicar filtros
        $rutasFiltradas = $todasLasRutas->filter(function (Ruta $ruta) {
            if ($this->filterTipoRuta === 'directo' && !$ruta->es_directa) {
                return false;
            }
            if ($this->filterTipoRuta === 'escala' && $ruta->es_directa) {
                return false;
            }
            if ($this->filterOrigen !== '' && strtoupper((string) $ruta->origen) !== strtoupper($this->filterOrigen)) {
                return false;
            }
            if ($this->filterDestino !== '' && strtoupper((string) $ruta->destino) !== strtoupper($this->filterDestino)) {
                return false;
            }
            return true;
        });

        // Agrupar por Origen (base) y dentro de cada origen: Directas primero, luego Con Escala, ordenadas por Destino y Vía
        $rutasPorOrigen = $rutasFiltradas
            ->groupBy(fn (Ruta $r) => strtoupper((string) $r->origen))
            ->sortKeysUsing(function (string $a, string $b) {
                $ordA = self::ORIGEN_ORDER[$a] ?? 99;
                $ordB = self::ORIGEN_ORDER[$b] ?? 99;
                return $ordA !== $ordB ? ($ordA <=> $ordB) : strcmp($a, $b);
            })
            ->map(function ($grupoRutas, string $origenIata) use ($cityByIata) {
                $ordenadas = $grupoRutas->sort(function (Ruta $a, Ruta $b) {
                    // Directas primero dentro del mismo origen
                    if ($a->es_directa !== $b->es_directa) {
                        return $a->es_directa ? -1 : 1;
                    }
                    // Luego ordenar por destino y vía
                    $cmpDestino = strcmp((string) $a->destino, (string) $b->destino);
                    if ($cmpDestino !== 0) {
                        return $cmpDestino;
                    }
                    return strcmp((string) $a->via, (string) $b->via);
                })->values();

                return [
                    'iata' => $origenIata,
                    'ciudad' => $cityByIata[$origenIata] ?? $origenIata,
                    'rutas' => $ordenadas,
                    'directas_count' => $ordenadas->filter(fn (Ruta $r) => $r->es_directa)->count(),
                    'escala_count' => $ordenadas->filter(fn (Ruta $r) => !$r->es_directa)->count(),
                ];
            })
            ->values();

        $todosGrupos = GrupoTarifario::with('clasesTarifarias')->orderBy('sort')->get();
        $gruposOptions = $todosGrupos->pluck('nombre', 'id')->toArray();

        $grupos = $this->filterGrupo !== ''
            ? $todosGrupos->where('id', (int) $this->filterGrupo)->values()
            : $todosGrupos;

        // Cargar tarifas sin relaciones pesadas para máxima velocidad
        $tarifas = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])->get();

        // Ordenar tipos de pasajeros
        $orderMap = ['ADT' => 1, 'CHD' => 2, 'INF' => 3, 'SENIOR' => 4, 'DISC' => 5];
        $tipos = TipoPasajero::all()
            ->sortBy(fn ($t) => $orderMap[$t->codigo] ?? 99)
            ->keyBy('id');

        $clasesConfig = [];
        foreach (ClaseTarifaria::with('tiposPasajeros')->get() as $clase) {
            $tiposIds = $clase->tiposPasajeros->pluck('id')->toArray();
            $tiposFiltrados = $tipos->only($tiposIds);
            $clasesConfig[$clase->id] = $tiposFiltrados->groupBy('codigo');
        }

        $totalTarifaCols = 0;
        foreach ($grupos as $grupo) {
            foreach ($grupo->clasesTarifarias as $clase) {
                $totalTarifaCols += max(1, ($clasesConfig[$clase->id] ?? collect())->count());
            }
        }

        return [
            'rutasPorOrigen' => $rutasPorOrigen,
            'totalRutas' => $totalRutas,
            'totalDirectas' => $totalDirectas,
            'totalConEscala' => $totalConEscala,
            'totalFiltradas' => $rutasFiltradas->count(),
            'grupos' => $grupos,
            'gruposOptions' => $gruposOptions,
            'origenOptions' => $origenOptions,
            'destinoOptions' => $destinoOptions,
            'clasesConfig' => $clasesConfig,
            'totalTarifaCols' => max(1, $totalTarifaCols),
            'tarifas' => $tarifas->groupBy(fn ($item) => "{$item->ruta_id}-{$item->clase_tarifaria_id}-{$item->tipo_pasajero_id}"),
            'canEdit' => $this->canEditTarifas(),
            'hasActiveFilters' => $this->hasActiveFilters(),
        ];
    }

    public function editTarifaAction(): Action
    {
        return Action::make('editTarifa')
            ->modalHeading(function (array $arguments): string {
                $ruta = isset($arguments['ruta_id']) ? Ruta::find($arguments['ruta_id']) : null;
                if (!$ruta) {
                    return 'Editar Tarifa';
                }

                return "Tarifa · {$ruta->origen} → {$ruta->destino}";
            })
            ->modalDescription(function (array $arguments): ?string {
                $ruta = isset($arguments['ruta_id']) ? Ruta::find($arguments['ruta_id']) : null;
                $clase = isset($arguments['clase_tarifaria_id']) ? ClaseTarifaria::find($arguments['clase_tarifaria_id']) : null;
                $tipo = isset($arguments['tipo_pasajero_id']) ? TipoPasajero::find($arguments['tipo_pasajero_id']) : null;

                $parts = [];
                if ($ruta) {
                    $parts[] = $ruta->es_directa
                        ? 'Directo'
                        : "Vía {$ruta->via}";
                }
                if ($clase) {
                    $grupo = $clase->grupoTarifario?->nombre;
                    $parts[] = $grupo ? "Clase {$clase->letra} ({$grupo})" : "Clase {$clase->letra}";
                }
                if ($tipo) {
                    $parts[] = "Tipo {$tipo->codigo}";
                }

                return !empty($parts) ? implode(' · ', $parts) : null;
            })
            ->modalWidth('sm')
            ->modalSubmitActionLabel('Guardar Tarifa')
            ->form([
                TextInput::make('precio_boleto')
                    ->label('Precio neto sin DUA (Bs.)')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Bs.')
                    ->autofocus()
                    ->helperText('Deja este campo vacío para eliminar la tarifa de esta celda.'),
            ])
            ->action(function (array $arguments, array $data): void {
                if (!$this->canEditTarifas()) {
                    Notification::make()
                        ->title('Solo lectura')
                        ->body('No tienes permisos para modificar tarifas.')
                        ->danger()
                        ->send();

                    return;
                }

                $rutaId = $arguments['ruta_id'] ?? null;
                $claseId = $arguments['clase_tarifaria_id'] ?? null;
                $tipoId = $arguments['tipo_pasajero_id'] ?? null;

                if (!$rutaId || !$claseId || !$tipoId) {
                    return;
                }

                $precio = $data['precio_boleto'];
                $ruta = Ruta::find($rutaId);
                $clase = ClaseTarifaria::find($claseId);
                $tipo = TipoPasajero::find($tipoId);

                $etiqueta = $ruta
                    ? "{$ruta->origen}→{$ruta->destino}" . ($ruta->es_directa ? ' (Directo)' : " (Vía {$ruta->via})")
                    : "Ruta #{$rutaId}";
                $detalle = trim(($clase ? "Clase {$clase->letra}" : '') . ($tipo ? " · {$tipo->codigo}" : ''));

                if ($precio === null || $precio === '') {
                    Tarifa::where('ruta_id', $rutaId)
                        ->where('clase_tarifaria_id', $claseId)
                        ->where('tipo_pasajero_id', $tipoId)
                        ->delete();

                    Notification::make()
                        ->title('Tarifa eliminada')
                        ->body("{$etiqueta}" . ($detalle ? " — {$detalle}" : ''))
                        ->success()
                        ->send();

                    return;
                }

                Tarifa::updateOrCreate(
                    [
                        'ruta_id' => $rutaId,
                        'clase_tarifaria_id' => $claseId,
                        'tipo_pasajero_id' => $tipoId,
                    ],
                    [
                        'precio_boleto' => $precio,
                    ]
                );

                Notification::make()
                    ->title('Tarifa actualizada')
                    ->body("{$etiqueta}" . ($detalle ? " — {$detalle}" : '') . ': Bs. ' . number_format((float) $precio, 0))
                    ->success()
                    ->send();
            })
            ->fillForm(function (array $arguments): array {
                $rutaId = $arguments['ruta_id'] ?? null;
                $claseId = $arguments['clase_tarifaria_id'] ?? null;
                $tipoId = $arguments['tipo_pasajero_id'] ?? null;

                $tarifa = Tarifa::without(['ruta', 'claseTarifaria', 'tipoPasajero'])
                    ->where('ruta_id', $rutaId)
                    ->where('clase_tarifaria_id', $claseId)
                    ->where('tipo_pasajero_id', $tipoId)
                    ->first();

                return [
                    'precio_boleto' => $tarifa ? $tarifa->precio_boleto : null,
                ];
            });
    }
}
