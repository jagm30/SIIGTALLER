<?php

namespace App\Http\Controllers;

use App\Enums\EstadoOrden;
use App\Enums\Rol;
use App\Enums\TipoOrden;
use App\Models\Cliente;
use App\Models\Departamento;
use App\Models\OrdenServicio;
use App\Models\PreferenciaOperacion;
use App\Models\Refaccion;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\User;
use App\Models\Vehiculo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Órdenes de servicio. Las reglas del negocio (ciclo de estados, recepción obligatoria,
 * entrega obligatoria, recordatorios) viven en el modelo OrdenServicio; aquí solo
 * recibimos la petición, llamamos al modelo y respondemos.
 */
class OrdenServicioController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $estado = EstadoOrden::tryFrom((string) $request->query('estado'));
        $buscar = trim((string) $request->query('buscar'));

        $ordenes = OrdenServicio::query()
            ->with(['vehiculo.marca', 'vehiculo.modelo', 'cliente', 'mecanicoResponsable', 'departamento'])
            ->when($user->esMecanico(), fn ($q) => $q->asignadasA($user))
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('folio', 'like', "%{$buscar}%")
                ->orWhereHas('vehiculo', fn ($v) => $v->where('placas_normalizadas', 'like', '%' . Vehiculo::normalizarPlacas($buscar) . '%'))))
            ->latest('fecha_ingreso')
            ->paginate(25)
            ->withQueryString();

        return view('ordenes.index', compact('ordenes', 'estado', 'buscar'));
    }

    /**
     * Paso 1 de la recepción: buscar el vehículo por placas o VIN.
     * Si viene ?vehiculo_id=, ya se muestra el formulario para abrir la orden.
     */
    public function create(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));
        $vehiculo = Vehiculo::with(['marca', 'modelo', 'departamento', 'ordenAbierta'])->find($request->integer('vehiculo_id'));
        $departamentos = Departamento::activos()->get();
        $departamentoId = $request->integer('departamento_id') ?: $vehiculo?->departamento_id;

        // Se propone a quien lo trajo la última vez; si hoy es otra persona, se cambia.
        $personas = $vehiculo ? Cliente::orderBy('nombre')->get(['id', 'nombre', 'apellidos', 'razon_social', 'tipo_persona', 'telefono']) : collect();
        $entregoId = $vehiculo?->ordenes()->value('cliente_id');

        $encontrados = $buscar === '' ? collect() : Vehiculo::query()
            ->with(['marca', 'modelo', 'departamento'])
            ->where(fn ($q) => $q->porPlacas($buscar)->orWhere('vin', strtoupper($buscar)))
            ->limit(10)
            ->get();

        // Para órdenes de garantía: las últimas órdenes entregadas de este vehículo.
        $anteriores = $vehiculo?->ordenes()->where('estado', EstadoOrden::Entregado)->limit(10)->get() ?? collect();

        return view('ordenes.create', compact('vehiculo', 'encontrados', 'buscar', 'anteriores', 'departamentos', 'departamentoId', 'personas', 'entregoId'));
    }

    /** Abre la orden y manda directo a capturar la recepción. */
    public function store(Request $request): RedirectResponse
    {
        $personaNueva = $request->filled('nueva_persona_nombre');

        $datos = $request->validate([
            'vehiculo_id' => ['required', 'exists:vehiculos,id'],
            'cliente_id' => [Rule::requiredIf(! $personaNueva), 'nullable', 'exists:clientes,id'],
            'nueva_persona_nombre' => ['nullable', 'string', 'max:150'],
            'nueva_persona_apellidos' => ['nullable', 'string', 'max:150'],
            'nueva_persona_telefono' => [Rule::requiredIf($personaNueva), 'nullable', 'string', 'max:20'],
            'departamento_id' => ['nullable', 'exists:departamentos,id'],
            'motivo_ingreso' => ['required', 'string', 'max:2000'],
            'tipo' => ['required', Rule::enum(TipoOrden::class)],
            'orden_garantia_de_id' => ['nullable', 'required_if:tipo,garantia', 'exists:ordenes_servicio,id'],
            'hora_recepcion' => ['nullable', 'date_format:H:i'],
            'fecha_promesa' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'hora_recepcion' => 'hora de recepción', 'motivo_ingreso' => 'motivo de ingreso', 'orden_garantia_de_id' => 'orden original',
            'departamento_id' => 'departamento', 'cliente_id' => 'quién entregó',
            'nueva_persona_nombre' => 'nombre de quien entregó', 'nueva_persona_telefono' => 'teléfono de quien entregó',
        ]);

        if ($personaNueva) {
            Gate::authorize('clientes.gestionar');
        }

        // Si la orden no se puede abrir, la persona nueva tampoco se queda registrada.
        $orden = DB::transaction(fn () => OrdenServicio::abrir(
            vehiculo: Vehiculo::findOrFail($datos['vehiculo_id']),
            recepcionista: $request->user(),
            motivoIngreso: $datos['motivo_ingreso'],
            entrego: $personaNueva
                ? Cliente::create([
                    'nombre' => $datos['nueva_persona_nombre'],
                    'apellidos' => $datos['nueva_persona_apellidos'] ?? null,
                    'telefono' => $datos['nueva_persona_telefono'],
                ])
                : Cliente::findOrFail($datos['cliente_id']),
            tipo: TipoOrden::from($datos['tipo']),
            garantiaDe: isset($datos['orden_garantia_de_id']) ? OrdenServicio::find($datos['orden_garantia_de_id']) : null,
            sucursalId: $request->user()->sucursal_id ?? $this->sucursalPorDefecto(),
            fechaIngreso: isset($datos['hora_recepcion']) ? today()->setTimeFromTimeString($datos['hora_recepcion']) : null,
        ));

        if (! empty($datos['fecha_promesa'])) {
            $orden->update(['fecha_promesa' => $datos['fecha_promesa']]);
        }

        if (! empty($datos['departamento_id'])) {
            $orden->update(['departamento_id' => $datos['departamento_id']]);
        }

        return redirect()->route('inspecciones.edit', $orden->recepcion)
            ->with('ok', "Orden {$orden->folio} abierta. Captura la recepción del vehículo.");
    }

    public function show(OrdenServicio $orden): View
    {
        Gate::authorize('ver-orden', $orden);

        $orden->load([
            'vehiculo.marca', 'vehiculo.modelo', 'cliente', 'departamento', 'recibidoPor', 'mecanicoResponsable', 'entregadoPor',
            'recepcion.realizadaPor', 'recepcion.fotos.anguloFoto', 'recepcion.danios',
            'entrega.realizadaPor', 'entrega.fotos.anguloFoto', 'entrega.danios',
            'trabajos.mecanicos', 'trabajos.servicio',
            'refacciones.trabajo',
            'bitacoraEstados.usuario',
        ]);

        return view('ordenes.show', [
            'orden' => $orden,
            'mecanicos' => User::activos()->conRol(Rol::Mecanico)->orderBy('name')->get(),
            // Cargamos las sugeridas con su pivote para renderizar los checkboxes individuales en el panel.
            'servicios' => $servicios = Servicio::activos()->with('refaccionesSugeridas')->withCount('refaccionesSugeridas')->get(),
            // JSON listo para el JS del panel: { servicioId: [{id, descripcion, cantidad, unidad}] }
            'sugeridasJson' => $servicios->mapWithKeys(fn ($s) => [
                $s->id => $s->refaccionesSugeridas->map(fn ($r) => [
                    'id'          => $r->id,
                    'descripcion' => $r->descripcion,
                    'cantidad'    => (float) $r->pivot->cantidad,
                    'unidad'      => $r->unidad->label(),
                ]),
            ])->toJson(),
            'refaccionesCatalogo' => Refaccion::activas()->get(),
            // Si está apagado en Preferencias, los mecánicos no capturan horas en sus trabajos.
            'registraHoras' => PreferenciaOperacion::bool('mecanicos_registran_horas', $orden->sucursal_id, true),
        ]);
    }

    /** Hoja "Entrega de piezas usadas": las piezas devueltas son las refacciones usadas en la orden. */
    public function piezasUsadas(OrdenServicio $orden): Response|RedirectResponse
    {
        Gate::authorize('ver-orden', $orden);

        if (! $orden->refacciones()->exists()) {
            return back()->with('error', 'La orden no tiene refacciones registradas.');
        }

        $orden->load(['vehiculo.marca', 'vehiculo.modelo', 'refacciones']);

        return Pdf::loadView('ordenes.pdf_piezas_usadas', ['orden' => $orden])
            ->setPaper('letter')
            ->stream('piezas-usadas-' . $orden->folio . '.pdf');
    }

    /** Datos generales: mecánico responsable, observaciones, fecha promesa y descuento. */
    public function update(Request $request, OrdenServicio $orden): RedirectResponse
    {
        Gate::authorize('ver-orden', $orden);
        $user = $request->user();

        if ($orden->estaCerrada()) {
            return back()->with('error', 'La orden está cerrada y ya no se puede modificar.');
        }

        $datos = $request->validate([
            'mecanico_responsable_id' => ['nullable', Rule::exists('users', 'id')->where('rol', Rol::Mecanico->value)],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'fecha_promesa' => ['nullable', 'date'],
            // El descuento puede ser una cantidad en pesos o un porcentaje del subtotal.
            'descuento_tipo' => ['nullable', Rule::in(['monto', 'porcentaje'])],
            'descuento' => ['nullable', 'numeric', 'min:0', Rule::when($request->input('descuento_tipo') === 'porcentaje', ['max:100'])],
        ], ['descuento.max' => 'El descuento en porcentaje no puede ser mayor a 100.']);

        // Cada rol solo cambia lo que le corresponde.
        if ($user->esMecanico()) {
            $datos = array_intersect_key($datos, array_flip(['observaciones']));
        }
        if (! $user->can('precios.ver', $orden)) {
            unset($datos['descuento']);
        }

        $tipoDescuento = $datos['descuento_tipo'] ?? 'monto';
        unset($datos['descuento_tipo']);

        if (array_key_exists('descuento', $datos) && $tipoDescuento === 'porcentaje') {
            // Guardamos el porcentaje; recalcularTotales() saca la cantidad en pesos.
            $datos['descuento_porcentaje'] = $datos['descuento'];
            $datos['descuento'] = null;
        } elseif (array_key_exists('descuento', $datos)) {
            $datos['descuento_porcentaje'] = null;
        }

        $orden->update($datos);

        if (array_key_exists('descuento', $datos)) {
            $orden->recalcularTotales();
        }

        return back()->with('ok', 'Orden actualizada.');
    }

    /** Mueve la orden en su ciclo de vida. El modelo valida rol, transición y requisitos. */
    public function cambiarEstado(Request $request, OrdenServicio $orden): RedirectResponse
    {
        Gate::authorize('ver-orden', $orden);

        $datos = $request->validate([
            'estado' => ['required', Rule::enum(EstadoOrden::class)->only(EstadoOrden::enUsoTodos())],
            'comentario' => ['nullable', 'string', 'max:255'],
        ]);

        $nuevo = EstadoOrden::from($datos['estado']);
        $orden->cambiarEstado($nuevo, $request->user(), $datos['comentario'] ?? null);

        return back()->with('ok', "La orden pasó a «{$nuevo->label()}».");
    }

    /**
     * Asigna mecánico, guarda las notas de diagnóstico y mueve la orden a «Diagnóstico».
     * Solo Admin y Mecánico pueden ejecutar esta transición (lo valida el modelo).
     */
    public function iniciarDiagnostico(Request $request, OrdenServicio $orden): RedirectResponse
    {
        Gate::authorize('ver-orden', $orden);

        $datos = $request->validate([
            'mecanico_responsable_id' => ['nullable', Rule::exists('users', 'id')->where('rol', Rol::Mecanico->value)],
            'diagnostico'             => ['nullable', 'string', 'max:5000'],
        ], [], ['mecanico_responsable_id' => 'mecánico responsable']);

        $orden->update([
            'mecanico_responsable_id' => $datos['mecanico_responsable_id'] ?? $orden->mecanico_responsable_id,
            'diagnostico'             => $datos['diagnostico'] ?? $orden->diagnostico,
        ]);

        $orden->cambiarEstado(EstadoOrden::PorAutorizar, $request->user());

        return back()->with('ok', 'Diagnóstico registrado. La orden queda en espera de autorización del cliente.');
    }

    /** Crea (o retoma) la entrega y manda a la pantalla donde se revisa con el cliente. */
    public function iniciarEntrega(Request $request, OrdenServicio $orden): RedirectResponse
    {
        if ($orden->estado !== EstadoOrden::Terminado) {
            return back()->with('error', 'La entrega se hace cuando la orden está terminada.');
        }

        $entrega = $orden->iniciarEntrega($request->user());

        return redirect()->route('inspecciones.edit', $entrega);
    }

    /** Para el administrador, que no tiene sucursal fija: usa la primera sucursal activa. */
    private function sucursalPorDefecto(): ?int
    {
        return Sucursal::where('activo', true)->orderBy('id')->value('id');
    }
}
