<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ArrendamientoAeropuerto;
use App\Models\ArrendamientoEspacio;
use App\Models\ArrendamientoRegistro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ArrendamientosController extends Controller
{
    private function authorizeView(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isSat() || $u->isConsulta()), 403);
    }

    private function authorizeEdit(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->isAdmin() || $u->isSat()), 403);
    }

    public function index(Request $request): Response
    {
        $this->authorizeView($request);

        $availableYears = ArrendamientoRegistro::select('anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio')
            ->map(fn ($y) => (int) $y)
            ->all();

        $curYear = (int) date('Y');
        foreach ([$curYear, $curYear + 1] as $y) {
            if (!in_array($y, $availableYears, true)) {
                $availableYears[] = $y;
            }
        }
        rsort($availableYears);

        $defaultYear = (int) (ArrendamientoRegistro::max('anio') ?? $curYear);
        $anio = (int) $request->query('anio', (string) $defaultYear);
        if (!in_array($anio, $availableYears, true)) {
            $anio = $defaultYear;
        }

        $aeropuertos = ArrendamientoAeropuerto::where('activo', true)
            ->orderBy('orden')
            ->orderBy('id')
            ->get(['id', 'codigo', 'nombre', 'nombre_oficial', 'orden', 'activo']);

        $reqAero = $request->query('aeropuerto');
        $initialAeropuertoId = ($reqAero && $aeropuertos->contains('id', (int) $reqAero))
            ? (int) $reqAero
            : ($aeropuertos->first()?->id ?? null);

        $reqTab = (string) $request->query('tab', 'mensual');
        $initialTab = in_array($reqTab, ['mensual', 'resumen', 'contratos'], true) ? $reqTab : 'mensual';

        $espacios = ArrendamientoEspacio::whereIn('arrendamiento_aeropuerto_id', $aeropuertos->pluck('id'))
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $espaciosByAero = [];
        foreach ($aeropuertos as $a) {
            $espaciosByAero[$a->id] = [];
        }
        foreach ($espacios as $e) {
            $espaciosByAero[$e->arrendamiento_aeropuerto_id][] = [
                'id' => (int) $e->id,
                'arrendamiento_aeropuerto_id' => (int) $e->arrendamiento_aeropuerto_id,
                'objeto' => $e->objeto,
                'categoria' => $e->categoria,
                'canon_base_bs' => round((float) $e->canon_base_bs, 2),
                'descuento_pct' => round((float) $e->descuento_pct, 2),
                'monto_mensual_fijo_bs' => round((float) $e->monto_mensual_fijo_bs, 2),
                'es_variable' => (bool) $e->es_variable,
                'orden' => (int) $e->orden,
                'activo' => (bool) $e->activo,
            ];
        }

        $registros = ArrendamientoRegistro::where('anio', $anio)
            ->whereIn('arrendamiento_espacio_id', $espacios->pluck('id'))
            ->get(['id', 'arrendamiento_espacio_id', 'mes', 'monto_bs', 'estado', 'observaciones']);

        $registrosByEspacio = [];
        foreach ($registros as $r) {
            $eid = (int) $r->arrendamiento_espacio_id;
            $mes = (int) $r->mes;
            $registrosByEspacio[$eid][$mes] = [
                'id' => (int) $r->id,
                'monto_bs' => round((float) $r->monto_bs, 2),
                'estado' => $r->estado,
                'observaciones' => $r->observaciones ?? '',
            ];
        }

        $user = $request->user();

        return Inertia::render('Arrendamientos/Index', [
            'anio' => $anio,
            'availableYears' => $availableYears,
            'initialAeropuertoId' => $initialAeropuertoId,
            'initialTab' => $initialTab,
            'canEdit' => $user->isAdmin() || $user->isSat(),
            'aeropuertos' => $aeropuertos->map(fn ($a) => [
                'id' => (int) $a->id,
                'codigo' => $a->codigo,
                'nombre' => $a->nombre,
                'nombre_oficial' => $a->nombre_oficial,
            ])->values()->all(),
            'espaciosByAero' => $espaciosByAero,
            'registrosByEspacio' => $registrosByEspacio,
        ]);
    }

    public function saveMonth(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'aeropuerto_id' => ['required', 'integer', 'exists:arrendamiento_aeropuertos,id'],
            'anio' => ['required', 'integer', 'min:2020', 'max:2100'],
            'mes' => ['required', 'integer', 'min:1', 'max:12'],
            'items' => ['required', 'array'],
            'items.*.espacio_id' => ['required', 'integer', 'exists:arrendamiento_espacios,id'],
            'items.*.monto_bs' => ['nullable', 'numeric', 'min:0'],
            'items.*.estado' => ['required', 'in:pendiente,pagado'],
            'items.*.observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $anio = (int) $validated['anio'];
        $mes = (int) $validated['mes'];
        $aeroId = (int) $validated['aeropuerto_id'];
        $validEspacioIds = ArrendamientoEspacio::where('arrendamiento_aeropuerto_id', $aeroId)
            ->pluck('id')
            ->all();

        $saved = 0;
        $removed = 0;

        DB::transaction(function () use ($validated, $anio, $mes, $validEspacioIds, $request, &$saved, &$removed) {
            foreach ($validated['items'] as $item) {
                $espId = (int) $item['espacio_id'];
                if (!in_array($espId, $validEspacioIds, true)) {
                    continue;
                }
                $val = round((float) ($item['monto_bs'] ?? 0), 2);
                if ($val > 0) {
                    ArrendamientoRegistro::updateOrCreate(
                        [
                            'arrendamiento_espacio_id' => $espId,
                            'anio' => $anio,
                            'mes' => $mes,
                        ],
                        [
                            'monto_bs' => $val,
                            'estado' => $item['estado'],
                            'observaciones' => trim((string) ($item['observaciones'] ?? '')) ?: null,
                            'user_id' => $request->user()?->id,
                        ]
                    );
                    $saved++;
                } else {
                    $removed += ArrendamientoRegistro::where('arrendamiento_espacio_id', $espId)
                        ->where('anio', $anio)
                        ->where('mes', $mes)
                        ->delete();
                }
            }
        });

        $mesNombre = ArrendamientoRegistro::MESES[$mes] ?? "Mes {$mes}";

        return redirect()
            ->route('app.arrendamientos.index', ['anio' => $anio, 'aeropuerto' => $aeroId, 'tab' => 'mensual'])
            ->with('success', "{$mesNombre} {$anio} guardado ({$saved} conceptos" . ($removed > 0 ? ", {$removed} limpiados" : '') . ').');
    }

    public function toggleEstado(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'espacio_id' => ['required', 'integer', 'exists:arrendamiento_espacios,id'],
            'anio' => ['required', 'integer'],
            'mes' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $reg = ArrendamientoRegistro::where('arrendamiento_espacio_id', (int) $validated['espacio_id'])
            ->where('anio', (int) $validated['anio'])
            ->where('mes', (int) $validated['mes'])
            ->first();

        if ($reg) {
            $reg->estado = $reg->estado === 'pagado' ? 'pendiente' : 'pagado';
            $reg->save();
        }

        return back();
    }

    public function storeAeropuerto(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:10', 'unique:arrendamiento_aeropuertos,codigo'],
            'nombre' => ['required', 'string', 'max:100'],
            'nombre_oficial' => ['nullable', 'string', 'max:180'],
            'anio' => ['nullable', 'integer'],
        ]);

        $aero = ArrendamientoAeropuerto::create([
            'codigo' => strtoupper(trim($validated['codigo'])),
            'nombre' => strtoupper(trim($validated['nombre'])),
            'nombre_oficial' => trim((string) ($validated['nombre_oficial'] ?? '')) ?: null,
            'orden' => (int) ArrendamientoAeropuerto::max('orden') + 10,
            'activo' => true,
        ]);

        return redirect()
            ->route('app.arrendamientos.index', [
                'anio' => $validated['anio'] ?? date('Y'),
                'aeropuerto' => $aero->id,
                'tab' => 'contratos',
            ])
            ->with('success', "Aeropuerto {$aero->nombre} ({$aero->codigo}) creado.");
    }

    public function saveEspacio(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:arrendamiento_espacios,id'],
            'arrendamiento_aeropuerto_id' => ['required', 'integer', 'exists:arrendamiento_aeropuertos,id'],
            'objeto' => ['required', 'string', 'max:200'],
            'categoria' => ['required', 'in:arrendamiento,telefonia,energia_electrica'],
            'canon_base_bs' => ['required', 'numeric', 'min:0'],
            'descuento_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'monto_mensual_fijo_bs' => ['required', 'numeric', 'min:0'],
            'es_variable' => ['required', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
            'anio' => ['nullable', 'integer'],
        ]);

        $isEdit = !empty($validated['id']);
        $aeroId = (int) $validated['arrendamiento_aeropuerto_id'];
        $orden = $isEdit
            ? (ArrendamientoEspacio::find((int) $validated['id'])?->orden ?? 100)
            : ((int) ArrendamientoEspacio::where('arrendamiento_aeropuerto_id', $aeroId)->max('orden') + 10);

        ArrendamientoEspacio::updateOrCreate(
            ['id' => $validated['id'] ?? null],
            [
                'arrendamiento_aeropuerto_id' => $aeroId,
                'objeto' => trim($validated['objeto']),
                'categoria' => $validated['categoria'],
                'canon_base_bs' => round((float) $validated['canon_base_bs'], 2),
                'descuento_pct' => round((float) $validated['descuento_pct'], 2),
                'monto_mensual_fijo_bs' => $validated['es_variable'] ? 0.00 : round((float) $validated['monto_mensual_fijo_bs'], 2),
                'es_variable' => (bool) $validated['es_variable'],
                'orden' => $orden,
                'activo' => $validated['activo'] ?? true,
            ]
        );

        return redirect()
            ->route('app.arrendamientos.index', [
                'anio' => $validated['anio'] ?? date('Y'),
                'aeropuerto' => $aeroId,
                'tab' => 'contratos',
            ])
            ->with(
                'success',
                $isEdit
                    ? 'Contrato actualizado (los registros mensuales históricos permanecen intactos).'
                    : 'Nuevo espacio/contrato registrado correctamente.'
            );
    }

    public function toggleEspacio(Request $request, ArrendamientoEspacio $espacio): RedirectResponse
    {
        $this->authorizeEdit($request);

        $espacio->activo = !$espacio->activo;
        $espacio->save();

        return back()->with('success', $espacio->activo ? 'Espacio reactivado.' : 'Espacio desactivado.');
    }
}
