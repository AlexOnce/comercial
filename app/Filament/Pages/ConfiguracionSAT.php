<?php

namespace App\Filament\Pages;

use App\Models\Configuracion;
use App\Models\Regional;
use App\Models\RegionalServiceTarifa;
use App\Models\RegistroServicioSat;
use App\Models\RegistroServicioSatDetalle;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\TipoCambioSat;
use App\Services\SatTarifaService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class ConfiguracionSAT extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected string $view = 'filament.pages.configuracion-sat';
    protected static ?string $slug = 'configuracion-sat';
    protected static ?string $title = 'Configuración SAT';
    protected static ?string $navigationLabel = 'Configuración SAT';
    protected static \UnitEnum|string|null $navigationGroup = 'Servicios SAT';
    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat() || auth()->user()?->isConsulta();
    }

    public function canEdit(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isSat();
    }

    public string $activeTab = 'tarifas'; // tarifas | tipo_cambio | catalogos

    // Tab 1: Tarifario por Regional
    public ?int $selectedRegionalId = null;
    public string $filtroServicios = 'activos'; // activos | todos
    public string $searchServicio = '';
    public array $tarifaRows = [];

    // Alta rápida de servicio desde Tab 1
    public bool $showQuickNewService = false;
    public string $quickSrvName = '';
    public ?int $quickSrvCategoryId = null;
    public string $quickSrvPrice = '0.00';
    public string $quickSrvCurrency = 'BOB';
    public bool $quickSrvVariable = false;

    // Tab 2: Tipo de Cambio Diario
    public string $fxFecha = '';
    public string $fxValor = '';
    public string $fxObs = '';
    public string $fxYear = '';
    public string $fxMonth = '';
    public string $tcFallback = '11.9200';

    // Tab 3: Catálogos (Regionales, Categorías, Servicios)
    public string $catalogSubTab = 'servicios'; // servicios | categorias | regionales

    // CRUD Regionales
    public ?int $editingRegionalId = null;
    public string $regName = '';

    // CRUD Categorías
    public ?int $editingCategoryId = null;
    public string $catName = '';
    public string $catCurrency = 'USD';

    // CRUD Servicios
    public ?int $editingServiceId = null;
    public string $srvName = '';
    public ?int $srvCategoryId = null;
    public string $srvUnitValue = '0.00';
    public string $srvCurrency = 'USD';
    public string $catalogSrvSearch = '';

    public function mount(): void
    {
        $firstRegional = Regional::orderBy('id')->first();
        if ($firstRegional) {
            $this->selectedRegionalId = $firstRegional->id;
            $this->loadRegionalTarifas();
        }

        $firstCat = ServiceCategory::orderBy('id')->first();
        $this->quickSrvCategoryId = $firstCat?->id;
        $this->srvCategoryId = $firstCat?->id;

        $this->fxFecha = date('Y-m-d');
        $this->fxYear = date('Y');
        $this->fxMonth = date('m');
        $this->tcFallback = (string) Configuracion::getVal('tipo_cambio_dolar', '11.9200');
        $this->fxValor = number_format(SatTarifaService::getTipoCambioForDate($this->fxFecha), 4, '.', '');
    }

    public function selectRegional(int $regionalId): void
    {
        $this->selectedRegionalId = $regionalId;
        $this->loadRegionalTarifas();
    }

    public function loadRegionalTarifas(): void
    {
        $this->tarifaRows = [];
        if (!$this->selectedRegionalId) {
            return;
        }

        $existing = RegionalServiceTarifa::where('regional_id', $this->selectedRegionalId)
            ->get()
            ->keyBy('service_id');

        $categorias = ServiceCategory::with(['services' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get();

        foreach ($categorias as $cat) {
            foreach ($cat->services as $srv) {
                $t = $existing->get($srv->id);
                $price = $t ? floatval($t->unit_price) : floatval($srv->unit_value);
                $this->tarifaRows[$srv->id] = [
                    'activo' => $t ? (bool) $t->activo : false,
                    'unit_price' => $this->formatPrice($price),
                    'currency' => $t ? ($t->currency ?: 'USD') : ($srv->currency ?: 'USD'),
                    'precio_variable' => $t ? (bool) $t->precio_variable : false,
                ];
            }
        }
    }

    private function formatPrice(float $price): string
    {
        $s = rtrim(rtrim(number_format($price, 4, '.', ''), '0'), '.');
        if (!str_contains($s, '.')) {
            return number_format($price, 2, '.', '');
        }
        return strlen(explode('.', $s)[1]) === 1 ? $s . '0' : $s;
    }

    public function saveRegionalTarifas(): void
    {
        if (!$this->canEdit()) {
            Notification::make()->title('Solo lectura')->warning()->send();
            return;
        }

        if (!$this->selectedRegionalId) {
            return;
        }

        $regional = Regional::find($this->selectedRegionalId);
        if (!$regional) {
            return;
        }

        DB::transaction(function () {
            $orden = 10;
            foreach ($this->tarifaRows as $serviceId => $row) {
                $activo = !empty($row['activo']);
                $price = max(0, floatval(str_replace(',', '.', (string) ($row['unit_price'] ?? 0))));
                $currency = in_array($row['currency'] ?? 'USD', ['USD', 'BOB'], true) ? $row['currency'] : 'USD';
                $variable = !empty($row['precio_variable']);

                $existing = RegionalServiceTarifa::where('regional_id', $this->selectedRegionalId)
                    ->where('service_id', $serviceId)
                    ->first();

                if ($activo || $existing) {
                    RegionalServiceTarifa::updateOrCreate(
                        [
                            'regional_id' => $this->selectedRegionalId,
                            'service_id' => $serviceId,
                        ],
                        [
                            'unit_price' => round($price, 4),
                            'currency' => $currency,
                            'precio_variable' => $variable,
                            'activo' => $activo,
                            'orden' => $existing ? $existing->orden : $orden,
                        ]
                    );
                }
                $orden += 10;
            }
        });

        $this->loadRegionalTarifas();

        Notification::make()
            ->title('Tarifario actualizado')
            ->body("Se guardó la configuración SAT de {$regional->name}. Los registros históricos mantienen su tarifa congelada.")
            ->success()
            ->send();
    }

    public function createQuickService(): void
    {
        if (!$this->canEdit()) {
            return;
        }

        $name = mb_strtoupper(trim($this->quickSrvName));
        $catId = intval($this->quickSrvCategoryId);
        $price = max(0, floatval(str_replace(',', '.', $this->quickSrvPrice)));
        $currency = in_array($this->quickSrvCurrency, ['USD', 'BOB'], true) ? $this->quickSrvCurrency : 'BOB';

        if ($name === '' || !$catId || !ServiceCategory::whereKey($catId)->exists()) {
            Notification::make()
                ->title('Datos incompletos')
                ->body('Ingrese el nombre del servicio y seleccione una categoría.')
                ->warning()
                ->send();
            return;
        }

        DB::transaction(function () use ($name, $catId, $price, $currency) {
            $srv = Service::create([
                'service_category_id' => $catId,
                'name' => $name,
                'unit_value' => round($price, 4),
                'currency' => $currency,
            ]);

            if ($this->selectedRegionalId) {
                $maxOrden = intval(RegionalServiceTarifa::where('regional_id', $this->selectedRegionalId)->max('orden'));
                RegionalServiceTarifa::create([
                    'regional_id' => $this->selectedRegionalId,
                    'service_id' => $srv->id,
                    'unit_price' => round($price, 4),
                    'currency' => $currency,
                    'precio_variable' => $this->quickSrvVariable,
                    'activo' => true,
                    'orden' => $maxOrden + 10,
                ]);
            }
        });

        $this->quickSrvName = '';
        $this->quickSrvPrice = '0.00';
        $this->quickSrvVariable = false;
        $this->showQuickNewService = false;
        $this->loadRegionalTarifas();

        Notification::make()
            ->title('Servicio creado y activado')
            ->body("Se agregó {$name} al catálogo y se activó en la regional actual.")
            ->success()
            ->send();
    }

    // ---- TAB 2: TIPO DE CAMBIO DIARIO ----

    public function saveDailyFx(): void
    {
        if (!$this->canEdit()) {
            return;
        }

        $tc = floatval(str_replace(',', '.', $this->fxValor));
        if (empty($this->fxFecha) || $tc <= 0) {
            Notification::make()
                ->title('Datos incompletos')
                ->body('Ingrese una fecha válida y un tipo de cambio mayor a 0.')
                ->warning()
                ->send();
            return;
        }

        SatTarifaService::saveTipoCambioForDate(
            $this->fxFecha,
            $tc,
            trim($this->fxObs) ?: null,
            auth()->id()
        );

        $parsed = Carbon::parse($this->fxFecha);
        $this->fxYear = $parsed->format('Y');
        $this->fxMonth = $parsed->format('m');
        $this->fxObs = '';

        Notification::make()
            ->title('Tipo de cambio guardado')
            ->body("TC {$parsed->format('d/m/Y')}: Bs. " . number_format($tc, 4) . ' por USD.')
            ->success()
            ->send();
    }

    public function editDailyFx(int $id): void
    {
        $row = TipoCambioSat::find($id);
        if (!$row) {
            return;
        }
        $this->fxFecha = $row->fecha->format('Y-m-d');
        $this->fxValor = number_format(floatval($row->tipo_cambio), 4, '.', '');
        $this->fxObs = (string) ($row->observaciones ?? '');
    }

    public function deleteDailyFx(int $id): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $row = TipoCambioSat::find($id);
        if ($row) {
            $fechaStr = $row->fecha->format('d/m/Y');
            $row->delete();
            Notification::make()
                ->title('Tipo de cambio eliminado')
                ->body("Se eliminó el TC del {$fechaStr}.")
                ->success()
                ->send();
        }
    }

    public function saveFallbackTc(): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $tc = floatval(str_replace(',', '.', $this->tcFallback));
        if ($tc <= 0) {
            Notification::make()->title('Valor inválido')->warning()->send();
            return;
        }
        Configuracion::setVal('tipo_cambio_dolar', number_format($tc, 4, '.', ''));
        $this->tcFallback = number_format($tc, 4, '.', '');

        Notification::make()
            ->title('Respaldo actualizado')
            ->body('Tipo de cambio de respaldo guardado en Bs. ' . number_format($tc, 4))
            ->success()
            ->send();
    }

    // ---- TAB 3: CATÁLOGOS INTEGRADOS ----

    public function saveRegional(): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $name = mb_strtoupper(trim($this->regName));
        if ($name === '') {
            Notification::make()->title('Ingrese el nombre de la regional')->warning()->send();
            return;
        }

        if ($this->editingRegionalId) {
            Regional::whereKey($this->editingRegionalId)->update(['name' => $name]);
            $msg = "Regional actualizada a {$name}.";
        } else {
            if (Regional::whereRaw('UPPER(name) = ?', [$name])->exists()) {
                Notification::make()->title('Ya existe')->body("La regional {$name} ya está registrada.")->warning()->send();
                return;
            }
            Regional::create(['name' => $name]);
            $msg = "Regional {$name} creada.";
        }

        $this->editingRegionalId = null;
        $this->regName = '';
        Notification::make()->title('Guardado')->body($msg)->success()->send();
    }

    public function editRegional(int $id): void
    {
        $r = Regional::find($id);
        if ($r) {
            $this->editingRegionalId = $r->id;
            $this->regName = $r->name;
        }
    }

    public function cancelEditRegional(): void
    {
        $this->editingRegionalId = null;
        $this->regName = '';
    }

    public function deleteRegional(int $id): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $r = Regional::find($id);
        if (!$r) {
            return;
        }
        if (RegistroServicioSat::where('regional_id', $id)->exists()) {
            Notification::make()
                ->title('No se puede eliminar')
                ->body("{$r->name} ya tiene registros SAT asociados.")
                ->danger()
                ->send();
            return;
        }
        $name = $r->name;
        $r->delete();
        if ($this->selectedRegionalId === $id) {
            $this->selectedRegionalId = Regional::orderBy('id')->value('id');
            $this->loadRegionalTarifas();
        }
        Notification::make()->title('Regional eliminada')->body("Se eliminó {$name}.")->success()->send();
    }

    public function saveCategory(): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $name = mb_strtoupper(trim($this->catName));
        $currency = in_array($this->catCurrency, ['USD', 'BOB'], true) ? $this->catCurrency : 'USD';
        if ($name === '') {
            Notification::make()->title('Ingrese el nombre de la categoría')->warning()->send();
            return;
        }

        if ($this->editingCategoryId) {
            ServiceCategory::whereKey($this->editingCategoryId)->update([
                'name' => $name,
                'currency' => $currency,
            ]);
            $msg = "Categoría actualizada.";
        } else {
            ServiceCategory::create(['name' => $name, 'currency' => $currency]);
            $msg = "Categoría {$name} creada.";
        }

        $this->editingCategoryId = null;
        $this->catName = '';
        $this->catCurrency = 'USD';
        Notification::make()->title('Guardado')->body($msg)->success()->send();
    }

    public function editCategory(int $id): void
    {
        $c = ServiceCategory::find($id);
        if ($c) {
            $this->editingCategoryId = $c->id;
            $this->catName = $c->name;
            $this->catCurrency = $c->currency ?: 'USD';
        }
    }

    public function cancelEditCategory(): void
    {
        $this->editingCategoryId = null;
        $this->catName = '';
        $this->catCurrency = 'USD';
    }

    public function deleteCategory(int $id): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $c = ServiceCategory::withCount('services')->find($id);
        if (!$c) {
            return;
        }
        if ($c->services_count > 0) {
            Notification::make()
                ->title('No se puede eliminar')
                ->body("Esta categoría tiene {$c->services_count} servicio(s) asociados.")
                ->danger()
                ->send();
            return;
        }
        $c->delete();
        Notification::make()->title('Categoría eliminada')->success()->send();
    }

    public function saveService(): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $name = mb_strtoupper(trim($this->srvName));
        $catId = intval($this->srvCategoryId);
        $price = max(0, floatval(str_replace(',', '.', $this->srvUnitValue)));
        $currency = in_array($this->srvCurrency, ['USD', 'BOB'], true) ? $this->srvCurrency : 'USD';

        if ($name === '' || !$catId) {
            Notification::make()->title('Complete nombre y categoría del servicio')->warning()->send();
            return;
        }

        if ($this->editingServiceId) {
            Service::whereKey($this->editingServiceId)->update([
                'service_category_id' => $catId,
                'name' => $name,
                'unit_value' => round($price, 4),
                'currency' => $currency,
            ]);
            $msg = "Servicio {$name} actualizado.";
        } else {
            Service::create([
                'service_category_id' => $catId,
                'name' => $name,
                'unit_value' => round($price, 4),
                'currency' => $currency,
            ]);
            $msg = "Servicio {$name} creado en el catálogo.";
        }

        $this->editingServiceId = null;
        $this->srvName = '';
        $this->srvUnitValue = '0.00';
        $this->loadRegionalTarifas();
        Notification::make()->title('Guardado')->body($msg)->success()->send();
    }

    public function editService(int $id): void
    {
        $s = Service::find($id);
        if ($s) {
            $this->editingServiceId = $s->id;
            $this->srvName = $s->name;
            $this->srvCategoryId = $s->service_category_id;
            $this->srvUnitValue = $this->formatPrice(floatval($s->unit_value));
            $this->srvCurrency = $s->currency ?: 'USD';
        }
    }

    public function cancelEditService(): void
    {
        $this->editingServiceId = null;
        $this->srvName = '';
        $this->srvUnitValue = '0.00';
    }

    public function deleteService(int $id): void
    {
        if (!$this->canEdit()) {
            return;
        }
        $s = Service::find($id);
        if (!$s) {
            return;
        }
        if (RegistroServicioSatDetalle::where('service_id', $id)->exists()) {
            Notification::make()
                ->title('No se puede eliminar')
                ->body('Este servicio ya tiene registros históricos SAT. Desactívelo en el Tarifario por Regional.')
                ->danger()
                ->send();
            return;
        }
        $name = $s->name;
        $s->delete();
        $this->loadRegionalTarifas();
        Notification::make()->title('Servicio eliminado')->body("Se eliminó {$name}.")->success()->send();
    }

    public function getViewData(): array
    {
        $regionals = Regional::withCount([
            'tarifasSat as activos_count' => fn ($q) => $q->where('activo', true),
            'serviciosSat as registros_count',
        ])->orderBy('id')->get();

        $selectedRegional = $regionals->firstWhere('id', $this->selectedRegionalId);

        $allCategorias = ServiceCategory::withCount('services')->orderBy('id')->get();

        $search = mb_strtolower(trim($this->searchServicio));
        $categoriasRaw = ServiceCategory::with(['services' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get();

        $categoriasFiltradas = collect();
        foreach ($categoriasRaw as $cat) {
            $svcs = $cat->services->filter(function ($srv) use ($search) {
                $row = $this->tarifaRows[$srv->id] ?? ['activo' => false];
                if ($this->filtroServicios === 'activos' && empty($row['activo'])) {
                    return false;
                }
                if ($search !== '' && !str_contains(mb_strtolower($srv->name), $search)) {
                    return false;
                }
                return true;
            })->values();

            if ($svcs->isNotEmpty()) {
                $clone = clone $cat;
                $clone->setRelation('services', $svcs);
                $categoriasFiltradas->push($clone);
            }
        }

        $fxYears = TipoCambioSat::selectRaw('YEAR(fecha) as yr')
            ->distinct()
            ->orderBy('yr', 'desc')
            ->pluck('yr')
            ->map(fn ($y) => (string) $y)
            ->toArray();
        if (!in_array(date('Y'), $fxYears, true)) {
            array_unshift($fxYears, date('Y'));
        }

        $fxList = TipoCambioSat::whereYear('fecha', $this->fxYear ?: date('Y'))
            ->whereMonth('fecha', $this->fxMonth ?: date('m'))
            ->orderBy('fecha', 'desc')
            ->get();

        $catSearch = mb_strtolower(trim($this->catalogSrvSearch));
        $catalogServices = Service::with('category')
            ->orderBy('service_category_id')
            ->orderBy('id')
            ->get()
            ->filter(fn ($s) => $catSearch === '' || str_contains(mb_strtolower($s->name . ' ' . ($s->category?->name ?? '')), $catSearch))
            ->values();

        return [
            'regionals' => $regionals,
            'selectedRegional' => $selectedRegional,
            'categorias' => $categoriasFiltradas,
            'allCategorias' => $allCategorias,
            'catalogServices' => $catalogServices,
            'fxYears' => $fxYears,
            'fxList' => $fxList,
            'canEdit' => $this->canEdit(),
        ];
    }
}
