<?php

namespace App\Http\Controllers;

use App\Models\PreferenciaOperacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Nombre y logos del taller, que se muestran en la barra, el inicio de sesión, el QR y los PDF. */
class IdentidadTallerController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // 2 MB
            'quitar_logo' => ['boolean'],
            'logo_2' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_logo_2' => ['boolean'],
        ], [], ['nombre' => 'nombre del taller', 'logo' => 'logo', 'logo_2' => 'logo 2']);

        PreferenciaOperacion::actualizarIdentidadTaller(
            $datos['nombre'],
            $request->file('logo'),
            $request->boolean('quitar_logo'),
            $request->file('logo_2'),
            $request->boolean('quitar_logo_2'),
            $request->user(),
        );

        return back()->with('ok', 'Datos del taller guardados.');
    }

    /** Público: el logo aparece también en el inicio de sesión y en la página del QR. */
    public function logo(): StreamedResponse
    {
        return PreferenciaOperacion::respuestaLogoTaller() ?? abort(404);
    }

    /** Público, igual que el logo principal. */
    public function logo2(): StreamedResponse
    {
        return PreferenciaOperacion::respuestaLogoTaller(PreferenciaOperacion::LOGO_2) ?? abort(404);
    }
}
