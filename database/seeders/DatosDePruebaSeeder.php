<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Cliente;
use App\Models\ModeloVehiculo;
use App\Models\Refaccion;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Database\Seeder;

/**
 * Datos de PRUEBA para desarrollo. No lo corras en producción.
 *
 *   php artisan db:seed --class=DatosDePruebaSeeder
 *
 * Usuarios (contraseña: password):
 *   admin@taller.test       administrador
 *   recepcion@taller.test   recepcionista
 *   mecanico@taller.test    mecanico
 *   mecanico2@taller.test   mecanico
 *
 * Crea usuarios, servicios, refacciones, clientes y vehículos. No crea órdenes de servicio.
 *
 * Requiere el catálogo de marcas y modelos.
 */
class DatosDePruebaSeeder extends Seeder
{
    public function run(): void
    {
        if (Cliente::withTrashed()->exists()) {
            $this->command?->warn('Ya hay clientes en la base de datos; no se crean datos de prueba. Usa migrate:fresh --seed para empezar de cero.');

            return;
        }

        $sucursal = Sucursal::firstOrCreate(['nombre' => 'Matriz'], ['prefijo_folio' => 'MTZ']);

        // ── Usuarios ────────────────────────────────────────────
        $this->usuario('Administrador', 'admin@taller.test', Rol::Administrador, null);
        $this->usuario('Ana López', 'recepcion@taller.test', Rol::Recepcionista, $sucursal->id);
        $this->usuario('Luis Hernández', 'mecanico@taller.test', Rol::Mecanico, $sucursal->id);
        $this->usuario('Pedro Gómez', 'mecanico2@taller.test', Rol::Mecanico, $sucursal->id);

        // ── Catálogo de servicios y refacciones ─────────────────
        $s = $this->servicios();
        $r = $this->refacciones();

        $s['aceite']->refaccionesSugeridas()->syncWithoutDetaching([
            $r['filtro_aceite']->id => ['cantidad' => 1],
            $r['aceite']->id => ['cantidad' => 4.5],
        ]);
        $s['afinacion']->refaccionesSugeridas()->syncWithoutDetaching([
            $r['bujia']->id => ['cantidad' => 4],
            $r['filtro_aire']->id => ['cantidad' => 1],
            $r['filtro_gasolina']->id => ['cantidad' => 1],
        ]);

        // ── Clientes y vehículos ────────────────────────────────
        $juan = Cliente::create(['nombre' => 'Juan', 'apellidos' => 'Pérez Ruiz', 'telefono' => '9611234567', 'email' => 'juan.perez@example.com']);
        $maria = Cliente::create(['nombre' => 'María', 'apellidos' => 'Gómez Díaz', 'telefono' => '9612345678']);
        $carlos = Cliente::create(['nombre' => 'Carlos', 'apellidos' => 'Martínez', 'telefono' => '9613456789', 'rfc' => 'MACC850312AB1']);
        $sofia = Cliente::create(['nombre' => 'Sofía', 'apellidos' => 'Ramírez', 'telefono' => '9614567890']);
        $flotilla = Cliente::create([
            'tipo_persona' => 'moral', 'nombre' => 'Distribuidora del Sureste',
            'razon_social' => 'Distribuidora del Sureste SA de CV', 'rfc' => 'DSU0101011A2',
            'telefono' => '9616000000', 'email' => 'flotilla@example.com',
        ]);

        $this->vehiculo($juan, 'Nissan', 'Versa', 2019, 'Gris', 'DHX-12-34', '3N1CN7AD5KL123456', 85000);
        $this->vehiculo($maria, 'Chevrolet', 'Aveo', 2017, 'Rojo', 'TXZ-45-67', '3G1TA5AF4HL234567', 112300);
        $this->vehiculo($carlos, 'Volkswagen', 'Jetta', 2021, 'Blanco', 'DPL-89-01', '3VWDB7BU2MM345678', 41200);
        $this->vehiculo($sofia, 'Italika', 'FT150', 2022, 'Negro', 'B4K-22', null, 9800);
        $this->vehiculo($flotilla, 'Nissan', 'NP300', 2020, 'Blanco', 'CS-1234-A', '3N6AD33A1LK456789', 158000);
        $this->vehiculo($flotilla, 'Toyota', 'Hilux', 2023, 'Plata', 'CS-5678-B', 'MR0EX3DD4P0567890', 36500);

        $this->command?->info('Datos de prueba creados. Usuarios: admin@, recepcion@, mecanico@, mecanico2@taller.test (contraseña: password)');
    }

