<?php

namespace App\Http\Controllers;

use App\Http\Requests\VehiculoRequest;
use App\Models\Departamento;
use App\Models\Marca;
use App\Models\ModeloVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehiculoController extends Controller
{
    /** Búsqueda por placas (con o sin guiones), VIN o departamento. */
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));

        $vehiculos = Vehiculo::query()
            ->with(['marca', 'modelo', 'departamento'])
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(fn ($w) => $w
                    ->where('placas_normalizadas', 'like', '%' . Vehiculo::normalizarPlacas($buscar) . '%')
                    ->orWhere('vin', 'like', '%' . strtoupper($buscar) . '%')
                    ->orWhereHas('departamento', fn ($d) => $d->where('nombre', 'like', "%{$buscar}%")));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('vehiculos.index', compact('vehiculos', 'buscar'));
    }

    public function create(Request $request): View
    {
        // Las placas o el VIN llegan prellenados cuando vienen del buscador de recepción sin resultados.
        $vehiculo = new Vehiculo([
            'placas' => $request->query('placas'),
            'vin' => $request->query('vin'),
        ]);

        return view('vehiculos.create', ['vehiculo' => $vehiculo] + $this->listas());
    }

    public function store(VehiculoRequest $request): RedirectResponse
    {
        $vehiculo = Vehiculo::create($this->datosDelVehiculo($request));

        return redirect()->route('vehiculos.show', $vehiculo)->with('ok', 'Vehículo registrado.');
    }

    /** Ficha del vehículo con su historial: lo que se le ha hecho y cuándo le toca volver. */
    public function show(Vehiculo $vehiculo): View
    {
        $vehiculo->load(['marca', 'modelo', 'departamento', 'recordatorios' => fn ($q) => $q->pendientes()]);

        $ordenes = $vehiculo->ordenes()
            ->with(['trabajos', 'refacciones', 'cliente'])
            ->paginate(10);

        return view('vehiculos.show', compact('vehiculo', 'ordenes'));
    }

    public function edit(Vehiculo $vehiculo): View
    {
        return view('vehiculos.edit', ['vehiculo' => $vehiculo] + $this->listas());
    }

    public function update(VehiculoRequest $request, Vehiculo $vehiculo): RedirectResponse
    {
        $vehiculo->update($this->datosDelVehiculo($request));

        return redirect()->route('vehiculos.show', $vehiculo)->with('ok', 'Vehículo actualizado.');
    }

    public function destroy(Vehiculo $vehiculo): RedirectResponse
    {
        if ($vehiculo->ordenes()->exists()) {
            return back()->with('error', 'No se puede eliminar: el vehículo tiene historial de servicio.');
        }

        $vehiculo->delete();

        return redirect()->route('vehiculos.index')->with('ok', 'Vehículo eliminado.');
    }

    /** El QR impreso anterior deja de funcionar (por si se perdió o se filtró). */
    public function regenerarQr(Vehiculo $vehiculo): RedirectResponse
    {
        $vehiculo->regenerarQr();

        return back()->with('ok', 'Se generó un QR nuevo. Imprime otra etiqueta; la anterior ya no funciona.');
    }

    // ── Apoyo ────────────────────────────────────────────────────

    /** Listas para los selects del formulario. */
    private function listas(): array
    {
        return [
            'marcas' => Marca::activas()->with(['modelos' => fn ($q) => $q->activos()])->get(),
            'departamentos' => Departamento::activos()->get(),
        ];
    }

    /**
     * Toma los datos validados y, si escribieron un modelo nuevo, lo da de alta
     * como "por verificar" para que el administrador lo revise después.
     */
    private function datosDelVehiculo(VehiculoRequest $request): array
    {
        $datos = $request->safe()->except(['nuevo_modelo', 'nueva_marca', 'tipo_carroceria']);

        if ($request->filled('nuevo_modelo')) {
            abort_unless($request->user()->tienePermiso('catalogos.alta_rapida'), 403);

            $marca = Marca::firstOrCreate(
                ['nombre' => trim($request->input('nueva_marca'))],
                ['verificado' => false],
            );
            $modelo = ModeloVehiculo::firstOrCreate(
                ['marca_id' => $marca->id, 'nombre' => trim($request->input('nuevo_modelo'))],
                ['tipo_carroceria' => $request->input('tipo_carroceria'), 'verificado' => false],
            );
            $datos['modelo_vehiculo_id'] = $modelo->id;
        }

        // La marca siempre sale del modelo, así nunca quedan desalineadas.
        $datos['marca_id'] = ModeloVehiculo::findOrFail($datos['modelo_vehiculo_id'])->marca_id;

        return $datos;
    }
}
