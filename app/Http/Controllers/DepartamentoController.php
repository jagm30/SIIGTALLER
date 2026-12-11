<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Catálogo de departamentos de gobierno que entregan vehículos al taller. */
class DepartamentoController extends Controller
{
    public function index(): View
    {
        return view('departamentos.index', [
            'departamentos' => Departamento::orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(
            ['nombre' => ['required', 'string', 'max:150', 'unique:departamentos,nombre']],
            [],
            ['nombre' => 'nombre del departamento'],
        );

        Departamento::create([
            'nombre' => mb_strtoupper(trim($datos['nombre'])),
            'activo' => true,
            'orden'  => (Departamento::max('orden') ?? 0) + 1,
        ]);

        return back()->with('ok', 'Departamento agregado al catálogo.');
    }

    public function update(Request $request, Departamento $departamento): RedirectResponse
    {
        $datos = $request->validate(
            [
                'nombre' => ['required', 'string', 'max:150', 'unique:departamentos,nombre,' . $departamento->id],
                'orden'  => ['required', 'integer', 'min:1', 'max:999'],
            ],
            [],
            ['nombre' => 'nombre del departamento', 'orden' => 'orden'],
        );

        $departamento->update([
            'nombre' => mb_strtoupper(trim($datos['nombre'])),
            'activo' => $request->boolean('activo'),
            'orden'  => $datos['orden'],
        ]);

        return back()->with('ok', 'Departamento actualizado.');
    }

    /** Si ya se usó en órdenes o vehículos, se desactiva en lugar de borrarse. */
    public function destroy(Departamento $departamento): RedirectResponse
    {
        if ($departamento->ordenes()->exists() || $departamento->vehiculos()->exists()) {
            $departamento->update(['activo' => false]);

            return back()->with('ok', 'El departamento ya se usó en registros, así que se desactivó en lugar de borrarse.');
        }

        $departamento->delete();

        return back()->with('ok', 'Departamento eliminado.');
    }
}