    // ── Ayudantes ────────────────────────────────────────────────

    private function usuario(string $nombre, string $email, Rol $rol, ?int $sucursalId): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $nombre, 'password' => 'password', 'rol' => $rol, 'sucursal_id' => $sucursalId, 'activo' => true],
        );
    }

    /** @return array<string, Servicio> */
    private function servicios(): array
    {
        $datos = [
            'aceite' => ['SRV-001', 'Cambio de aceite y filtro', 'Motor', 'fijo', 850, 30, 6, 10000],
            'afinacion' => ['SRV-002', 'Afinación mayor', 'Motor', 'fijo', 2200, 120, 12, 20000],
            'frenos' => ['SRV-003', 'Revisión y cambio de frenos', 'Frenos', 'por_hora', 450, 90, null, null],
            'alineacion' => ['SRV-004', 'Alineación y balanceo', 'Suspensión', 'fijo', 600, 60, 6, 10000],
            'escaner' => ['SRV-005', 'Diagnóstico por escáner', 'Eléctrico', 'fijo', 450, 30, null, null],
            'mano_obra' => ['SRV-006', 'Mano de obra general', 'General', 'por_hora', 400, null, null, null],
        ];

        return array_map(fn ($d) => Servicio::firstOrCreate(['clave' => $d[0]], [
            'nombre' => $d[1], 'categoria' => $d[2], 'tipo_cobro' => $d[3], 'precio' => $d[4],
            'tiempo_estimado_min' => $d[5], 'intervalo_meses' => $d[6], 'intervalo_km' => $d[7],
        ]), $datos);
    }

    /** @return array<string, Refaccion> */
    private function refacciones(): array
    {
        $datos = [
            'filtro_aceite' => ['PH-3614', 'Filtro de aceite', 'Fram', 'Filtros', 'pieza', 75, 130],
            'aceite' => ['5W30-SIN', 'Aceite sintético 5W-30', 'Mobil', 'Aceites', 'litro', 115, 185],
            'bujia' => ['BKR5E-11', 'Bujía de níquel', 'NGK', 'Encendido', 'pieza', 45, 85],
            'filtro_aire' => ['CA-10242', 'Filtro de aire', 'Fram', 'Filtros', 'pieza', 140, 240],
            'filtro_gasolina' => ['G-3727', 'Filtro de gasolina', 'Fram', 'Filtros', 'pieza', 95, 170],
            'balatas' => ['D1092', 'Balatas delanteras cerámicas', 'Brembo', 'Frenos', 'juego', 520, 890],
            'liquido_frenos' => ['DOT4-500', 'Líquido de frenos DOT 4 (500 ml)', 'Bosch', 'Frenos', 'pieza', 90, 160],
            'anticongelante' => ['ANT-50', 'Anticongelante 50/50', 'Prestone', 'Enfriamiento', 'litro', 70, 120],
        ];

        return array_map(fn ($d) => Refaccion::firstOrCreate(['numero_parte' => $d[0], 'marca' => $d[2]], [
            'descripcion' => $d[1], 'categoria' => $d[3], 'unidad' => $d[4], 'costo' => $d[5], 'precio_venta' => $d[6],
        ]), $datos);
    }

    private function vehiculo(Cliente $dueno, string $marca, string $modelo, int $anio, string $color, ?string $placas, ?string $vin, int $km): Vehiculo
    {
        $m = ModeloVehiculo::whereHas('marca', fn ($q) => $q->where('nombre', $marca))->where('nombre', $modelo)->firstOrFail();

        $vehiculo = Vehiculo::create([
            'cliente_id' => $dueno->id, 'marca_id' => $m->marca_id, 'modelo_vehiculo_id' => $m->id,
            'anio' => $anio, 'color' => $color, 'placas' => $placas, 'vin' => $vin, 'km_actual' => $km,
            'combustible' => 'gasolina', 'transmision' => 'manual',
        ]);
        $vehiculo->propietarios()->create(['cliente_id' => $dueno->id, 'desde' => now()->subYears(2)->toDateString()]);

        return $vehiculo;
    }
}
